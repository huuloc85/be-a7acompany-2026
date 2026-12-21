<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\ApiMonitor;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class ApiDashboardController extends Controller
{
    private function dashboardEnabled(Request $request): bool
    {
        return (app()->environment('local') && in_array($request->ip(), ['127.0.0.1', '::1'], true))
            || (config('monitor.enabled') && $request->isSecure());
    }

    private function allowed(?Employee $user): bool
    {
        return $user && ! $user->deleted_at && $user->role
            && ($user->role->role_name === 'Super Admin' || $user->hasPermission('view_history'));
    }

    public function login(Request $request)
    {
        abort_unless($this->dashboardEnabled($request), 404);
        $credentials = $request->validate(['phone' => 'required|string', 'password' => 'required|string']);
        if (! Auth::once($credentials) || ! $this->allowed(Auth::user())) {
            return back()->withErrors(['phone' => 'Thông tin đăng nhập không đúng hoặc bạn không có quyền xem lịch sử.']);
        }

        $request->session()->regenerate();
        $request->session()->put('api_monitor_user', Auth::id());

        return redirect('/');
    }

    public function logout(Request $request)
    {
        abort_unless($this->dashboardEnabled($request), 404);
        $request->session()->forget('api_monitor_user');
        $request->session()->regenerate();

        return redirect('/');
    }

    public function index(Request $request)
    {
        if (! $this->dashboardEnabled($request)) {
            return response('A7A API');
        }

        $id = $request->session()->get('api_monitor_user');
        if (! $id || ! $this->allowed(Employee::find($id))) {
            $request->session()->forget('api_monitor_user');

            return response()->view('api')->header('Cache-Control', 'no-store');
        }

        $today = today();
        $oldest = $today->copy()->subDays(29);
        $date = $request->query('date', $today->toDateString());
        if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
            || ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8), (int) substr($date, 0, 4))
            || $date < $oldest->toDateString() || $date > $today->toDateString()) {
            return redirect('/');
        }

        if ($request->query('export') === 'errors') {
            return response()->streamDownload(function () use ($date) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['Ngày', 'Giờ', 'Phương thức', 'Đường dẫn', 'HTTP', 'Phản hồi (ms)', 'Mã yêu cầu'], ',', '"', '');
                foreach (ApiMonitor::entries($date) as $row) {
                    if ($row['status'] >= 400) {
                        fputcsv($out, [$date, substr($row['time'], 6), $row['method'], '/'.$row['uri'], $row['status'], $row['ms'], $row['id']], ',', '"', '');
                    }
                }
                fclose($out);
            }, "loi-api-{$date}.csv", ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
        }

        $revision = $date.'-'.ApiMonitor::size($date);
        if ($request->header('X-Monitor-Revision') === $revision) {
            return response()->noContent()->header('Cache-Control', 'no-store');
        }

        $daily = [];
        for ($day = Carbon::parse($date); $day >= $oldest && count($daily) < 7; $day->subDay()) {
            $key = $day->toDateString();
            $summary = ApiMonitor::report($key);
            $daily[$key] = array_intersect_key($summary, array_flip(['count', 'success', 'ms', 'client', 'server']));
            if ($key === $date) {
                $report = $summary;
            }
        }
        $total = $report['count'];
        $split = $total % 500;
        $rows = collect(array_merge(array_slice($report['rows'], $split), array_slice($report['rows'], 0, $split)))->reverse();
        $endpoints = collect($report['endpoints']);
        $slowest = $endpoints->sortByDesc('average')->take(4);
        $traffic = $report['traffic'];
        $p95 = null;
        $rank = ceil($total * 0.95);
        ksort($report['durations']);
        foreach ($report['durations'] as $duration => $count) {
            $rank -= $count;
            if ($rank <= 0) {
                $p95 = $duration / 10;
                break;
            }
        }

        $issues = [];
        foreach ($report['issues'] as $api => $codes) {
            foreach ($codes as $status => $issue) {
                $rate = 100 * $issue['count'] / $endpoints[$api]['count'];
                $priority = match (true) {
                    $status >= 500 => 1,
                    $status === 429 || ($issue['count'] >= 5 && $rate >= 10) => 2,
                    default => 3,
                };
                $advice = match ($status) {
                    401, 419 => 'Kiểm tra phiên đăng nhập và thời hạn token.',
                    403 => 'Đối chiếu quyền của tài khoản với quyền API.',
                    404, 405 => 'Kiểm tra đường dẫn, phương thức và mã bản ghi.',
                    409 => 'Đối chiếu trạng thái và dữ liệu trùng trước khi gửi lại.',
                    429 => 'Kiểm tra tần suất gọi và giới hạn truy cập.',
                    502, 503, 504 => 'Kiểm tra dịch vụ phụ thuộc, tải máy chủ và thời gian chờ.',
                    default => $status >= 500 ? 'Tra mã yêu cầu trong log Laravel và kiểm tra ngoại lệ.' : 'Đối chiếu dữ liệu gửi lên với quy tắc kiểm tra của API.',
                };
                $issues[] = $issue + compact('api', 'status', 'rate', 'priority', 'advice');
            }
        }
        usort($issues, fn ($a, $b) => [$a['priority'], -$a['count']] <=> [$b['priority'], -$b['count']]);

        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'api/'))
            ->sortBy(fn ($route) => $route->uri());

        return response()->view('api', compact('date', 'oldest', 'today', 'daily', 'report', 'total', 'issues', 'routes', 'rows', 'endpoints', 'revision', 'p95', 'slowest', 'traffic'))
            ->header('Cache-Control', 'no-store');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\ApiMonitor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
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

        $rows = collect(Cache::store('file')->get(ApiMonitor::KEY, []))->reverse();
        $latest = [];
        foreach ($rows as $row) {
            $latest[$row['method']][$row['uri']] ??= $row;
        }

        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'api/'))
            ->sortBy(fn ($route) => $route->uri());

        return response()->view('api', compact('routes', 'rows', 'latest'))->header('Cache-Control', 'no-store');
    }
}

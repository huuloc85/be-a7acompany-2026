<?php

namespace App\Http\Middleware;

use App\Services\EmployeePreviewService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\PersonalAccessToken;

class EmployeePreview
{
    public function handle(Request $request, Closure $next)
    {
        $secret = $request->bearerToken() ?? '';
        $service = app(EmployeePreviewService::class);
        $context = $service->resolve($secret);
        if (! $context) {
            return response()->json(['code' => 'EMPLOYEE_PREVIEW_EXPIRED', 'message' => 'Phiên xem đã hết hạn hoặc bị thu hồi.'], 401);
        }
        if ($request->isMethod('POST') && $request->path() === 'api/employee-preview/stop') {
            $service->stop($secret, $context);

            return response()->json(['message' => 'Đã kết thúc phiên xem.']);
        }
        $sandbox = $context['session']['sandbox'] ?? false;
        $employee = $context['employee'];
        if ($request->isMethod('POST') && $request->path() === 'api/auth/check') {
            return response()->json($service->payload($context['employee'], $context['session']));
        }
        if ($sandbox && ! $this->allowsSimulationRead($request)) {
            return response()->json(['code' => 'EMPLOYEE_PREVIEW_READ_ONLY', 'message' => 'Phiên kiểm thử không được thay đổi dữ liệu thật.'], 403);
        }
        if (! $sandbox && ! $this->allowsRead($request)) {
            return response()->json(['code' => 'EMPLOYEE_PREVIEW_READ_ONLY', 'message' => 'Phiên xem chỉ cho phép xem lịch làm việc, chấm công, bảng lương và đơn yêu cầu. Không được thay đổi dữ liệu.'], 403);
        }
        if (preg_match('~^api/employee/request-forms/([0-9]+)$~D', $request->path(), $matches)) {
            $employeeId = (string) $context['employee']->id;
            $ownsRequest = \App\Models\RequestForm::whereKey($matches[1])
                ->where(function ($query) use ($employeeId) {
                    $query->where('employee_id', $employeeId)->orWhere('authorized_employee_id', $employeeId);
                })->exists();
            if (! $ownsRequest) {
                return response()->json(['message' => 'Bạn không có quyền xem đơn này.'], 403);
            }
        }
        $guard = Auth::guard('sanctum');
        $defaultGuard = Auth::getDefaultDriver();
        $resolver = $request->getUserResolver();
        // CheckTokenExpiration expects a token model. No employee token is persisted.
        $token = $sandbox ? new PersonalAccessToken(['expires_at' => $context['session']['expires_at'], 'abilities' => []]) : $context['parent'];
        $employee->withAccessToken($token);
        $guard->setUser($employee);
        Auth::shouldUse('sanctum');
        $request->setUserResolver(fn () => $employee);
        $request->attributes->set('employee_preview', true);
        Log::info($sandbox ? 'Employee sandbox' : 'Employee preview read', ['method' => $request->method(), 'actor_id' => $context['actor']->id, 'employee_id' => $employee->id, 'path' => $request->path()]);
        try {
            if (! $sandbox) {
                return $next($request);
            }

            // Enforce read-only queries even if a permitted handler gains a write later.
            $db = DB::connection();
            abort_unless($db->getDriverName() === 'mysql' && $db->transactionLevel() === 0, 503);
            $db->statement('SET TRANSACTION READ ONLY');
            $db->beginTransaction();
            try {
                return $next($request);
            } finally {
                $db->rollBack(0);
            }
        } finally {
            $guard->forgetUser();
            Auth::shouldUse($defaultGuard);
            $request->setUserResolver($resolver);
            $request->attributes->remove('employee_preview');
        }
    }

    private function allowsSimulationRead(Request $request): bool
    {
        $uri = $request->route()->uri();
        if ($request->isMethod('POST')) {
            return $uri === 'api/employee/stamps/check-duplicate';
        }

        return $this->allowsRead($request) || ($request->isMethod('GET') && in_array($uri, [
            'api/profile', 'api/onboarding/progress/{guide}', 'api/birthday', 'api/notifications',
            'api/holiday-schedule', 'api/products', 'api/products/{id}', 'api/products/month-list',
            'api/products/detail/{id}', 'api/schedules', 'api/schedules/detail', 'api/schedules/{id}',
            'api/employee/daily-activities', 'api/employee/daily-activities/{id}',
            'api/employee/todos', 'api/employee/todos/history', 'api/employee/stamps/history',
        ], true));
    }

    public function allowsRead(Request $request): bool
    {
        if (! $request->isMethod('GET')) {
            return false;
        }

        // Explicit allowlist: even GET routes outside these reviewed screens are denied.
        return (bool) preg_match('~^api/employee/(attendances(?:/history)?|salaries(?:/[0-9]+)?|schedules(?:/(?:details|[0-9]+))?|request-forms(?:/(?:types|signature-fields|authorizable-employees|authorized-to-me|as-supervisor(?:/[0-9]+)?|[0-9]+))?)$~D', $request->path());
    }
}

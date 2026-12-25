<?php

namespace App\Http\Controllers\Api\Admin;

use App\Services\Cap7AMailRecipients;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class Cap5aMailController
{
    // Row 1 belongs to CAP7A. Row 2 tracks the next CAP5A shift end.
    public function show()
    {
        $row = DB::table('cap7a_mail_settings')->find(2);

        return response()->json(['enabled' => (bool) $row?->enabled, 'recipient' => $row?->recipient ?? ''])->header('Cache-Control', 'private, no-store');
    }

    public function sendTest(Request $request)
    {
        $data = $request->validate(['recipient' => 'required|string|max:6000']);
        $recipients = Cap7AMailRecipients::parse($data['recipient']);
        abort_if(in_array(config('mail.mailers.'.config('mail.default').'.transport'), ['log', 'array', 'failover'], true),
            422, 'Cần cấu hình dịch vụ gửi email thật trên máy chủ.');
        try {
            $sent = Mail::raw('Đây là email kiểm tra địa chỉ nhận báo cáo sản xuất CAP5A theo ca. Lịch gửi tự động vẫn giữ nguyên.',
                fn ($mail) => $mail->bcc($recipients)->subject('CAP5A · Kiểm tra email nhận báo cáo theo ca'));
        } catch (Throwable $error) {
            report($error);
            abort(502, 'Chưa xác nhận được kết quả gửi. Vui lòng kiểm tra hộp thư trước khi gửi lại.');
        }
        abort_unless($sent, 502, 'Dịch vụ gửi thư chưa tiếp nhận email thử.');

        return response()->noContent();
    }

    public function update(Request $request)
    {
        $data = $request->validate(['enabled' => 'required|boolean', 'recipient' => 'required|string|max:6000']);
        $recipient = implode(',', Cap7AMailRecipients::parse($data['recipient']));
        $lock = Cache::lock('cap5a:shift-mail', 300);
        abort_unless($lock->get(), 409, 'Đang gửi báo cáo. Vui lòng lưu lại sau.');
        try {
            $row = DB::table('cap7a_mail_settings')->find(2);
            $end = now('Asia/Ho_Chi_Minh')->startOfDay()->setTime(7, 15);
            while ($end->lte(now())) {
                $end->addHours(12);
            }
            DB::table('cap7a_mail_settings')->upsert([
                'id' => 2, 'recipient' => $recipient, 'enabled' => $data['enabled'],
                'tracking_since_ms' => $row?->enabled ? $row->tracking_since_ms : $end->getTimestampMs(),
                'created_at' => now(), 'updated_at' => now(),
            ], ['id'], ['recipient', 'enabled', 'tracking_since_ms', 'updated_at']);

            return $this->show();
        } finally {
            $lock->release();
        }
    }
}

<?php

namespace App\Http\Controllers\Api\Admin;

use App\Services\Cap7AMailRecipients;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Cap5aMailController
{
    // Row 1 belongs to CAP7A. Row 2 tracks the next CAP5A shift end.
    public function show()
    {
        $row = DB::table('cap7a_mail_settings')->find(2);

        return response()->json(['enabled' => (bool) $row?->enabled, 'recipient' => $row?->recipient ?? ''])->header('Cache-Control', 'private, no-store');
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

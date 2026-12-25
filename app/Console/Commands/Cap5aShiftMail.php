<?php

namespace App\Console\Commands;

use App\Services\Cap7AMailRecipients;
use App\Services\Cap7ASystem;
use App\Services\Cap7AThingsBoard;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class Cap5aShiftMail extends Command
{
    protected $signature = 'cap5a:shift-mail';

    protected $description = 'Gửi báo cáo CAP5A sau khi chuyển ca';

    public function handle(): int
    {
        $lock = Cache::lock('cap5a:shift-mail', 300);
        if (! $lock->get()) {
            return self::SUCCESS;
        }
        try {
            $settings = DB::table('cap7a_mail_settings')->find(2);
            if (! $settings?->enabled) {
                return self::SUCCESS;
            }
            $end = CarbonImmutable::createFromTimestampMs($settings->tracking_since_ms, 'Asia/Ho_Chi_Minh');
            // Allow one full 30-second daily telemetry cycle after rollover.
            if ($end->addSeconds(40)->isFuture()) {
                return self::SUCCESS;
            }
            if (in_array(config('mail.mailers.'.config('mail.default').'.transport'), ['log', 'array', 'failover'], true)) {
                $this->error('Cần cấu hình gửi email CAP5A.');

                return self::FAILURE;
            }
            $source = app()->makeWith(Cap7AThingsBoard::class, ['system' => new Cap7ASystem('spike', 'cap5a')]);
            $start = $end->subHours(12);
            $shift = $start->hour === 7 ? 1 : 2;
            $date = $start->toDateString();
            $state = $source->status()['state'] ?? [];
            $key = $date.':'.$shift;
            $times = $state['shift_runtime'][$key] ?? null;
            $ok = $ng = 0;
            $partial = ($state['sampled_at_ms'] ?? 0) < $end->getTimestampMs();
            $reports = [];
            for ($slot = $start; $slot->lt($end); $slot = $slot->addMinutes(15)) {
                $day = $slot->toDateString();
                $reports[$day] ??= $source->daily($day);
                $report = $reports[$day]['report'] ?? null;
                $pair = $report['hours'][$slot->hour]['quarters'][intdiv($slot->minute, 15)] ?? null;
                if (! is_array($pair) || count($pair) !== 2 || ! is_int($pair[0] ?? null) || ! is_int($pair[1] ?? null) || min($pair) < 0) {
                    if ($end->addMinutes(10)->isFuture()) {
                        return self::SUCCESS;
                    }
                    $ok = $ng = null;
                    $partial = true;
                    break;
                }
                $ok += $pair[0];
                $ng += $pair[1];
                $partial = $partial || $report['warning'] || ($report['partial'] && (($report['coverage_start_ms'] ?? PHP_INT_MAX) > $start->getTimestampMs()));
            }
            if ($partial && $end->addMinutes(3)->isFuture()) {
                return self::SUCCESS;
            }
            $subject = 'CAP5A · Ca '.$shift.' · '.$start->format('d/m/Y');
            $lines = [$subject, $start->format('d/m H:i').' – '.$end->format('d/m H:i')];
            if ($ok === null) {
                $lines[] = 'Chưa đủ dữ liệu sản lượng.';
            } else {
                $total = $ok + $ng;
                $lines[] = 'Tổng sản phẩm: '.number_format($total, 0, ',', '.');
                foreach (['OK' => $ok, 'NG' => $ng] as $label => $count) {
                    $lines[] = $label.': '.number_format($count, 0, ',', '.').($total ? ' ('.number_format(100 * $count / $total, 2, ',', '.').'%)' : '');
                }
            }
            foreach (['Thời gian chạy', 'Thời gian dừng'] as $i => $label) {
                $seconds = $times[$i] ?? null;
                $lines[] = $label.': '.(is_int($seconds) && $seconds >= 0 && $seconds <= 43200 ? gmdate('H:i:s', $seconds) : 'Chưa có dữ liệu');
            }
            if ($partial || in_array($key, $state['shift_runtime_partial'] ?? [], true)) {
                $lines[] = 'Dữ liệu ca có thể chưa đầy đủ.';
            }
            $recipients = Cap7AMailRecipients::parse($settings->recipient);
            $sent = Mail::raw(implode("\n", $lines), fn ($message) => $message->bcc($recipients)->subject($subject));
            if (! $sent) {
                return self::FAILURE;
            }
            DB::table('cap7a_mail_settings')->where('id', 2)->update(['tracking_since_ms' => $end->addHours(12)->getTimestampMs(), 'updated_at' => now()]);

            return self::SUCCESS;
        } finally {
            $lock->release();
        }
    }
}

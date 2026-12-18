<?php

namespace App\Helpers;

use Illuminate\Support\Carbon;

class SeptemberAttendanceHours
{
    public const EFFECTIVE_DATE = '2026-09-01';

    public static function calculate(string $date, int $shift, string $category, string $timeIn, string $timeOut): float
    {
        $day = Carbon::parse($date)->startOfDay();
        $shiftStart = $day->copy()->setTime($shift === 2 ? 21 : 7, 30);
        $start = max(Carbon::parse($timeIn)->timestamp, $shiftStart->timestamp);
        $end = Carbon::parse($timeOut)->timestamp;

        // Nhóm Kỹ Thuật tính công Ca 1 đến 17:30.
        if ($shift === 1 && $category === '5') {
            $end = min($end, $day->copy()->setTime(17, 30)->timestamp);
        }

        // Production breaks are paid; only the one-hour meal break is deducted.
        // Night times are offsets from the date on which the shift starts.
        $breaks = $category === '4'
            ? [[9 * 60 + 40, 9 * 60 + 55], [12 * 60, 13 * 60], [14 * 60 + 40, 14 * 60 + 55]]
            : ($shift === 2
                ? [[25 * 60 + 30, 26 * 60 + 30]]
                : [[11 * 60 + 30, 12 * 60 + 30]]);

        $unpaidSeconds = 0;
        foreach ($breaks as [$from, $to]) {
            $breakStart = $day->copy()->addMinutes($from)->timestamp;
            $breakEnd = $day->copy()->addMinutes($to)->timestamp;
            $unpaidSeconds += max(0, min($end, $breakEnd) - max($start, $breakStart));
        }

        // Preserve the existing quarter-hour rounding and overtime beyond eight hours.
        $hours = floor(max(0, $end - $start - $unpaidSeconds) / 900) / 4;

        // QC ca ngày và hai nhóm xoay ca tính 8 giờ chính, 1 giờ tăng ca cho ca đủ 12 tiếng.
        if ($shift === 1 && in_array($category, ['2', '3', '6'], true)
            && $hours == 11 && $end - $start >= 12 * 3600) {
            return 9;
        }

        return $hours;
    }
}

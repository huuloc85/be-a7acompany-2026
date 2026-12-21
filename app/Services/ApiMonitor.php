<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

class ApiMonitor
{
    private static function path(string $date): string
    {
        return storage_path('app/api-monitor/'.$date.'.jsonl');
    }

    public static function record(Request $request, int $status, float $milliseconds, string $id): void
    {
        $now = now();
        $path = self::path($now->toDateString());
        File::ensureDirectoryExists(dirname($path), 0700);
        $first = ! is_file($path);
        $row = [
            'time' => $now->format('d/m H:i:s'),
            'method' => $request->method(),
            'uri' => $request->route()->uri(),
            'status' => $status,
            'ms' => round($milliseconds, 1),
            'user' => auth()->hasUser() ? auth()->id() : null,
            'id' => $id,
        ];
        file_put_contents($path, json_encode($row, JSON_THROW_ON_ERROR)."\n", FILE_APPEND | LOCK_EX);
        if ($first) {
            $cutoff = $now->subDays(29)->toDateString();
            foreach (glob(dirname($path).'/*.jsonl') as $file) {
                if (preg_match('/^\d{4}-\d{2}-\d{2}\.jsonl$/', basename($file)) && basename($file, '.jsonl') < $cutoff) {
                    File::delete($file);
                }
            }
        }
    }

    public static function size(string $date): int
    {
        $path = self::path($date);
        clearstatcache(true, $path);

        return is_file($path) ? filesize($path) : 0;
    }

    public static function entries(string $date, int $offset = 0): \Generator
    {
        $size = self::size($date);
        if (! $size) {
            return;
        }
        $file = new \SplFileObject(self::path($date));
        $file->fseek($offset);
        while ($file->ftell() < $size && ! $file->eof()) {
            $line = $file->fgets();
            if (! str_ends_with($line, "\n")) {
                break;
            }
            yield $file->ftell() => json_decode($line, true, 512, JSON_THROW_ON_ERROR);
        }
    }

    public static function report(string $date): array
    {
        $path = self::path($date);
        $cache = Cache::store('file');
        $key = 'api-day-v1-'.md5($path);
        $size = self::size($date);
        $data = $size ? $cache->get($key) : null;
        if (! $data || $data['offset'] > $size) {
            $data = [
                'offset' => 0, 'count' => 0, 'ms' => 0, 'success' => 0, 'client' => 0, 'server' => 0,
                'durations' => [], 'endpoints' => [], 'issues' => [], 'rows' => [],
                'traffic' => array_fill(0, 24, ['total' => 0, 'errors' => 0]),
            ];
        }
        if ($data['offset'] === $size) {
            return $data;
        }

        // Resume at the last complete line. The daily file remains authoritative after a cache clear.
        foreach (self::entries($date, $data['offset']) as $offset => $row) {
            $data['offset'] = $offset;
            $data['rows'][$data['count'] % 500] = $row;
            $data['count']++;
            $data['ms'] += $row['ms'];
            $bucket = (int) round($row['ms'] * 10);
            $data['durations'][$bucket] = ($data['durations'][$bucket] ?? 0) + 1;
            $status = $row['status'];
            $data['success'] += (int) ($status >= 200 && $status < 300);
            $hour = (int) substr($row['time'], 6, 2);
            $data['traffic'][$hour]['total']++;
            $api = $row['method'].' /'.$row['uri'];
            $metrics = $data['endpoints'][$api] ?? ['count' => 0, 'errors' => 0, 'ms' => 0];
            $metrics['last'] = $row;
            $metrics['count']++;
            $metrics['ms'] += $row['ms'];
            $metrics['average'] = $metrics['ms'] / $metrics['count'];
            if ($status >= 400) {
                $data[$status >= 500 ? 'server' : 'client']++;
                $data['traffic'][$hour]['errors']++;
                $metrics['errors']++;
                $issue = $data['issues'][$api][$status] ?? ['first' => $row['time'], 'count' => 0];
                $issue['count']++;
                $issue['last'] = $row;
                $data['issues'][$api][$status] = $issue;
            }
            $data['endpoints'][$api] = $metrics;
        }
        $cache->put($key, $data, now()->addHours(12));

        return $data;
    }
}

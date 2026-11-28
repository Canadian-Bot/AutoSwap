<?php

namespace App\Support;

use App\Models\AdCampaign;
use App\Models\Car;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Real numbers for the admin dashboard: daily series for charts and live system-health checks.
 * Grouping by day is done in PHP so it works the same on SQLite (dev/tests) and MySQL.
 */
class AdminMetrics
{
    public const PERIODS = [7, 30, 90];

    /** @return array<string, string> ['Y-m-d' => 'j M'] for the last $days days, oldest first. */
    public static function days(int $days): array
    {
        $today = CarbonImmutable::today();
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = $today->subDays($i);
            $out[$d->toDateString()] = $d->format('j M');
        }

        return $out;
    }

    /**
     * Sum $valueFn (default: count 1) per day of $column over the last $days days.
     *
     * @param  callable(object):float|int|null  $valueFn
     * @return array<string, float|int> ['Y-m-d' => total]
     */
    public static function daily(Builder $query, string $column, int $days, ?callable $valueFn = null): array
    {
        $series = array_fill_keys(array_keys(self::days($days)), 0);
        $from = CarbonImmutable::today()->subDays($days - 1);

        $query->where($column, '>=', $from)->get()->each(function ($row) use (&$series, $column, $valueFn) {
            $key = CarbonImmutable::parse($row->{$column})->toDateString();
            if (array_key_exists($key, $series)) {
                $series[$key] += $valueFn ? $valueFn($row) : 1;
            }
        });

        return $series;
    }

    /** New listings per day (by submission, falling back to creation for drafts). */
    public static function listings(int $days): array
    {
        return self::daily(Car::query()->select('created_at'), 'created_at', $days);
    }

    public static function users(int $days): array
    {
        return self::daily(User::query()->select('created_at'), 'created_at', $days);
    }

    /**
     * Revenue in naira per day, per source.
     *
     * @return array{payments: array<string, float>, featured: array<string, float>, ads: array<string, float>, total: array<string, float>}
     */
    public static function revenue(int $days): array
    {
        $paid = fn () => Payment::query()->successful()->whereNotNull('paid_at')->select(['paid_at', 'amount']);

        $payments = self::daily($paid()->whereIn('type', ['deposit', 'full']), 'paid_at', $days, fn ($p) => $p->amount / 100);
        $featured = self::daily($paid()->where('type', 'featured'), 'paid_at', $days, fn ($p) => $p->amount / 100);
        $ads = self::daily(AdCampaign::query()->whereNotNull('paid_at')->select(['paid_at', 'budget']),
            'paid_at', $days, fn ($c) => (float) $c->budget);

        $total = [];
        foreach ($payments as $day => $v) {
            $total[$day] = $v + $featured[$day] + $ads[$day];
        }

        return compact('payments', 'featured', 'ads', 'total');
    }

    /**
     * Live health checks. Each: ['status' => healthy|warning|down, 'label' => ..., 'detail' => ...].
     *
     * @return array<string, array{status: string, label: string, detail: string}>
     */
    public static function health(): array
    {
        return [
            'database' => self::check('Database', function () {
                $start = microtime(true);
                DB::select('select 1');
                $ms = round((microtime(true) - $start) * 1000, 1);

                return [$ms > 200 ? 'warning' : 'healthy', ucfirst(DB::connection()->getDriverName())." · {$ms} ms"];
            }),
            'queue' => self::check('Queue', function () {
                $driver = config('queue.default');
                if ($driver !== 'database' || ! Schema::hasTable('jobs')) {
                    return ['healthy', ucfirst($driver).' driver'];
                }
                $waiting = DB::table('jobs')->count();
                $failed = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
                $status = $failed > 0 ? 'warning' : 'healthy';

                return [$status, "{$waiting} waiting · {$failed} failed"];
            }),
            'cache' => self::check('Cache', function () {
                $key = 'admin-health-'.uniqid();
                Cache::put($key, 'ok', 10);
                $ok = Cache::get($key) === 'ok';
                Cache::forget($key);

                return [$ok ? 'healthy' : 'down', ucfirst(config('cache.default')).($ok ? ' · read/write OK' : ' · not responding')];
            }),
            'storage' => self::check('Disk space', function () {
                $free = @disk_free_space(storage_path());
                $total = @disk_total_space(storage_path());
                if (! $free || ! $total) {
                    return ['warning', 'Unknown'];
                }
                $usedPct = (int) round(100 - ($free / $total * 100));

                return [$usedPct >= 90 ? 'warning' : 'healthy', self::bytes($free)." free · {$usedPct}% used"];
            }),
        ];
    }

    /** healthy | warning | down for the whole system (worst check wins). */
    public static function overall(array $health): string
    {
        $statuses = array_column($health, 'status');

        return in_array('down', $statuses, true) ? 'down' : (in_array('warning', $statuses, true) ? 'warning' : 'healthy');
    }

    private static function check(string $label, callable $fn): array
    {
        try {
            [$status, $detail] = $fn();
        } catch (Throwable $e) {
            [$status, $detail] = ['down', 'Error: '.str($e->getMessage())->limit(60)];
        }

        return compact('status', 'label', 'detail');
    }

    private static function bytes(float $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 1).' '.$units[$i];
    }
}

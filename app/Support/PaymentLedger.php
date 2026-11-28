<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * One list of every Paystack transaction: car payments (deposit/full), featured boosts (all in `payments`)
 * and ad campaigns (paid via `ad_campaigns.paystack_reference`). Amounts are in kobo.
 *
 * Statuses are normalised to: success | open (initialized/pending) | failed (failed/abandoned).
 */
class PaymentLedger
{
    public const TYPES = ['all' => 'All types', 'car' => 'Car payments', 'featured' => 'Featured boosts', 'ad' => 'Ad campaigns'];

    public const STATUSES = ['all' => 'Any status', 'success' => 'Paid', 'open' => 'Open', 'failed' => 'Failed'];

    public const PERIODS = ['7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days', 'all' => 'All time'];

    /** Base ledger (unfiltered), aliased "tx", with the payer's name/email joined. */
    public static function query(): Builder
    {
        $payments = DB::table('payments')->select([
            DB::raw("'payment' as source"), 'id', 'type', 'user_id', 'car_id', 'amount', 'paystack_reference as reference',
            'status', 'paid_at', 'created_at',
        ]);

        $ads = DB::table('ad_campaigns')->whereNotNull('paystack_reference')->select([
            DB::raw("'ad' as source"), 'id', DB::raw("'ad' as type"), 'user_id', DB::raw('NULL as car_id'),
            DB::raw('ROUND(budget * 100) as amount'), 'paystack_reference as reference',
            DB::raw("CASE WHEN paid_at IS NOT NULL THEN 'success' ELSE 'initialized' END as status"), 'paid_at', 'created_at',
        ]);

        return DB::query()
            ->fromSub($payments->unionAll($ads), 'tx')
            ->leftJoin('users', 'users.id', '=', 'tx.user_id')
            ->leftJoin('cars', 'cars.id', '=', 'tx.car_id')
            ->select(['tx.*', 'users.name as user_name', 'users.email as user_email', 'cars.title as car_title', 'cars.slug as car_slug']);
    }

    /**
     * @param  array{type?: string, status?: string, period?: string, search?: string}  $filters
     */
    public static function filtered(array $filters): Builder
    {
        $q = self::query();

        match ($filters['type'] ?? 'all') {
            'car' => $q->whereIn('tx.type', ['deposit', 'full']),
            'featured' => $q->where('tx.type', 'featured'),
            'ad' => $q->where('tx.type', 'ad'),
            default => null,
        };

        match ($filters['status'] ?? 'all') {
            'success' => $q->where('tx.status', 'success'),
            'open' => $q->whereIn('tx.status', ['initialized', 'pending']),
            'failed' => $q->whereIn('tx.status', ['failed', 'abandoned']),
            default => null,
        };

        $period = $filters['period'] ?? '30';
        if ($period !== 'all' && ctype_digit($period)) {
            $q->where('tx.created_at', '>=', now()->subDays((int) $period)->startOfDay());
        }

        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $like = '%'.$search.'%'; // bound parameter, so safe; a literal % in the search just matches broadly
            $q->where(fn ($w) => $w->where('tx.reference', 'like', $like)
                ->orWhere('users.name', 'like', $like)
                ->orWhere('users.email', 'like', $like)
                ->orWhere('cars.title', 'like', $like));
        }

        return $q;
    }

    /**
     * Totals (in naira) for a filtered ledger: collected by type, open amount, failed count.
     *
     * @return array{collected: float, by_type: array<string, float>, open: float, open_count: int, failed_count: int, count: int}
     */
    public static function totals(Builder $filtered): array
    {
        $rows = (clone $filtered)->reorder()->get(['tx.type', 'tx.status', 'tx.amount']);

        $paid = $rows->where('status', 'success');
        $byType = [
            'Car payments' => $paid->whereIn('type', ['deposit', 'full'])->sum('amount') / 100,
            'Featured boosts' => $paid->where('type', 'featured')->sum('amount') / 100,
            'Ad campaigns' => $paid->where('type', 'ad')->sum('amount') / 100,
        ];
        $open = $rows->whereIn('status', ['initialized', 'pending']);

        return [
            'collected' => array_sum($byType),
            'by_type' => $byType,
            'open' => $open->sum('amount') / 100,
            'open_count' => $open->count(),
            'failed_count' => $rows->whereIn('status', ['failed', 'abandoned'])->count(),
            'count' => $rows->count(),
        ];
    }

    public static function typeLabel(string $type): string
    {
        return ['deposit' => 'Deposit', 'full' => 'Full payment', 'featured' => 'Featured boost', 'ad' => 'Ad campaign'][$type] ?? ucfirst($type);
    }

    /** Flux badge colour + label for a raw status. */
    public static function statusBadge(string $status): array
    {
        return match ($status) {
            'success' => ['green', 'Paid'],
            'initialized', 'pending' => ['amber', 'Open'],
            'abandoned' => ['zinc', 'Abandoned'],
            default => ['red', 'Failed'],
        };
    }
}

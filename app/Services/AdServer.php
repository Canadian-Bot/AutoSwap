<?php

namespace App\Services;

use App\Models\AdCampaign;
use Illuminate\Support\Facades\DB;

/**
 * Chooses which paid ad to show in a slot, counts views and clicks, and charges clicks against the budget.
 *
 * Pricing: cost per click (config autoswap.ads.cost_per_click, naira). Views and clicks are counted once per
 * visitor session per campaign per day, so refreshing a page can't inflate numbers or burn an advertiser's budget.
 */
class AdServer
{
    /**
     * Pick one running ad for a placement. $context (make, model, city, state, price in naira) comes from the
     * page; an ad's targeting must match every key it sets that the page provides. Pages without context
     * (e.g. home) ignore targeting.
     *
     * @param  array{make?: string, model?: string, city?: string, state?: string, price?: int}  $context
     */
    public function pick(string $placement, array $context = [], bool $recordImpression = true): ?AdCampaign
    {
        $ad = AdCampaign::query()
            ->currentlyRunning()
            ->byPlacement($placement)
            ->get()
            ->filter(fn (AdCampaign $c) => $this->matches($c, $context))
            ->shuffle()
            ->first();

        if ($ad && $recordImpression && $this->firstToday('ad_seen', $ad)) {
            $ad->recordImpression();
        }

        return $ad;
    }

    /**
     * Count a click (once per session per day) and charge it, capped at what's left of the budget.
     * Returns the URL to send the visitor to.
     */
    public function click(AdCampaign $ad): string
    {
        $running = AdCampaign::query()->currentlyRunning()->whereKey($ad->getKey())->exists();

        if ($running && $this->firstToday('ad_clicked', $ad)) {
            DB::transaction(function () use ($ad) {
                $fresh = AdCampaign::query()->whereKey($ad->getKey())->lockForUpdate()->first();
                $cost = min(self::costPerClick(), max(0, (float) $fresh->budget - (float) $fresh->spent));
                $fresh->increment('clicks');
                if ($cost > 0) {
                    $fresh->increment('spent', $cost);
                }
            });
        }

        return self::safeUrl($ad->target_url);
    }

    public static function costPerClick(): float
    {
        return max(0, (float) config('autoswap.ads.cost_per_click', 100));
    }

    /** Only http(s) targets are followed; anything else (javascript:, data:…) goes home. */
    public static function safeUrl(?string $url): string
    {
        return $url && preg_match('#^https?://#i', $url) ? $url : route('home');
    }

    /** @param  array<string, mixed>  $context */
    private function matches(AdCampaign $ad, array $context): bool
    {
        $t = array_filter($ad->targeting ?? [], fn ($v) => $v !== null && $v !== '');
        if ($t === [] || $context === []) {
            return true;
        }

        foreach (['make', 'model', 'city', 'state'] as $key) {
            if (isset($t[$key], $context[$key]) && $context[$key] !== '' && strcasecmp(trim($t[$key]), trim($context[$key])) !== 0) {
                return false;
            }
        }

        if (isset($context['price'])) {
            if (isset($t['min_price']) && $context['price'] < (int) $t['min_price']) {
                return false;
            }
            if (isset($t['max_price']) && $context['price'] > (int) $t['max_price']) {
                return false;
            }
        }

        return true;
    }

    /** True the first time this session sees $kind for this ad today. */
    private function firstToday(string $kind, AdCampaign $ad): bool
    {
        if (! app()->bound('session') || ! session()->isStarted()) {
            return true;
        }

        $key = "{$kind}.".now()->toDateString().".{$ad->id}";
        if (session()->has($key)) {
            return false;
        }
        session()->put($key, true);

        return true;
    }
}

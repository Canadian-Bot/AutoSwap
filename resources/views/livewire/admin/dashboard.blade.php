<?php

use App\Enums\CarStatus;
use App\Models\AdCampaign;
use App\Models\Car;
use App\Models\SellerApplication;
use App\Models\User;
use App\Support\AdminMetrics;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;

/** Admin dashboard: real stats, trends for the chosen period, live system health and recent activity. */
new #[Layout('components.layouts.admin')] #[Title('Admin Dashboard')] class extends Component {
    #[Url(as: 'days')]
    public int $days = 30;

    public function boot(): void
    {
        abort_unless(Gate::allows('admin'), 403);
    }

    public function updatedDays(): void
    {
        if (! in_array($this->days, AdminMetrics::PERIODS, true)) {
            $this->days = 30;
        }
    }

    public function with(): array
    {
        $days = in_array($this->days, AdminMetrics::PERIODS, true) ? $this->days : 30;
        $revenue = AdminMetrics::revenue($days);
        $health = AdminMetrics::health();

        return [
            'period' => $days,
            'periods' => AdminMetrics::PERIODS,
            'labels' => AdminMetrics::days($days),
            'stats' => [
                'pending_listings' => Car::query()->where('status', CarStatus::Pending)->count(),
                'pending_sellers' => SellerApplication::query()->pending()->count(),
                'pending_ads' => AdCampaign::query()->pending()->count(),
                'open_reports' => \App\Models\Report::query()->open()->count(),
                'active_listings' => Car::query()->where('status', CarStatus::Active)->count(),
                'total_users' => User::query()->count(),
                'revenue' => array_sum($revenue['total']),
            ],
            'charts' => [
                'listings' => AdminMetrics::listings($days),
                'users' => AdminMetrics::users($days),
                'revenue' => $revenue['total'],
            ],
            'revenueBySource' => [
                'Car payments' => array_sum($revenue['payments']),
                'Featured boosts' => array_sum($revenue['featured']),
                'Ad campaigns' => array_sum($revenue['ads']),
            ],
            'systemHealth' => $health,
            'overallHealth' => AdminMetrics::overall($health),
            'recentListings' => Car::query()->with(['seller', 'coverImage'])->latest('created_at')->limit(5)->get(),
            'recentSellers' => SellerApplication::query()->with('user')->latest()->limit(5)->get(),
            'recentUsers' => User::query()->latest()->limit(5)->get(),
        ];
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6">
    @php
        // Full class strings so Tailwind can see them (it can't build classes assembled at runtime).
        $tones = [
            'amber' => ['card' => 'bg-amber-50 dark:bg-amber-400/10', 'icon' => 'text-amber-600 dark:text-amber-400', 'chip' => 'bg-amber-100 text-amber-600 group-hover:bg-amber-600 group-hover:text-white dark:bg-amber-400/20 dark:text-amber-400', 'link' => 'hover:border-amber-600/40 hover:bg-amber-50/50 dark:hover:bg-amber-400/10'],
            'emerald' => ['card' => 'bg-emerald-50 dark:bg-emerald-400/10', 'icon' => 'text-emerald-600 dark:text-emerald-400', 'chip' => 'bg-emerald-100 text-emerald-600 dark:bg-emerald-400/20 dark:text-emerald-400', 'link' => ''],
            'blue' => ['card' => 'bg-blue-50 dark:bg-blue-400/10', 'icon' => 'text-blue-600 dark:text-blue-400', 'chip' => 'bg-blue-100 text-blue-600 group-hover:bg-blue-600 group-hover:text-white dark:bg-blue-400/20 dark:text-blue-400', 'link' => 'hover:border-blue-600/40 hover:bg-blue-50/50 dark:hover:bg-blue-400/10'],
            'brand' => ['card' => 'bg-brand-50 dark:bg-brand-400/10', 'icon' => 'text-brand-600 dark:text-brand-400', 'chip' => 'bg-brand-100 text-brand-600 group-hover:bg-brand-600 group-hover:text-white dark:bg-brand-400/20 dark:text-brand-400', 'link' => 'hover:border-brand-600/40 hover:bg-brand-50/50 dark:hover:bg-brand-400/10'],
            'violet' => ['card' => 'bg-violet-50 dark:bg-violet-400/10', 'icon' => 'text-violet-600 dark:text-violet-400', 'chip' => 'bg-violet-100 text-violet-600 group-hover:bg-violet-600 group-hover:text-white dark:bg-violet-400/20 dark:text-violet-400', 'link' => 'hover:border-violet-600/40 hover:bg-violet-50/50 dark:hover:bg-violet-400/10'],
            'red' => ['card' => 'bg-red-50 dark:bg-red-400/10', 'icon' => 'text-red-600 dark:text-red-400', 'chip' => 'bg-red-100 text-red-600 dark:bg-red-400/20 dark:text-red-400', 'link' => ''],
        ];
    @endphp
    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl" level="1" class="font-display">Admin Dashboard</flux:heading>
            <flux:subheading>System overview, moderation queue, and platform health.</flux:subheading>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            @php $overallColor = ['healthy' => 'emerald', 'warning' => 'amber', 'down' => 'red'][$overallHealth]; @endphp
            <flux:badge :color="$overallColor" :icon="$overallHealth === 'healthy' ? 'check-circle' : 'exclamation-triangle'" variant="outline" class="gap-1.5" data-test="overall-health">
                {{ ['healthy' => 'System healthy', 'warning' => 'Needs attention', 'down' => 'System problem'][$overallHealth] }}
            </flux:badge>
            <div class="flex rounded-lg border border-zinc-200 p-0.5 dark:border-zinc-700" role="group" aria-label="Period">
                @foreach ($periods as $p)
                    <button type="button" wire:click="$set('days', {{ $p }})" aria-pressed="{{ $period === $p ? 'true' : 'false' }}" data-test="period-{{ $p }}"
                            class="rounded-md px-3 py-1 text-sm font-medium transition {{ $period === $p ? 'bg-brand-600 text-white' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800' }}">{{ $p }}d</button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Stats Cards Row --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            ['Pending review', $stats['pending_listings'].' listings', $stats['pending_sellers'].' sellers · '.$stats['pending_ads'].' ads', 'clipboard-document-check', 'amber'],
            ['Active listings', number_format($stats['active_listings']), 'Live on the marketplace', 'rectangle-stack', 'emerald'],
            ['Total users', number_format($stats['total_users']), 'Registered accounts', 'users', 'blue'],
            ['Revenue ('.$period.'d)', '₦'.number_format($stats['revenue']), 'Payments, boosts and ads', 'banknotes', 'brand'],
        ] as [$label, $value, $sub, $icon, $color])
            <flux:card class="p-5 bg-zinc-50 dark:bg-zinc-900/50">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ $label }}</p>
                        <p class="mt-1 font-display text-2xl font-extrabold text-zinc-900 dark:text-white" data-test="stat-{{ \Illuminate\Support\Str::slug($label) }}">{{ $value }}</p>
                        <p class="mt-0.5 text-xs text-zinc-500">{{ $sub }}</p>
                    </div>
                    <div class="rounded-xl p-3 {{ $tones[$color]['card'] }}">
                        <flux:icon :icon="$icon" class="size-6 {{ $tones[$color]['icon'] }}" />
                    </div>
                </div>
            </flux:card>
        @endforeach
    </div>

    {{-- Main Grid --}}
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @foreach ([
                ['listings', 'New listings', 'listing', 'from-amber-600 to-amber-400', false],
                ['users', 'New users', 'user', 'from-blue-600 to-blue-400', false],
                ['revenue', 'Revenue', '', 'from-emerald-600 to-emerald-400', true],
            ] as [$key, $title, $unit, $gradient, $money])
                @php
                    $series = $charts[$key];
                    $max = max(1, max($series));
                    $sum = array_sum($series);
                    $dates = array_keys($labels);
                @endphp
                <flux:card class="p-5 bg-zinc-50 dark:bg-zinc-900/50" data-test="chart-{{ $key }}">
                    <div class="flex items-center justify-between">
                        <flux:heading size="lg">{{ $title }} ({{ $period }} days)</flux:heading>
                        <span class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">{{ $money ? '₦'.number_format($sum) : number_format($sum).' total' }}</span>
                    </div>
                    @if ($key === 'revenue')
                        <p class="mt-1 text-xs text-zinc-500">
                            @foreach ($revenueBySource as $source => $amount)
                                {{ $source }}: ₦{{ number_format($amount) }}@if (! $loop->last) · @endif
                            @endforeach
                        </p>
                    @endif
                    <div class="mt-4 h-40">
                        @if ($sum == 0)
                            <div class="flex h-full items-center justify-center rounded-lg border border-dashed border-zinc-300 text-sm text-zinc-500 dark:border-zinc-700">Nothing in this period yet</div>
                        @else
                            <div class="flex h-full items-end gap-px">
                                @foreach ($series as $date => $value)
                                    @php $label = $labels[$date].': '.($money ? '₦'.number_format($value) : $value.' '.\Illuminate\Support\Str::plural($unit, $value)); @endphp
                                    <div class="flex h-full flex-1 items-end" title="{{ $label }}">
                                        <div class="w-full rounded-t bg-gradient-to-t {{ $gradient }} {{ $value > 0 ? 'min-h-1' : '' }}" style="height: {{ round($value / $max * 100, 1) }}%" role="img" aria-label="{{ $label }}"></div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <div class="mt-2 flex justify-between text-xs text-zinc-500">
                        <span>{{ $labels[$dates[0]] }}</span><span>{{ $labels[$dates[intdiv(count($dates), 2)]] }}</span><span>Today</span>
                    </div>
                </flux:card>
            @endforeach

            {{-- System Health --}}
            <flux:card class="p-5 bg-zinc-50 dark:bg-zinc-900/50">
                <flux:heading size="lg">System health</flux:heading>
                <div class="mt-4 grid gap-3 sm:grid-cols-2" data-test="system-health">
                    @foreach ($systemHealth as $key => $health)
                        @php $c = ['healthy' => 'emerald', 'warning' => 'amber', 'down' => 'red'][$health['status']]; @endphp
                        <div class="flex items-start gap-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700" data-test="health-{{ $key }}">
                            <div class="flex size-10 shrink-0 items-center justify-center rounded-lg {{ $tones[$c]['chip'] }}">
                                <flux:icon :icon="$health['status'] === 'healthy' ? 'check-badge' : 'exclamation-triangle'" class="size-5" />
                            </div>
                            <div class="min-w-0">
                                <p class="font-medium text-zinc-900 dark:text-white">{{ $health['label'] }}</p>
                                <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $health['detail'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </flux:card>
        </div>

        {{-- Right Column --}}
        <div class="space-y-6">
            <flux:card class="p-5 bg-zinc-50 dark:bg-zinc-900/50">
                <flux:heading size="lg">Quick actions</flux:heading>
                <div class="mt-4 grid gap-3">
                    @foreach ([
                        [route('admin.listings'), 'Review listings', $stats['pending_listings'].' pending approval', 'clipboard-document-check', 'amber'],
                        [route('admin.sellers'), 'Review sellers', $stats['pending_sellers'].' pending verification', 'user-plus', 'blue'],
                        [route('admin.reports'), 'Review reports', $stats['open_reports'].' open', 'flag', 'red'],
                        [route('admin.ad-campaigns'), 'Review ad campaigns', $stats['pending_ads'].' pending review', 'megaphone', 'violet'],
                        [route('admin.payments'), 'Payments', '₦'.number_format($stats['revenue']).' collected in '.$period.' days', 'banknotes', 'emerald'],
                        [route('admin.hero-slides'), 'Manage hero slides', 'Homepage carousel', 'photo', 'brand'],
                    ] as [$href, $title, $sub, $icon, $color])
                        <a href="{{ $href }}" wire:navigate class="group flex items-center gap-3 rounded-xl border border-zinc-200 p-4 transition dark:border-zinc-700 {{ $tones[$color]['link'] }}">
                            <div class="flex size-11 shrink-0 items-center justify-center rounded-lg {{ $tones[$color]['chip'] }}">
                                <flux:icon :icon="$icon" class="size-5" />
                            </div>
                            <div>
                                <p class="font-medium text-zinc-900 dark:text-white">{{ $title }}</p>
                                <p class="text-sm text-zinc-500">{{ $sub }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </flux:card>

            {{-- Recent activity with working tabs --}}
            <flux:card class="p-5 bg-zinc-50 dark:bg-zinc-900/50" x-data="{ tab: 'listings' }">
                <flux:heading size="lg">Recent activity</flux:heading>
                <div class="mt-4 flex gap-4 border-b border-zinc-200 dark:border-zinc-800" role="tablist">
                    @foreach (['listings' => 'Listings', 'sellers' => 'Sellers', 'users' => 'Users'] as $t => $tLabel)
                        <button type="button" role="tab" x-on:click="tab = '{{ $t }}'" :aria-selected="tab === '{{ $t }}'"
                                :class="tab === '{{ $t }}' ? 'border-brand-600 text-brand-700 dark:border-brand-400 dark:text-brand-400' : 'border-transparent text-zinc-500 hover:text-zinc-700 dark:text-zinc-400'"
                                class="-mb-px border-b-2 px-1 py-2 text-sm font-medium">{{ $tLabel }}</button>
                    @endforeach
                </div>

                <div class="mt-4 space-y-2" role="tabpanel" x-show="tab === 'listings'">
                    @forelse ($recentListings as $car)
                        <div class="flex items-center gap-3 rounded-lg p-2 hover:bg-zinc-100/50 dark:hover:bg-zinc-800/50">
                            <div class="aspect-[3/2] w-12 shrink-0 overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                                @if ($car->coverThumbUrl())
                                    <img src="{{ $car->coverThumbUrl() }}" alt="" class="size-full object-cover" loading="lazy">
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('cars.show', $car) }}" target="_blank" class="block truncate font-medium text-zinc-900 hover:text-brand-700 dark:text-white">{{ $car->title }}</a>
                                <p class="text-xs text-zinc-500"><flux:badge size="sm" :color="$car->status->color()">{{ $car->status->label() }}</flux:badge> by {{ $car->seller?->name ?? 'Unknown' }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="py-4 text-center text-sm text-zinc-500">No listings yet</p>
                    @endforelse
                </div>

                <div class="mt-4 space-y-2" role="tabpanel" x-show="tab === 'sellers'" x-cloak>
                    @forelse ($recentSellers as $app)
                        <div class="flex items-center gap-3 rounded-lg p-2">
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium text-zinc-900 dark:text-white">{{ $app->user?->name }}</p>
                                <p class="text-xs text-zinc-500">{{ $app->created_at->diffForHumans() }}</p>
                            </div>
                            <flux:badge size="sm" :color="match($app->status) { 'pending' => 'amber', 'approved' => 'emerald', 'rejected' => 'rose', default => 'zinc' }">{{ ucfirst($app->status) }}</flux:badge>
                        </div>
                    @empty
                        <p class="py-4 text-center text-sm text-zinc-500">No seller applications</p>
                    @endforelse
                </div>

                <div class="mt-4 space-y-2" role="tabpanel" x-show="tab === 'users'" x-cloak>
                    @forelse ($recentUsers as $u)
                        <div class="flex items-center gap-3 rounded-lg p-2">
                            <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-zinc-200 text-xs font-semibold text-zinc-700 dark:bg-zinc-700 dark:text-zinc-200">{{ $u->initials() }}</div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium text-zinc-900 dark:text-white">{{ $u->name }}</p>
                                <p class="truncate text-xs text-zinc-500">{{ $u->email }} · joined {{ $u->created_at->diffForHumans() }}</p>
                            </div>
                            <flux:badge size="sm" color="zinc">{{ $u->roleLabel() }}</flux:badge>
                        </div>
                    @empty
                        <p class="py-4 text-center text-sm text-zinc-500">No users yet</p>
                    @endforelse
                </div>
            </flux:card>
        </div>
    </div>
</div>

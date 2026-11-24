<?php

use App\Enums\CarStatus;
use App\Models\Car;
use App\Models\SellerApplication;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

/** Admin dashboard with system overview, stats, and quick actions. */
new #[Layout('components.layouts.admin')] #[Title('Admin Dashboard')] class extends Component {
    public function boot(): void
    {
        abort_unless(Gate::allows('admin'), 403);
    }

    public function with(): array
    {
        $pendingListings = Car::query()->where('status', CarStatus::Pending)->count();
        $pendingSellers = SellerApplication::query()->pending()->count();
        $activeListings = Car::query()->where('status', CarStatus::Active)->count();
        $totalUsers = User::query()->count();

        $recentListings = Car::query()
            ->with(['seller'])
            ->latest('submitted_at')
            ->limit(5)
            ->get();

        $recentSellers = SellerApplication::query()
            ->with('user')
            ->latest()
            ->limit(5)
            ->get();

        $recentUsers = User::query()
            ->latest()
            ->limit(5)
            ->get();

        // Mock system health data
        $systemHealth = [
            'database' => ['status' => 'healthy', 'label' => 'Database', 'detail' => 'Connected, 0.02s avg'],
            'queue' => ['status' => 'healthy', 'label' => 'Queue workers', 'detail' => '3 workers running'],
            'cache' => ['status' => 'healthy', 'label' => 'Cache (Redis)', 'detail' => 'Hit ratio 94%'],
            'storage' => ['status' => 'warning', 'label' => 'Storage', 'detail' => '2.1 GB / 10 GB used'],
        ];

        // Mock chart data
        $listingsTrend = [12, 19, 8, 24, 15, 31, 22, 18, 27, 14, 33, 25, 20, 28, 16, 35, 23, 29, 17, 32, 19, 26, 13, 30, 21, 24, 18, 27, 15, 31];
        $usersTrend = [3, 5, 2, 8, 4, 12, 6, 5, 9, 3, 11, 7, 6, 10, 4, 13, 8, 9, 5, 14, 7, 8, 4, 12, 6, 7, 5, 8, 4, 10];
        $revenueTrend = [450, 520, 380, 680, 510, 890, 620, 550, 720, 420, 950, 680, 580, 810, 490, 1020, 650, 830, 520, 980, 580, 720, 410, 920, 640, 710, 550, 780, 480, 910];

        return [
            'stats' => [
                'pending_listings' => $pendingListings,
                'pending_sellers' => $pendingSellers,
                'active_listings' => $activeListings,
                'total_users' => $totalUsers,
            ],
            'systemHealth' => $systemHealth,
            'recentListings' => $recentListings,
            'recentSellers' => $recentSellers,
            'recentUsers' => $recentUsers,
            'charts' => [
                'listings' => $listingsTrend,
                'users' => $usersTrend,
                'revenue' => $revenueTrend,
            ],
        ];
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6">
    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl" level="1" class="font-display">Admin Dashboard</flux:heading>
            <flux:subheading>System overview, moderation queue, and platform health.</flux:subheading>
        </div>
        <div class="flex items-center gap-3">
            <flux:badge color="emerald" icon="check-circle" variant="outline" class="gap-1.5">System healthy</flux:badge>
            <flux:button href="{{ route('home') }}" variant="ghost" icon="arrow-up-right" wire:navigate>View site</flux:button>
        </div>
    </div>

    {{-- Stats Cards Row --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <flux:card class="p-5 transition hover:shadow-lg hover:border-amber-600/40 bg-zinc-50 dark:bg-zinc-900/50">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Pending listings</p>
                    <p class="mt-1 font-display text-3xl font-extrabold text-zinc-900 dark:text-white">{{ $stats['pending_listings'] }}</p>
                    <p class="mt-0.5 text-xs text-zinc-500">Awaiting review</p>
                </div>
                <div class="rounded-xl bg-amber-50 p-3 dark:bg-amber-400/10">
                    <flux:icon.clipboard-document-check class="size-6 text-amber-600 dark:text-amber-400" />
                </div>
            </div>
        </flux:card>

        <flux:card class="p-5 transition hover:shadow-lg hover:border-blue-600/40 bg-zinc-50 dark:bg-zinc-900/50">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Pending sellers</p>
                    <p class="mt-1 font-display text-3xl font-extrabold text-zinc-900 dark:text-white">{{ $stats['pending_sellers'] }}</p>
                    <p class="mt-0.5 text-xs text-zinc-500">Awaiting verification</p>
                </div>
                <div class="rounded-xl bg-blue-50 p-3 dark:bg-blue-400/10">
                    <flux:icon.user-plus class="size-6 text-blue-600 dark:text-blue-400" />
                </div>
            </div>
        </flux:card>

        <flux:card class="p-5 transition hover:shadow-lg hover:border-emerald-600/40 bg-zinc-50 dark:bg-zinc-900/50">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Active listings</p>
                    <p class="mt-1 font-display text-3xl font-extrabold text-zinc-900 dark:text-white">{{ $stats['active_listings'] }}</p>
                    <p class="mt-0.5 text-xs text-zinc-500">Live on marketplace</p>
                </div>
                <div class="rounded-xl bg-emerald-50 p-3 dark:bg-emerald-400/10">
                    <flux:icon.rectangle-stack class="size-6 text-emerald-600 dark:text-emerald-400" />
                </div>
            </div>
        </flux:card>

        <flux:card class="p-5 transition hover:shadow-lg hover:border-brand-600/40 bg-zinc-50 dark:bg-zinc-900/50">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Total users</p>
                    <p class="mt-1 font-display text-3xl font-extrabold text-zinc-900 dark:text-white">{{ number_format($stats['total_users']) }}</p>
                    <p class="mt-0.5 text-xs text-zinc-500">Registered accounts</p>
                </div>
                <div class="rounded-xl bg-brand-50 p-3 dark:bg-brand-400/10">
                    <flux:icon.users class="size-6 text-brand-600 dark:text-brand-400" />
                </div>
            </div>
        </flux:card>
    </div>

    {{-- Main Grid --}}
    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Left Column: Charts --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Listings Trend Chart --}}
            <flux:card class="p-5 bg-zinc-50 dark:bg-zinc-900/50">
                <div class="flex items-center justify-between">
                    <flux:heading size="lg">Listings submitted (30 days)</flux:heading>
                    <flux:badge color="amber" variant="outline">Trend</flux:badge>
                </div>
                <div class="mt-4 h-48 relative" aria-label="Listings trend chart">
                    @php
                        $listingsData = $charts['listings'];
                        $listingsMax = max($listingsData);
                    @endphp
                    <div class="flex h-full items-end justify-between gap-1">
                        @foreach ($listingsData as $index => $value)
                            @php $height = ($value / $listingsMax) * 100; @endphp
                            <div class="flex-1 flex items-end" title="Day {{ $index + 1 }}: {{ $value }} listings">
                                <div class="w-full rounded-t transition-all hover:bg-amber-500/80"
                                     style="height: {{ $height }}%; background: linear-gradient(to top, #d97706, #f59e0b);"
                                     role="img" aria-label="Day {{ $index + 1 }}: {{ $value }} listings"></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-3 flex items-center justify-between text-xs text-zinc-500">
                        <span>Day 1</span><span>Day 15</span><span>Day 30</span>
                    </div>
                </div>
            </flux:card>

            {{-- Users & Revenue Charts Row --}}
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:card class="p-5 bg-zinc-50 dark:bg-zinc-900/50">
                    <div class="flex items-center justify-between">
                        <flux:heading size="lg">New users (30 days)</flux:heading>
                        <flux:badge color="brand" variant="outline">Trend</flux:badge>
                    </div>
                    <div class="mt-4 h-48 relative" aria-label="Users trend chart">
                        @php
                            $usersData = $charts['users'];
                            $usersMax = max($usersData);
                        @endphp
                        <div class="flex h-full items-end justify-between gap-1">
                            @foreach ($usersData as $index => $value)
                                @php $height = ($value / $usersMax) * 100; @endphp
                                <div class="flex-1 flex items-end" title="Day {{ $index + 1 }}: {{ $value }} users">
                                    <div class="w-full rounded-t transition-all hover:bg-brand-500/80"
                                         style="height: {{ $height }}%; background: linear-gradient(to top, #2563eb, #3b82f6);"
                                         role="img" aria-label="Day {{ $index + 1 }}: {{ $value }} users"></div>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-3 flex items-center justify-between text-xs text-zinc-500">
                            <span>Day 1</span><span>Day 15</span><span>Day 30</span>
                        </div>
                    </div>
                </flux:card>

                <flux:card class="p-5 bg-zinc-50 dark:bg-zinc-900/50">
                    <div class="flex items-center justify-between">
                        <flux:heading size="lg">Listing fees revenue (30 days)</flux:heading>
                        <flux:badge color="emerald" variant="outline">₦</flux:badge>
                    </div>
                    <div class="mt-4 h-48 relative" aria-label="Revenue chart">
                        @php
                            $revenueData = $charts['revenue'];
                            $revenueMax = max($revenueData);
                        @endphp
                        <div class="flex h-full items-end justify-between gap-1">
                            @foreach ($revenueData as $index => $value)
                                @php $height = ($value / $revenueMax) * 100; @endphp
                                <div class="flex-1 flex items-end" title="Day {{ $index + 1 }}: ₦{{ number_format($value * 1000) }}">
                                    <div class="w-full rounded-t transition-all hover:bg-emerald-500/80"
                                         style="height: {{ $height }}%; background: linear-gradient(to top, #059669, #10b981);"
                                         role="img" aria-label="Day {{ $index + 1 }}: ₦{{ number_format($value * 1000) }}"></div>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-3 flex items-center justify-between text-xs text-zinc-500">
                            <span>Day 1</span><span>Day 15</span><span>Day 30</span>
                        </div>
                    </div>
                </flux:card>
            </div>

            {{-- System Health --}}
            <flux:card class="p-5 bg-zinc-50 dark:bg-zinc-900/50">
                <flux:heading size="lg">System health</flux:heading>
                <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($systemHealth as $key => $health)
                        <div class="group flex items-start gap-3 rounded-xl border border-zinc-200 p-4 transition hover:border-brand-600/40 hover:bg-brand-50/50 dark:border-zinc-700 dark:hover:bg-brand-400/10 dark:bg-zinc-900/50">
                            <div class="flex size-11 shrink-0 items-center justify-center rounded-lg
                                @if ($health['status'] === 'healthy')
                                    bg-emerald-100 text-emerald-600 dark:bg-emerald-400/20 dark:text-emerald-400
                                @else
                                    bg-amber-100 text-amber-600 dark:bg-amber-400/20 dark:text-amber-400
                                @endif
                                group-hover:bg-emerald-600 group-hover:text-white">
                                <flux:icon :icon="$health['status'] === 'healthy' ? 'check-badge' : 'exclamation-triangle'" class="size-5" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="font-medium text-zinc-900 dark:text-white">{{ $health['label'] }}</p>
                                <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $health['detail'] }}</p>
                                <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800">
                                    @php($width = $health['status'] === 'healthy' ? '90%' : '70%')
                                    <div class="h-full rounded-full transition-all
                                        @if ($health['status'] === 'healthy')
                                            bg-emerald-500
                                        @else
                                            bg-amber-500
                                        @endif"
                                         style="width: {{ $width }}"></div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </flux:card>
        </div>

        {{-- Right Column: Quick Actions & Recent Activity --}}
        <div class="space-y-6">
            {{-- Quick Actions --}}
            <flux:card class="p-5 bg-zinc-50 dark:bg-zinc-900/50">
                <flux:heading size="lg">Quick actions</flux:heading>
                <div class="mt-4 grid gap-3">
                    <a href="{{ route('admin.listings') }}" wire:navigate class="group flex items-center gap-3 rounded-xl border border-zinc-200 p-4 transition hover:border-amber-600/40 hover:bg-amber-50/50 dark:border-zinc-700 dark:hover:bg-amber-400/10">
                        <div class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-600 dark:bg-amber-400/20 dark:text-amber-400 group-hover:bg-amber-600 group-hover:text-white">
                            <flux:icon.clipboard-document-check class="size-5" />
                        </div>
                        <div>
                            <p class="font-medium text-zinc-900 dark:text-white">Review listings</p>
                            <p class="text-sm text-zinc-500">{{ $stats['pending_listings' ]}} pending approval</p>
                        </div>
                    </a>
                    <a href="{{ route('admin.sellers') }}" wire:navigate class="group flex items-center gap-3 rounded-xl border border-zinc-200 p-4 transition hover:border-blue-600/40 hover:bg-blue-50/50 dark:border-zinc-700 dark:hover:bg-blue-400/10">
                        <div class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-600 dark:bg-blue-400/20 dark:text-blue-400 group-hover:bg-blue-600 group-hover:text-white">
                            <flux:icon.user-plus class="size-5" />
                        </div>
                        <div>
                            <p class="font-medium text-zinc-900 dark:text-white">Review sellers</p>
                            <p class="text-sm text-zinc-500">{{ $stats['pending_sellers'] }} pending verification</p>
                        </div>
                    </a>
                    <a href="{{ route('admin.hero-slides') }}" wire:navigate class="group flex items-center gap-3 rounded-xl border border-zinc-200 p-4 transition hover:border-brand-600/40 hover:bg-brand-50/50 dark:border-zinc-700 dark:hover:bg-brand-400/10">
                        <div class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-brand-100 text-brand-600 dark:bg-brand-400/20 dark:text-brand-400 group-hover:bg-brand-600 group-hover:text-white">
                            <flux:icon.photo class="size-5" />
                        </div>
                        <div>
                            <p class="font-medium text-zinc-900 dark:text-white">Manage hero slides</p>
                            <p class="text-sm text-zinc-500">Homepage carousel</p>
                        </div>
                    </a>
                    <a href="{{ route('home') }}" target="_blank" class="group flex items-center gap-3 rounded-xl border border-zinc-200 p-4 transition hover:border-emerald-600/40 hover:bg-emerald-50/50 dark:border-zinc-700 dark:hover:bg-emerald-400/10">
                        <div class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-600 dark:bg-emerald-400/20 dark:text-emerald-400 group-hover:bg-emerald-600 group-hover:text-white">
                            <flux:icon.arrow-up-right class="size-5" />
                        </div>
                        <div>
                            <p class="font-medium text-zinc-900 dark:text-white">View live site</p>
                            <p class="text-sm text-zinc-500">Open marketplace in new tab</p>
                        </div>
                    </a>
                </div>
            </flux:card>

            {{-- Recent Activity Tabs --}}
            <flux:card class="p-5 bg-zinc-50 dark:bg-zinc-900/50">
                <flux:heading size="lg">Recent activity</flux:heading>

                <div class="mt-4 border-b border-zinc-200 dark:border-zinc-800" role="tablist">
                    <button type="button" role="tab" aria-selected="true" class="px-1 py-2 text-sm font-medium text-brand-700 border-b-2 border-brand-600 dark:text-brand-400 dark:border-brand-400">Listings</button>
                    <button type="button" role="tab" aria-selected="false" class="px-1 py-2 text-sm font-medium text-zinc-500 hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200">Sellers</button>
                    <button type="button" role="tab" aria-selected="false" class="px-1 py-2 text-sm font-medium text-zinc-500 hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200">Users</button>
                </div>

                <div class="mt-4">
                    {{-- Recent Listings --}}
                    <div class="space-y-3" role="tabpanel">
                        @if ($recentListings->isEmpty())
                            <p class="text-sm text-zinc-500 text-center py-4">No recent listings</p>
                        @else
                            @foreach ($recentListings as $car)
                                <div class="flex items-center gap-3 rounded-lg p-3 hover:bg-zinc-100/50 dark:hover:bg-zinc-800/50">
                                    <div class="aspect-[3/2] w-12 shrink-0 overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                                        @if ($car->coverThumbUrl())
                                            <img src="{{ $car->coverThumbUrl() }}" alt="" class="size-full object-cover" loading="lazy">
                                        @endif
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <a href="{{ route('cars.show', $car) }}" target="_blank" class="font-medium text-zinc-900 hover:text-brand-700 truncate dark:text-white">{{ $car->title }}</a>
                                        <p class="text-xs text-zinc-500">
                                            <flux:badge size="xs" :color="$car->status->color()">{{ $car->status->label() }}</flux:badge>
                                            by {{ $car->seller?->name ?? 'Unknown' }}
                                        </p>
                                    </div>
                                    <flux:button size="sm" variant="ghost" icon="pencil" href="{{ route('admin.listings') }}#car-{{ $car->id }}" wire:navigate />
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            </flux:card>

            {{-- Recent Seller Applications --}}
            <flux:card class="p-5 bg-zinc-50 dark:bg-zinc-900/50">
                <flux:heading size="lg">Recent seller applications</flux:heading>
                <div class="mt-4 space-y-3">
                    @if ($recentSellers->isEmpty())
                        <p class="text-sm text-zinc-500 text-center py-4">No seller applications</p>
                    @else
                        @foreach ($recentSellers as $app)
                            <div class="flex items-center gap-3 rounded-lg p-3 hover:bg-zinc-100/50 dark:hover:bg-zinc-800/50">
                                <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">
                                    <flux:icon.user class="size-5" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="font-medium text-zinc-900 dark:text-white">{{ $app->user->name }}</p>
                                    <p class="text-xs text-zinc-500">{{ $app->user->email }} · {{ $app->created_at->diffForHumans() }}</p>
                                </div>
                                <flux:badge size="sm" :color="match($app->status) { 'pending' => 'amber', 'approved' => 'emerald', 'rejected' => 'rose', default => 'zinc' }">{{ ucfirst($app->status) }}</flux:badge>
                            </div>
                        @endforeach
                    @endif
                </div>
            </flux:card>
        </div>
    </div>
</div>
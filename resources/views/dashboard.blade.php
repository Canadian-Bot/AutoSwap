@extends('layouts.app')

@section('content')
@php
    $user = auth()->user();
    $notifications = $user->notifications()->latest()->limit(5)->get();
    $listingCounts = $user->cars()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
    $savedCount = $user->favorites()->count();
    $totalViews = $user->cars()->sum('views');
    $activeCount = (int) ($listingCounts['active'] ?? 0);
    $pendingCount = (int) ($listingCounts['pending'] ?? 0) + (int) ($listingCounts['rejected'] ?? 0);
    $recentCars = $user->cars()->with('coverImage')->latest()->limit(5)->get();
    $conversations = \App\Models\Conversation::forUser($user->id)->get();
    $unreadMessages = $conversations->sum(fn ($c) => $c->getUnreadCount($user->id));
@endphp
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        {{-- Header with welcome and quick stats --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <flux:heading size="xl" level="1" class="font-display">
                    Welcome back, {{ $user->name }}
                    @if ($user->isKycVerified())
                        <flux:icon.shield-check variant="mini" class="size-5 ml-2 text-emerald-600 dark:text-emerald-400" />
                        <span class="sr-only">KYC Verified</span>
                    @elseif ($user->isVerifiedSeller())
                        <flux:icon.check-badge variant="mini" class="size-5 ml-2 text-brand-600 dark:text-brand-400" />
                        <span class="sr-only">Verified seller</span>
                    @endif
                </flux:heading>
                <flux:subheading>Here's what's happening with your listings and saved cars.</flux:subheading>
            </div>
            <div class="flex items-center gap-3">
                <flux:button href="{{ route('cars.index') }}" variant="ghost" icon="magnifying-glass" wire:navigate>Browse cars</flux:button>
                <flux:button href="{{ route('sell.start') }}" variant="primary" icon="plus" wire:navigate>{{ $user->isVerifiedSeller() ? 'Sell a car' : 'Apply to sell' }}</flux:button>
            </div>
        </div>

        {{-- Stats Cards Row --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <flux:card class="p-5 transition hover:shadow-lg hover:border-brand-600/40">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Active listings</p>
                        <p class="mt-1 font-display text-3xl font-extrabold text-zinc-900 dark:text-white">{{ $activeCount }}</p>
                        <p class="mt-0.5 text-xs text-zinc-500">Live and visible to buyers</p>
                    </div>
                    <div class="rounded-xl bg-brand-50 p-3 dark:bg-brand-400/10">
                        <flux:icon.rectangle-stack class="size-6 text-brand-600 dark:text-brand-400" />
                    </div>
                </div>
            </flux:card>

            <flux:card class="p-5 transition hover:shadow-lg hover:border-amber-600/40">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Pending review</p>
                        <p class="mt-1 font-display text-3xl font-extrabold text-zinc-900 dark:text-white">{{ $pendingCount }}</p>
                        <p class="mt-0.5 text-xs text-zinc-500">{{ (int) ($listingCounts['pending'] ?? 0) }} pending · {{ (int) ($listingCounts['rejected'] ?? 0) }} rejected</p>
                    </div>
                    <div class="rounded-xl bg-amber-50 p-3 dark:bg-amber-400/10">
                        <flux:icon.clock class="size-6 text-amber-600 dark:text-amber-400" />
                    </div>
                </div>
            </flux:card>

            <flux:card class="p-5 transition hover:shadow-lg hover:border-rose-600/40">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Saved cars</p>
                        <p class="mt-1 font-display text-3xl font-extrabold text-zinc-900 dark:text-white">{{ $savedCount }}</p>
                        <p class="mt-0.5 text-xs text-zinc-500">We'll notify you of price drops</p>
                    </div>
                    <div class="rounded-xl bg-rose-50 p-3 dark:bg-rose-400/10">
                        <flux:icon.heart class="size-6 text-rose-600 dark:text-rose-400" />
                    </div>
                </div>
            </flux:card>

            <flux:card class="p-5 transition hover:shadow-lg hover:border-indigo-600/40">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Messages</p>
                        <p class="mt-1 font-display text-3xl font-extrabold text-zinc-900 dark:text-white">{{ $unreadMessages > 0 ? $unreadMessages : '0' }}</p>
                        <p class="mt-0.5 text-xs text-zinc-500">{{ $unreadMessages > 0 ? $unreadMessages . ' unread' : 'No unread messages' }}</p>
                    </div>
                    <div class="rounded-xl bg-indigo-50 p-3 dark:bg-indigo-400/10">
                        <svg class="size-6 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" /></svg>
                    </div>
                </div>
            </flux:card>

            <flux:card class="p-5 transition hover:shadow-lg hover:border-emerald-600/40">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Total views</p>
                        <p class="mt-1 font-display text-3xl font-extrabold text-zinc-900 dark:text-white">{{ number_format($totalViews) }}</p>
                        <p class="mt-0.5 text-xs text-zinc-500">Across all your listings</p>
                    </div>
                    <div class="rounded-xl bg-emerald-50 p-3 dark:bg-emerald-400/10">
                        <flux:icon.eye class="size-6 text-emerald-600 dark:text-emerald-400" />
                    </div>
                </div>
            </flux:card>
        </div>

        {{-- Main Content Grid --}}
        <div class="grid gap-6 lg:grid-cols-3">
            {{-- Left Column: Charts & Activity --}}
            <div class="lg:col-span-2 space-y-6">
                {{-- Views Chart Placeholder --}}
                <flux:card class="p-5">
                    <div class="flex items-center justify-between">
                        <flux:heading size="lg">Listing views (30 days)</flux:heading>
                        <flux:badge color="brand" variant="outline">Mock data</flux:badge>
                    </div>
                    <div class="mt-4 h-48 relative" aria-label="Views chart">
                        @php
                            $chartData = [12, 19, 8, 24, 15, 31, 22, 18, 27, 14, 33, 25, 20, 28, 16, 35, 23, 29, 17, 32, 19, 26, 13, 30, 21, 24, 18, 27, 15, 31];
                            $maxVal = max($chartData);
                        @endphp
                        <div class="flex h-full items-end justify-between gap-1">
                            @foreach ($chartData as $index => $value)
                                @php $height = ($value / $maxVal) * 100; @endphp
                                <div class="flex-1 flex items-end" title="Day {{ $index + 1 }}: {{ $value }} views">
                                    <div class="w-full rounded-t transition-all hover:bg-brand-500/80"
                                         style="height: {{ $height }}%; background: linear-gradient(to top, #2563eb, #3b82f6);"
                                         role="img" aria-label="Day {{ $index + 1 }}: {{ $value }} views"></div>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-3 flex items-center justify-between text-xs text-zinc-500">
                            <span>Day 1</span>
                            <span>Day 15</span>
                            <span>Day 30</span>
                        </div>
                    </div>
                </flux:card>

                {{-- Offers/Swaps Chart Placeholder --}}
                <flux:card class="p-5">
                    <div class="flex items-center justify-between">
                        <flux:heading size="lg">Offers & swaps received</flux:heading>
                        <flux:badge color="emerald" variant="outline">Mock data</flux:badge>
                    </div>
                    <div class="mt-4 h-48 relative" aria-label="Offers chart">
                        @php
                            $offersData = [2, 0, 1, 3, 1, 0, 2, 1, 0, 2, 1, 3, 0, 1, 2, 0, 1, 2, 1, 0, 2, 1, 3, 0, 1, 2, 1, 0, 2, 1];
                            $maxOffers = max($offersData) ?: 1;
                        @endphp
                        <div class="flex h-full items-end justify-between gap-1">
                            @foreach ($offersData as $index => $value)
                                @php $height = ($value / $maxOffers) * 100; @endphp
                                <div class="flex-1 flex items-end" title="Day {{ $index + 1 }}: {{ $value }} offers">
                                    <div class="w-full rounded-t transition-all hover:bg-emerald-500/80"
                                         style="height: {{ $height }}%; background: linear-gradient(to top, #059669, #10b981);"
                                         role="img" aria-label="Day {{ $index + 1 }}: {{ $value }} offers"></div>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-3 flex items-center justify-between text-xs text-zinc-500">
                            <span>Day 1</span>
                            <span>Day 15</span>
                            <span>Day 30</span>
                        </div>
                    </div>
                </flux:card>

                {{-- Recent Activity Feed --}}
                <flux:card class="p-5">
                    <flux:heading size="lg">Recent activity</flux:heading>
                    @if ($notifications->isEmpty() && $recentCars->isEmpty())
                        <div class="mt-4 rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700">
                            <flux:icon.bell class="mx-auto size-10 text-zinc-400" />
                            <p class="mt-3 text-zinc-600 dark:text-zinc-400">No recent activity. List a car or save some favorites to get started!</p>
                        </div>
                    @else
                        <ul class="mt-4 divide-y divide-zinc-100 dark:divide-zinc-800">
                            @foreach ($notifications as $n)
                                @php($ok = str_ends_with((string) ($n->data['kind'] ?? ''), 'approved'))
                                <li class="flex items-start gap-3 py-3" wire:key="notif-{{ $n->id }}">
                                    <div class="flex size-9 shrink-0 items-center justify-center rounded-lg {{ $ok ? 'bg-brand-50 text-brand-600 dark:bg-brand-400/10 dark:text-brand-400' : 'bg-rose-50 text-rose-600 dark:bg-rose-400/10 dark:text-rose-400' }}">
                                        <flux:icon :icon="$ok ? 'check-circle' : 'exclamation-circle'" class="size-5" />
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-medium text-zinc-900 dark:text-white">{{ $n->data['title'] ?? 'Update' }}</p>
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $n->data['message'] ?? '' }}</p>
                                        <p class="mt-0.5 text-xs text-zinc-500">{{ $n->created_at->diffForHumans() }}</p>
                                    </div>
                                    @if (! empty($n->data['url']) && str_starts_with($n->data['url'], '/'))
                                        <flux:button size="sm" variant="ghost" href="{{ $n->data['url'] }}" wire:navigate>Open</flux:button>
                                    @endif
                                </li>
                            @endforeach

                            @foreach ($recentCars as $car)
                                <li class="flex items-start gap-3 py-3" wire:key="car-{{ $car->id }}">
                                    <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">
                                        <flux:icon.rectangle-stack class="size-5" />
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-medium text-zinc-900 dark:text-white">{{ $car->title }}</p>
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">
                                            <flux:badge size="xs" :color="$car->status->color()" class="mr-2">{{ $car->status->label() }}</flux:badge>
                                            {{ number_format($car->views) }} views
                                        </p>
                                        <p class="mt-0.5 text-xs text-zinc-500">{{ $car->updated_at->diffForHumans() }}</p>
                                    </div>
                                    <flux:button size="sm" variant="ghost" href="{{ route('cars.show', $car) }}" target="_blank">View</flux:button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </flux:card>
            </div>

            {{-- Right Column: Quick Actions & Recent Listings --}}
            <div class="space-y-6">
                {{-- Quick Actions --}}
                <flux:card class="p-5">
                    <flux:heading size="lg">Quick actions</flux:heading>
                    <div class="mt-4 grid gap-3">
                        <a href="{{ route('sell.start') }}" wire:navigate class="group flex items-center gap-3 rounded-xl border border-zinc-200 p-4 transition hover:border-brand-600/40 hover:bg-brand-50/50 dark:border-zinc-700 dark:hover:bg-brand-400/10">
                            <div class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-brand-100 text-brand-600 dark:bg-brand-400/20 dark:text-brand-400 group-hover:bg-brand-600 group-hover:text-white">
                                <flux:icon.plus class="size-5" />
                            </div>
                            <div>
                                <p class="font-medium text-zinc-900 dark:text-white">{{ $user->isVerifiedSeller() ? 'Sell a car' : 'Apply to sell' }}</p>
                                <p class="text-sm text-zinc-500">{{ $user->isVerifiedSeller() ? 'List a car with photos in minutes' : 'Become a verified seller to list cars' }}</p>
                            </div>
                        </a>
                        <a href="{{ route('cars.index') }}" class="group flex items-center gap-3 rounded-xl border border-zinc-200 p-4 transition hover:border-emerald-600/40 hover:bg-emerald-50/50 dark:border-zinc-700 dark:hover:bg-emerald-400/10">
                            <div class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-600 dark:bg-emerald-400/20 dark:text-emerald-400 group-hover:bg-emerald-600 group-hover:text-white">
                                <flux:icon.magnifying-glass class="size-5" />
                            </div>
                            <div>
                                <p class="font-medium text-zinc-900 dark:text-white">Browse cars</p>
                                <p class="text-sm text-zinc-500">Find your next car or a swap</p>
                            </div>
                        </a>
                        <a href="{{ route('my.listings') }}" class="group flex items-center gap-3 rounded-xl border border-zinc-200 p-4 transition hover:border-amber-600/40 hover:bg-amber-50/50 dark:border-zinc-700 dark:hover:bg-amber-400/10">
                            <div class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-600 dark:bg-amber-400/20 dark:text-amber-400 group-hover:bg-amber-600 group-hover:text-white">
                                <flux:icon.rectangle-stack class="size-5" />
                            </div>
                            <div>
                                <p class="font-medium text-zinc-900 dark:text-white">My listings</p>
                                <p class="text-sm text-zinc-500">{{ $activeCount }} live · {{ (int) ($listingCounts['pending'] ?? 0) }} pending</p>
                            </div>
                        </a>
                        <a href="{{ route('my.saved') }}" class="group flex items-center gap-3 rounded-xl border border-zinc-200 p-4 transition hover:border-rose-600/40 hover:bg-rose-50/50 dark:border-zinc-700 dark:hover:bg-rose-400/10">
                            <div class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-rose-100 text-rose-600 dark:bg-rose-400/20 dark:text-rose-400 group-hover:bg-rose-600 group-hover:text-white">
                                <flux:icon.heart class="size-5" />
                            </div>
                            <div>
                                <p class="font-medium text-zinc-900 dark:text-white">Saved cars</p>
                                <p class="text-sm text-zinc-500">{{ $savedCount }} saved · price drop alerts</p>
                            </div>
                        </a>
                        <a href="{{ route('my.alerts') }}" class="group flex items-center gap-3 rounded-xl border border-zinc-200 p-4 transition hover:border-amber-600/40 hover:bg-amber-50/50 dark:border-zinc-700 dark:hover:bg-amber-400/10">
                            <div class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-600 dark:bg-amber-400/20 dark:text-amber-400 group-hover:bg-amber-600 group-hover:text-white">
                                <flux:icon.bell class="size-5" />
                            </div>
                            <div>
                                <p class="font-medium text-zinc-900 dark:text-white">Car alerts</p>
                                <p class="text-sm text-zinc-500">Manage your notification preferences</p>
                            </div>
                        </a>
                        <a href="{{ route('messages.index') }}" class="group flex items-center gap-3 rounded-xl border border-zinc-200 p-4 transition hover:border-indigo-600/40 hover:bg-indigo-50/50 dark:border-zinc-700 dark:hover:bg-indigo-400/10">
                            <div class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600 dark:bg-indigo-400/20 dark:text-indigo-400 group-hover:bg-indigo-600 group-hover:text-white">
                                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" /></svg>
                            </div>
                            <div>
                                <p class="font-medium text-zinc-900 dark:text-white">Messages</p>
                                <p class="text-sm text-zinc-500">{{ $unreadMessages > 0 ? $unreadMessages . ' unread' : 'Check conversations' }}</p>
                            </div>
                        </a>
                        <a href="{{ route('guides.index') }}" class="group flex items-center gap-3 rounded-xl border border-zinc-200 p-4 transition hover:border-zinc-600/40 hover:bg-zinc-50/50 dark:border-zinc-700 dark:hover:bg-zinc-400/10">
                            <div class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400 group-hover:bg-zinc-600 group-hover:text-white">
                                <flux:icon.book-open class="size-5" />
                            </div>
                            <div>
                                <p class="font-medium text-zinc-900 dark:text-white">Buying guides</p>
                                <p class="text-sm text-zinc-500">Learn to buy, sell, swap safely</p>
                            </div>
                        </a>
                    </div>
                </flux:card>

                {{-- Recent Listings Table --}}
                <flux:card class="p-5">
                    <div class="flex items-center justify-between">
                        <flux:heading size="lg">Your recent listings</flux:heading>
                        <flux:button size="sm" variant="ghost" href="{{ route('my.listings') }}" wire:navigate>View all</flux:button>
                    </div>
                    @if ($recentCars->isEmpty())
                        <div class="mt-4 rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700">
                            <flux:icon.rectangle-stack class="mx-auto size-10 text-zinc-400" />
                            <p class="mt-3 text-zinc-600 dark:text-zinc-400">No listings yet</p>
                            <flux:button size="sm" variant="primary" href="{{ route('sell.start') }}" class="mt-3" wire:navigate>{{ $user->isVerifiedSeller() ? 'Create your first listing' : 'Apply to sell' }}</flux:button>
                        </div>
                    @else
                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full" role="table">
                                <thead>
                                    <tr class="border-b border-zinc-200 dark:border-zinc-800">
                                        <th class="text-left py-2 pr-3 text-xs font-semibold uppercase tracking-wider text-zinc-500">Car</th>
                                        <th class="text-left py-2 pr-3 text-xs font-semibold uppercase tracking-wider text-zinc-500 hidden md:table-cell">Status</th>
                                        <th class="text-left py-2 pr-3 text-xs font-semibold uppercase tracking-wider text-zinc-500 hidden lg:table-cell">Views</th>
                                        <th class="text-right py-2 text-xs font-semibold uppercase tracking-wider text-zinc-500">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                                    @foreach ($recentCars as $car)
                                        <tr class="hover:bg-zinc-50/50 dark:hover:bg-zinc-800/50" wire:key="recent-{{ $car->id }}">
                                            <td class="py-3 pr-3">
                                                <div class="flex items-center gap-3">
                                                    <div class="aspect-[3/2] w-16 shrink-0 overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                                                        @if ($car->coverThumbUrl())
                                                            <img src="{{ $car->coverThumbUrl() }}" alt="" class="size-full object-cover" loading="lazy">
                                                        @endif
                                                    </div>
                                                    <div class="min-w-0">
                                                        <a href="{{ route('cars.show', $car) }}" target="_blank" class="font-medium text-zinc-900 hover:text-brand-700 dark:text-white dark:hover:text-brand-400">{{ $car->title }}</a>
                                                        <p class="text-sm text-zinc-500 truncate">{{ $car->city }}, {{ $car->state }}</p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-3 pr-3 hidden md:table-cell">
                                                <flux:badge size="sm" :color="$car->status->color()">{{ $car->status->label() }}</flux:badge>
                                            </td>
                                            <td class="py-3 pr-3 hidden lg:table-cell text-sm text-zinc-600 dark:text-zinc-400">{{ number_format($car->views) }}</td>
                                            <td class="py-3 text-right">
                                                <div class="inline-flex gap-1">
                                                    <a href="{{ route('sell.edit', $car) }}" wire:navigate class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-800">
                                                        <flux:icon.pencil variant="micro" class="size-3.5" /> Edit
                                                    </a>
                                                    <a href="{{ route('cars.show', $car) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium text-brand-700 hover:bg-brand-50 dark:text-brand-300 dark:hover:bg-brand-400/10">
                                                        <flux:icon.eye variant="micro" class="size-3.5" /> View
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </flux:card>
            </div>
        </div>
    </div>
@endsection
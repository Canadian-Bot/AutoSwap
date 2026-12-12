<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', ['title' => $title ?? null])
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800" x-data="{ sidebarOpen: false }">
        <!-- Sidebar -->
        <aside id="sidebar"
             class="fixed inset-y-0 left-0 z-50 w-64 transform bg-zinc-50 dark:bg-zinc-900 border-r border-zinc-200 dark:border-zinc-700 transition-transform duration-200 ease-in-out lg:translate-x-0"
             :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
            <div class="flex h-full flex-col">
                <!-- Sidebar Header -->
                <div class="flex h-16 items-center justify-between border-b border-zinc-200 dark:border-zinc-700 px-4">
                    <a href="{{ route('dashboard') }}" class="flex items-center space-x-2" wire:navigate>
                        <x-app-logo class="size-8" href="#"></x-app-logo>
                    </a>
                    <button type="button" class="lg:hidden p-2 text-zinc-500 hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200" @click="sidebarOpen = false" aria-label="Close sidebar">
                        <svg class="size-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <!-- Navigation -->
                <nav class="flex-1 overflow-y-auto p-4 space-y-6">
                    <div>
                        <p class="text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider mb-3">Platform</p>
                        <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800 {{ request()->routeIs('dashboard') ? 'bg-brand-50 text-brand-700 dark:bg-brand-400/10 dark:text-brand-400' : '' }}">
                            <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                            Dashboard
                        </a>
                        <a href="{{ route('sell.start') }}" wire:navigate data-test="nav-sell" class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800 {{ request()->routeIs('sell.start', 'sell.create') ? 'bg-brand-50 text-brand-700 dark:bg-brand-400/10 dark:text-brand-400' : '' }}">
                            <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            Sell a car
                        </a>
                        <a href="{{ route('my.listings') }}" wire:navigate class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800 {{ request()->routeIs('my.listings', 'sell.edit') ? 'bg-brand-50 text-brand-700 dark:bg-brand-400/10 dark:text-brand-400' : '' }}">
                            <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                            My listings
                        </a>
                        @auth
                            @php $unreadMessages = \App\Models\Message::query()->where('receiver_id', auth()->id())->where('is_read', false)->count(); @endphp
                            <a href="{{ route('messages.index') }}" data-test="nav-messages" class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800 {{ request()->routeIs('messages.*', 'cars.messages.*') ? 'bg-brand-50 text-brand-700 dark:bg-brand-400/10 dark:text-brand-400' : '' }}">
                                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                                Messages
                                @if ($unreadMessages)
                                    <span class="ml-auto rounded-full bg-brand-600 px-2 py-0.5 text-xs font-semibold text-white" data-test="nav-unread">{{ $unreadMessages }}</span>
                                @endif
                            </a>
                            <a href="{{ route('my.offers') }}" wire:navigate class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800 {{ request()->routeIs('my.offers') ? 'bg-brand-50 text-brand-700 dark:bg-brand-400/10 dark:text-brand-400' : '' }}">
                                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"></path></svg>
                                Offers &amp; swaps
                            </a>
                            <a href="{{ route('my.saved') }}" wire:navigate class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800 {{ request()->routeIs('my.saved') ? 'bg-brand-50 text-brand-700 dark:bg-brand-400/10 dark:text-brand-400' : '' }}">
                                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                                Saved cars
                            </a>
                        @endauth
                        <a href="{{ route('about') }}" wire:navigate class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800 {{ request()->routeIs('about') ? 'bg-brand-50 text-brand-700 dark:bg-brand-400/10 dark:text-brand-400' : '' }}">
                            <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            About
                        </a>
                    </div>

                    @can('admin')
                        @php
                            $pendingListings = \App\Models\Car::query()->where('status', \App\Enums\CarStatus::Pending)->count();
                            $pendingSellers = \App\Models\SellerApplication::query()->pending()->count();
                        @endphp
                        <div class="border-t border-zinc-200 dark:border-zinc-700 pt-4">
                            <p class="text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider mb-3">Admin</p>
                            <a href="{{ route('admin.listings') }}" wire:navigate data-test="nav-admin-listings" class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800 {{ request()->routeIs('admin.listings') ? 'bg-brand-50 text-brand-700 dark:bg-brand-400/10 dark:text-brand-400' : '' }}">
                                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                                Listings
                                @if ($pendingListings)
                                    <span class="ml-auto px-2 py-0.5 text-xs font-medium bg-amber-100 text-amber-800 dark:bg-amber-400/20 dark:text-amber-300 rounded-full">{{ $pendingListings }}</span>
                                @endif
                            </a>
                            <a href="{{ route('admin.sellers') }}" wire:navigate data-test="nav-admin-sellers" class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800 {{ request()->routeIs('admin.sellers') ? 'bg-brand-50 text-brand-700 dark:bg-brand-400/10 dark:text-brand-400' : '' }}">
                                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                                Sellers
                                @if ($pendingSellers)
                                    <span class="ml-auto px-2 py-0.5 text-xs font-medium bg-amber-100 text-amber-800 dark:bg-amber-400/20 dark:text-amber-300 rounded-full">{{ $pendingSellers }}</span>
                                @endif
                            </a>
                            <a href="{{ route('admin.hero-slides') }}" wire:navigate class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800 {{ request()->routeIs('admin.hero-slides') ? 'bg-brand-50 text-brand-700 dark:bg-brand-400/10 dark:text-brand-400' : '' }}">
                                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                Hero slides
                            </a>
                        </div>
                    @endcan
                </nav>

                <!-- View Site Link -->
                <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">
                    <a href="{{ route('home') }}" class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800">
                        <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"></path></svg>
                        View site
                    </a>
                </div>

                <!-- Desktop User Menu -->
                <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">
                    @if (auth()->check())
                        <div class="relative" x-data="{ open: false }">
                            <button type="button" class="flex w-full items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800" @click="open = !open">
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white">
                                    {{ auth()->user()->initials() }}
                                </div>
                                <div class="flex-1 text-left truncate">{{ auth()->user()->name }}</div>
                                <svg class="size-5 shrink-0" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                            </button>

                            <div x-show="open" x-transition:leave="transition ease-in duration-100" x-transition:enter="transition ease-out duration-100" class="absolute bottom-full left-0 right-0 mb-2 z-50" @click.outside="open = false">
                                <div class="rounded-xl border border-zinc-200 bg-white shadow-lg dark:border-zinc-700 dark:bg-zinc-900 overflow-hidden">
                                    <div class="px-3 py-2 border-b border-zinc-200 dark:border-zinc-700">
                                        <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ auth()->user()->name }}</p>
                                        <p class="text-xs text-zinc-500 dark:text-zinc-400 truncate">{{ auth()->user()->email }}</p>
                                    </div>
                                    <a href="/settings/profile" wire:navigate class="flex items-center gap-3 px-3 py-2 text-sm text-zinc-700 hover:bg-zinc-50 dark:text-zinc-300 dark:hover:bg-zinc-800">
                                    <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                    Settings
                                </a>
                                <div class="border-t border-zinc-200 dark:border-zinc-700 my-1"></div>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="flex w-full items-center gap-3 px-3 py-2 text-sm text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-400/10">
                                        <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                                        Log Out
                                    </button>
                                </form>
                                </div>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="flex w-full items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800">
                            <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                            Log In
                        </a>
                    @endif
                </div>
            </div>
        </aside>

        <!-- Mobile Sidebar Overlay -->
        <div x-show="sidebarOpen" x-transition:enter="transition ease-in-out duration-200" x-transition:leave="transition ease-in-out duration-200" class="fixed inset-0 z-40 bg-black/50 lg:hidden" @click="sidebarOpen = false" aria-hidden="true"></div>

        <!-- Mobile Header -->
        <header class="lg:hidden fixed top-0 left-0 right-0 z-30 h-16 border-b border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex h-full items-center justify-between px-4">
                <button type="button" class="p-2 text-zinc-500 hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200" @click="sidebarOpen = true" aria-label="Open sidebar">
                    <svg class="size-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <a href="{{ route('dashboard') }}" class="flex items-center space-x-2" wire:navigate>
                    <x-app-logo class="size-8" href="#"></x-app-logo>
                </a>
                <div class="w-10"></div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="lg:ml-64 pt-16 lg:pt-0 min-h-screen bg-white dark:bg-zinc-800">
            {{-- Full-page Livewire/Volt components pass their content as $slot; @extends views use the section. --}}
            @isset($slot)
                {{ $slot }}
            @else
                @yield('content')
            @endisset

            @fluxScripts

            {{-- Global toast notifications --}}
            <div x-data="{ show: false, message: '', type: 'success', t: null }"
                 x-on:notify.window="message = $event.detail?.message || ''; type = $event.detail?.type || 'success'; show = true; clearTimeout(t); t = setTimeout(() => show = false, 4500)"
                 class="pointer-events-none fixed inset-x-0 bottom-24 z-[70] flex justify-center px-4 lg:bottom-8" role="status" aria-live="polite">
                <div x-show="show" x-cloak x-transition.opacity.duration.200ms
                     :class="['pointer-events-auto flex max-w-md items-start gap-3 rounded-2xl px-5 py-4 text-sm shadow-2xl ring-1',
                         type === 'success' ? 'bg-green-600 text-white dark:bg-green-500' : (type === 'error' ? 'bg-red-600 text-white dark:bg-red-500' : 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900')]"
                     data-test="toast">
                    <svg x-show="type === 'success'" class="mt-0.5 size-5 shrink-0 text-green-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <svg x-show="type !== 'success'" class="mt-0.5 size-5 shrink-0 text-brand-400 dark:text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                    <p x-text="message"></p>
                    <button type="button" x-on:click="show = false" class="ml-2 opacity-70 hover:opacity-100" aria-label="Dismiss">
                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
            </div>
        </main>
        <x-live-chat account />
    </body>
</html>
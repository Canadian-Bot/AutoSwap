<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky stashable class="border-r border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

            <a href="{{ route('dashboard') }}" class="mr-5 flex items-center space-x-2" wire:navigate>
                <x-app-logo class="size-8" href="#"></x-app-logo>
            </a>

            <flux:navlist variant="outline">
                <flux:navlist.group heading="Platform" class="grid">
                    <flux:navlist.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>Dashboard</flux:navlist.item>
                    <flux:navlist.item icon="plus-circle" :href="route('sell.start')" :current="request()->routeIs('sell.start', 'sell.create')" wire:navigate data-test="nav-sell">Sell a car</flux:navlist.item>
                    <flux:navlist.item icon="rectangle-stack" :href="route('my.listings')" :current="request()->routeIs('my.listings', 'sell.edit')" wire:navigate>My listings</flux:navlist.item>
                    <flux:navlist.item icon="information-circle" :href="route('about')" :current="request()->routeIs('about')" wire:navigate>About</flux:navlist.item>
                </flux:navlist.group>

                @can('admin')
                    @php
                        $pendingListings = \App\Models\Car::query()->where('status', \App\Enums\CarStatus::Pending)->count();
                        $pendingSellers = \App\Models\SellerApplication::query()->pending()->count();
                    @endphp
                    <flux:navlist.group heading="Admin" class="grid">
                        <flux:navlist.item icon="clipboard-document-check" :href="route('admin.listings')" :current="request()->routeIs('admin.listings')" :badge="$pendingListings ?: null" badge:color="amber" wire:navigate data-test="nav-admin-listings">Listings</flux:navlist.item>
                        <flux:navlist.item icon="user-plus" :href="route('admin.sellers')" :current="request()->routeIs('admin.sellers')" :badge="$pendingSellers ?: null" badge:color="amber" wire:navigate data-test="nav-admin-sellers">Sellers</flux:navlist.item>
                        <flux:navlist.item icon="photo" :href="route('admin.hero-slides')" :current="request()->routeIs('admin.hero-slides')" wire:navigate>Hero slides</flux:navlist.item>
                    </flux:navlist.group>
                @endcan
            </flux:navlist>

            <flux:spacer />

            <flux:navlist variant="outline">
                <flux:navlist.item icon="globe-alt" :href="route('home')">View site</flux:navlist.item>
            </flux:navlist>

            <!-- Desktop User Menu -->
            <flux:dropdown position="bottom" align="start">
                <flux:profile
                    :name="auth()->user()->name"
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevrons-up-down"
                />

                <flux:menu class="w-[220px]">
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                                <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                    <span
                                        class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white"
                                    >
                                        {{ auth()->user()->initials() }}
                                    </span>
                                </span>

                                <div class="grid flex-1 text-left text-sm leading-tight">
                                    <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                    <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item href="/settings/profile" icon="cog" wire:navigate>Settings</flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                            {{ __('Log Out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                                <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                    <span
                                        class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white"
                                    >
                                        {{ auth()->user()->initials() }}
                                    </span>
                                </span>

                                <div class="grid flex-1 text-left text-sm leading-tight">
                                    <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                    <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item href="/settings/profile" icon="cog" wire:navigate>Settings</flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                            {{ __('Log Out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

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
    </body>
</html>

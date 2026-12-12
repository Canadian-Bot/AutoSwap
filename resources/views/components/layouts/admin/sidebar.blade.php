<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky stashable class="border-r border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

            <a href="{{ route('admin.dashboard') }}" class="mr-5 flex items-center space-x-2" wire:navigate>
                <x-app-logo class="size-8" href="#"></x-app-logo>
            </a>

            <flux:navlist variant="outline">
                <flux:navlist.group heading="Admin" class="grid">
                    <flux:navlist.item icon="home" :href="route('admin.dashboard')" :current="request()->routeIs('admin.dashboard')" wire:navigate data-test="nav-admin-dashboard">Dashboard</flux:navlist.item>
                    <flux:navlist.item icon="clipboard-document-check" :href="route('admin.listings')" :current="request()->routeIs('admin.listings')" wire:navigate data-test="nav-admin-listings">Listings</flux:navlist.item>
                    <flux:navlist.item icon="user-plus" :href="route('admin.sellers')" :current="request()->routeIs('admin.sellers')" wire:navigate data-test="nav-admin-sellers">Sellers</flux:navlist.item>
                    @php $openReports = \App\Models\Report::query()->open()->count(); @endphp
                    <flux:navlist.item icon="flag" :href="route('admin.reports')" :current="request()->routeIs('admin.reports')" :badge="$openReports ?: null" badge:color="red" wire:navigate data-test="nav-admin-reports">Reports</flux:navlist.item>
                    <flux:navlist.item icon="users" :href="route('admin.users')" :current="request()->routeIs('admin.users')" wire:navigate data-test="nav-admin-users">Users</flux:navlist.item>
                    @php $pendingFeatured = \App\Models\Car::query()->where('featured_status', 'pending')->count(); @endphp
                    <flux:navlist.item icon="star" :href="route('admin.featured')" :current="request()->routeIs('admin.featured')" :badge="$pendingFeatured ?: null" badge:color="amber" wire:navigate data-test="nav-admin-featured">Featured</flux:navlist.item>
                    <flux:navlist.item icon="megaphone" :href="route('admin.ad-campaigns')" :current="request()->routeIs('admin.ad-campaigns')" wire:navigate data-test="nav-admin-ads">Ad campaigns</flux:navlist.item>
                    <flux:navlist.item icon="banknotes" :href="route('admin.payments')" :current="request()->routeIs('admin.payments')" wire:navigate data-test="nav-admin-payments">Payments</flux:navlist.item>
                    <flux:navlist.item icon="clock" :href="route('admin.activity')" :current="request()->routeIs('admin.activity')" wire:navigate data-test="nav-admin-activity">Activity log</flux:navlist.item>
                    <flux:navlist.item icon="cog-6-tooth" :href="route('admin.settings')" :current="request()->routeIs('admin.settings')" wire:navigate data-test="nav-admin-settings">Site settings</flux:navlist.item>
                    <flux:navlist.item icon="photo" :href="route('admin.hero-slides')" :current="request()->routeIs('admin.hero-slides')" wire:navigate>Hero slides</flux:navlist.item>
                    @can('manage-admins')
                        <flux:navlist.item icon="user-circle" :href="route('admin.admins')" :current="request()->routeIs('admin.admins')" wire:navigate>Admins</flux:navlist.item>
                    @endcan
                </flux:navlist.group>
            </flux:navlist>

            <flux:spacer />

            <flux:navlist variant="outline">
                <flux:navlist.item icon="squares-2x2" :href="route('dashboard')" wire:navigate>My account</flux:navlist.item>
                <flux:navlist.item icon="globe-alt" :href="route('home')">View site</flux:navlist.item>
            </flux:navlist>

            @auth
                <flux:dropdown position="top" align="start">
                    <flux:profile :name="auth()->user()->name" :initials="auth()->user()->initials()" icon-trailing="chevrons-up-down" />
                    <flux:menu class="w-[220px]">
                        <div class="px-2 py-1.5 text-sm">
                            <p class="truncate font-semibold">{{ auth()->user()->name }}</p>
                            <p class="truncate text-xs text-zinc-500">{{ auth()->user()->email }}</p>
                        </div>
                        <flux:menu.separator />
                        <flux:menu.item href="/settings/profile" icon="cog" wire:navigate>Settings</flux:menu.item>
                        <flux:menu.separator />
                        <form method="POST" action="{{ route('logout') }}" class="w-full">
                            @csrf
                            <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">Log out</flux:menu.item>
                        </form>
                    </flux:menu>
                </flux:dropdown>
            @endauth
        </flux:sidebar>

        {{-- Mobile header: opens the stashed sidebar on small screens --}}
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
            <flux:spacer />
            <span class="font-display font-semibold">Admin</span>
        </flux:header>

        {{ $slot }}

        {{-- Global toast notifications --}}
        <div x-data="{ show: false, message: '', type: 'success', t: null }"
             x-on:notify.window="message = $event.detail?.message || ''; type = $event.detail?.type || 'success'; show = true; clearTimeout(t); t = setTimeout(() => show = false, 4500)"
             class="pointer-events-none fixed inset-x-0 bottom-24 z-[70] flex justify-center px-4 lg:bottom-8" role="status" aria-live="polite">
            <div x-show="show" x-cloak x-transition.opacity.duration.200ms
                 :class="['pointer-events-auto flex max-w-md items-start gap-3 rounded-2xl px-5 py-4 text-sm shadow-2xl ring-1',
                     type === 'success' ? 'bg-green-600 text-white dark:bg-green-500' : (type === 'error' ? 'bg-red-600 text-white dark:bg-red-500' : 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900')]"
                 data-test="toast">
                <p x-text="message"></p>
                <button type="button" x-on:click="show = false" class="ml-2 opacity-70 hover:opacity-100" aria-label="Dismiss">
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
        </div>

        @fluxScripts
    </body>
</html>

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
                    <flux:navlist.item icon="clipboard-document-check" :href="route('admin.listings')" :current="request()->routeIs('admin.listings')" wire:navigate data-test="nav-admin-listings">Listings</flux:navlist.item>
                    <flux:navlist.item icon="user-plus" :href="route('admin.sellers')" :current="request()->routeIs('admin.sellers')" wire:navigate data-test="nav-admin-sellers">Sellers</flux:navlist.item>
                    <flux:navlist.item icon="photo" :href="route('admin.hero-slides')" :current="request()->routeIs('admin.hero-slides')" wire:navigate>Hero slides</flux:navlist.item>
                </flux:navlist.group>
            </flux:navlist>

            <flux:spacer />

            <flux:navlist variant="outline">
                <flux:navlist.item icon="globe-alt" :href="route('home')">View site</flux:navlist.item>
            </flux:navlist>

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
        </flux:sidebar>
    </body>
</html>
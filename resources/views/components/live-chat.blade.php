{{--
    Third-party live chat widget pasted by a super admin on Admin › Site settings.
    Output as-is (it's the provider's script). Never rendered on admin pages.
    <x-live-chat />            public pages
    <x-live-chat account />    signed-in account pages (only if "show on account pages" is on)
--}}
@props(['account' => false])

@if (config('autoswap.live_chat.enabled') && filled(config('autoswap.live_chat.code')) && (! $account || config('autoswap.live_chat.on_account_pages')))
    <!-- Live chat widget (Admin › Site settings) -->
    {!! config('autoswap.live_chat.code') !!}
@endif

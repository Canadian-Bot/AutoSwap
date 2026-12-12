<x-layouts.public>
    {{-- 1. Find a car --}}
    @include('home.hero')
    <x-ad-slot placement="home_hero" wrap="mx-auto mt-8 max-w-7xl px-4 sm:px-6 lg:px-8" />
    @include('home.recently-viewed')
    @include('home.browse-makes')
    @include('home.featured')
    <x-ad-slot placement="home_sidebar" wrap="mx-auto my-8 max-w-7xl px-4 sm:px-6 lg:px-8" />
    @include('home.shop-by')
    @include('home.price-drops')

    {{-- 2. How AutoSwap works and swapping --}}
    @include('home.how-it-works')
    @include('home.swap')
    @include('home.latest')

    {{-- 3. Tools --}}
    @include('home.tools')

    {{-- 4. Trust --}}
    @include('home.places-and-dealers')
    @include('home.trust')
    @include('home.testimonials')

    {{-- 5. Learn and stay in touch --}}
    @include('home.guides')
    @include('home.alerts-and-app')
    @include('home.cta')
</x-layouts.public>

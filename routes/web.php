<?php

use App\Http\Controllers\AdCampaignController;
use App\Http\Controllers\CarController;
use App\Http\Controllers\ContinueToLoginController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\FeaturedPaymentController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\OfferController;
use App\Http\Controllers\PaymentController;
use App\Livewire\CarBrowse;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PhotoCreditController;
use App\Http\Controllers\SuggestController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::get('/', HomeController::class)->name('home');

// SEO + installable app
Route::get('sitemap.xml', [\App\Http\Controllers\SeoController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [\App\Http\Controllers\SeoController::class, 'robots'])->name('robots');
Route::view('offline', 'offline')->name('offline');

Route::get('cars', CarBrowse::class)->name('cars.index');
Route::get('cars/{car:slug}', [CarController::class, 'show'])->name('cars.show');
Route::get('cars/{car:slug}/phone', \App\Http\Controllers\SellerPhoneController::class)
    ->middleware('throttle:20,1')
    ->name('cars.phone');

// Guest clicks an action (offer, swap, pay, save): log in, then return to the page.
Route::get('login/continue', ContinueToLoginController::class)->name('login.intended');

Route::get('guides', [GuideController::class, 'index'])->name('guides.index');
Route::get('guides/{post:slug}', [GuideController::class, 'show'])->name('guides.show');

Route::get('about', fn () => view('about'))->name('about');

Route::get('photo-credits', PhotoCreditController::class)->name('photo-credits');

Route::get('api/suggest', SuggestController::class)
    ->middleware('throttle:60,1')
    ->name('api.suggest');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
    Volt::route('settings/password', 'settings.password')->name('settings.password');
    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');
});

// Selling: apply to become a verified seller, then list cars (each listing is reviewed by an admin).
Route::middleware(['auth', 'verified'])->group(function () {
    Volt::route('sell', 'sell.apply')->name('sell.start');
    // Unverified users are sent back to /sell (the application) by the component itself.
    Volt::route('sell/new', 'sell.listing-form')->name('sell.create');
    // The component authorises CarPolicy::update in mount() and on every action (403 otherwise). A can: route
    // middleware would not work here: Livewire binds {car} itself, after route middleware has run.
    Volt::route('sell/{car:slug}/edit', 'sell.listing-form')->name('sell.edit');
    Volt::route('my/listings', 'my.listings')->name('my.listings');
    Volt::route('my/saved', 'my.saved')->name('my.saved');
    Route::get('my/offers', \App\Livewire\My\Offers::class)->name('my.offers');
    Volt::route('my/alerts', 'my.alerts')->name('my.alerts');
});

// Saved cars toggle (POST only: save, unsave, or flip).
Route::post('cars/{car}/favorite', FavoriteController::class)
    ->middleware(['auth'])
    ->name('cars.favorite');

// Offers & Swaps
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('cars/{car}/offers', [OfferController::class, 'store'])->name('cars.offers.store');
    Route::put('offers/{offer}', [OfferController::class, 'update'])->name('offers.update');
    Route::delete('offers/{offer}', [OfferController::class, 'destroy'])->name('offers.destroy');
    Route::post('offers/{offer}/accept-counter', [OfferController::class, 'acceptCounter'])->name('offers.accept-counter');
    Route::post('offers/{offer}/reject-counter', [OfferController::class, 'rejectCounter'])->name('offers.reject-counter');
});

// Payments
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('cars/{car}/pay', [PaymentController::class, 'initialize'])->name('cars.pay');
    Route::post('cars/{car}/feature', [FeaturedPaymentController::class, 'initialize'])->name('cars.feature');
});
Route::get('payment/callback', [PaymentController::class, 'callback'])->name('payment.callback');
Route::post('payment/webhook', [PaymentController::class, 'webhook'])->name('payment.webhook');
Route::get('payment/featured/callback', [FeaturedPaymentController::class, 'callback'])->name('featured.payment.callback');
Route::post('payment/featured/webhook', [FeaturedPaymentController::class, 'webhook'])->name('featured.payment.webhook');

// Ad Campaigns
Route::middleware(['auth', 'verified'])->group(function () {
    Volt::route('my/ad-campaigns', 'my.ad-campaigns')->name('my.ad-campaigns');
    Route::post('ad-campaigns/{campaign}/pay', [AdCampaignController::class, 'initialize'])->name('ad-campaigns.pay');
});
Route::get('payment/ad/callback/{campaign}', [AdCampaignController::class, 'callback'])->name('ad.payment.callback');
Route::post('payment/ad/webhook', [AdCampaignController::class, 'webhook'])->name('ad.payment.webhook');
// Sponsored links: count + charge the click, then redirect to the advertiser.
Route::get('ads/{campaign}/click', \App\Http\Controllers\AdClickController::class)
    ->middleware('throttle:60,1')
    ->name('ads.click');

// Messages
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('cars/{car}/messages', [MessageController::class, 'show'])->name('cars.messages.show');
    Route::get('cars/{car}/messages/poll', [MessageController::class, 'poll'])->middleware('throttle:120,1')->name('cars.messages.poll');
    Route::get('cars/{car}/messages/{offer}', [MessageController::class, 'show'])->whereNumber('offer')->name('cars.messages.show.offer');
    Route::get('cars/{car}/messages/{offer}/poll', [MessageController::class, 'poll'])->whereNumber('offer')->middleware('throttle:120,1')->name('cars.messages.poll.offer');
    Route::post('cars/{car}/messages', [MessageController::class, 'store'])->middleware('throttle:30,1')->name('cars.messages.store');
    Route::post('cars/{car}/messages/{offer}', [MessageController::class, 'store'])->whereNumber('offer')->middleware('throttle:30,1')->name('cars.messages.store.offer');
    Route::put('messages/{message}/read', [MessageController::class, 'markAsRead'])->name('messages.read');
});

// Reports about a listing or a person (reviewed on /admin/reports).
Route::post('reports', [\App\Http\Controllers\ReportController::class, 'store'])
    ->middleware(['auth', 'verified', 'throttle:10,1'])
    ->name('reports.store');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Volt::route('', 'admin.dashboard')->name('dashboard');
    Volt::route('hero-slides', 'admin.hero-slides')->name('hero-slides');
    Volt::route('listings', 'admin.listings')->name('listings');
    Volt::route('sellers', 'admin.sellers')->name('sellers');
    Volt::route('ad-campaigns', 'admin.ad-campaigns')->name('ad-campaigns');
    Volt::route('featured', 'admin.featured')->name('featured');
    Volt::route('payments', 'admin.payments')->name('payments');
    Volt::route('users', 'admin.users')->name('users');
    Volt::route('reports', 'admin.reports')->name('reports');
    Volt::route('activity', 'admin.activity')->name('activity');
    Volt::route('settings', 'admin.settings')->name('settings');
    Route::get('kyc/{application}/{document}', \App\Http\Controllers\KycDocumentController::class)
        ->whereIn('document', \App\Models\SellerApplication::KYC_DOCUMENTS)
        ->name('kyc.document');
    Volt::route('admins', 'admin.admins')->name('admins');
});

require __DIR__.'/auth.php';

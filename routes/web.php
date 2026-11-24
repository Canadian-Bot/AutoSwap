<?php

use App\Http\Controllers\CarController;
use App\Http\Controllers\ContinueToLoginController;
use App\Http\Controllers\FavoriteController;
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

Route::get('cars', CarBrowse::class)->name('cars.index');
Route::get('cars/{car:slug}', [CarController::class, 'show'])->name('cars.show');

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
Route::middleware(['auth'])->group(function () {
    Volt::route('sell', 'sell.apply')->name('sell.start');
    // Unverified users are sent back to /sell (the application) by the component itself.
    Volt::route('sell/new', 'sell.listing-form')->name('sell.create');
    // The component authorises CarPolicy::update in mount() and on every action (403 otherwise). A can: route
    // middleware would not work here: Livewire binds {car} itself, after route middleware has run.
    Volt::route('sell/{car:slug}/edit', 'sell.listing-form')->name('sell.edit');
    Volt::route('my/listings', 'my.listings')->name('my.listings');
    Volt::route('my/saved', 'my.saved')->name('my.saved');
    Volt::route('my/offers', 'my.offers')->name('my.offers');
    Volt::route('my/alerts', 'my.alerts')->name('my.alerts');
});

// Saved cars toggle (POST only: save, unsave, or flip).
Route::post('cars/{car}/favorite', FavoriteController::class)
    ->middleware(['auth'])
    ->name('cars.favorite');

// Offers & Swaps
Route::middleware(['auth'])->group(function () {
    Route::post('cars/{car}/offers', [OfferController::class, 'store'])->name('cars.offers.store');
    Route::put('offers/{offer}', [OfferController::class, 'update'])->name('offers.update');
    Route::delete('offers/{offer}', [OfferController::class, 'destroy'])->name('offers.destroy');
});

// Payments
Route::middleware(['auth'])->group(function () {
    Route::post('cars/{car}/pay', [PaymentController::class, 'initialize'])->name('cars.pay');
});
Route::get('payment/callback', [PaymentController::class, 'callback'])->name('payment.callback');
Route::post('payment/webhook', [PaymentController::class, 'webhook'])->name('payment.webhook');

// Messages
Route::middleware(['auth'])->group(function () {
    Route::get('messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('cars/{car}/messages', [MessageController::class, 'show'])->name('cars.messages.show');
    Route::post('cars/{car}/messages', [MessageController::class, 'store'])->name('cars.messages.store');
    Route::put('messages/{message}/read', [MessageController::class, 'markAsRead'])->name('messages.read');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Volt::route('', 'admin.dashboard')->name('dashboard');
    Volt::route('hero-slides', 'admin.hero-slides')->name('hero-slides');
    Volt::route('listings', 'admin.listings')->name('listings');
    Volt::route('sellers', 'admin.sellers')->name('sellers');
});

require __DIR__.'/auth.php';

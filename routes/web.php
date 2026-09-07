<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerifyOtpController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
// Aliased: there are two ListingController classes, one for browsing and one
// for the seller's own listings.
use App\Http\Controllers\Seller\ListingController as SellerListingController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

/*
 | Guest-only routes. The `guest` middleware bounces anyone already logged in,
 | so a signed-in user cannot land on the registration form.
 */
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    /*
     | Verification is also guest-only: the account is not usable until the
     | address is confirmed, so the user is not logged in while doing it.
     | Throttled because the code is only six digits.
     */
    Route::get('/verify', [VerifyOtpController::class, 'show'])->name('verify.show');
    Route::post('/verify', [VerifyOtpController::class, 'verify'])
        ->middleware('throttle:10,1')->name('verify.submit');
    Route::post('/verify/resend', [VerifyOtpController::class, 'resend'])
        ->middleware('throttle:3,1')->name('verify.resend');
});

/*
 | The signed-in application.
 |
 | Two middleware, in this order and for two different reasons:
 |   auth    - is there anybody logged in at all? If not, off to /login.
 |   active  - is that account still allowed in? Re-read on every request,
 |             so a suspension bites immediately instead of at next login.
 |
 | Every screen from here on - orders, payments, reviews, broadcasts - belongs
 | inside this group.
 */
Route::middleware(['auth', 'active'])->group(function () {
    // UC06 Browse & Search Listings
    Route::get('/browse', [ListingController::class, 'index'])->name('browse');
    Route::get('/listings/{listing}', [ListingController::class, 'show'])->name('listings.show');

    // UC07 Place Order. POST, because it creates a row.
    Route::post('/listings/{listing}/order', [OrderController::class, 'store'])->name('orders.store');

    /*
     | UC09 Track Order.
     |
     | {order} is an id, not a route-model-bound Order. The controller loads it
     | through the signed-in buyer's own relation, so one student cannot read
     | another's order by changing the number in the address bar.
     */
    /*
     | UC04 Manage Profile. One page, four forms, four actions — a failed
     | password change must not discard an edited name.
     */
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile/details', [ProfileController::class, 'updateDetails'])->name('profile.details');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profile/qr', [ProfileController::class, 'updateQr'])->name('profile.qr');
    Route::post('/profile/availability', [ProfileController::class, 'updateAvailability'])->name('profile.availability');

    /*
     | UC11 Manage Listing — the seller's own listings.
     |
     | All POST rather than PUT/DELETE: an HTML form can only send GET or POST,
     | and Laravel's method spoofing would add a hidden field for no gain here.
     | The whole project is consistent about this.
     */
    Route::get('/selling', [SellerListingController::class, 'index'])->name('selling.index');
    Route::get('/selling/create', [SellerListingController::class, 'create'])->name('selling.create');
    Route::post('/selling', [SellerListingController::class, 'store'])->name('selling.store');
    Route::get('/selling/{listing}/edit', [SellerListingController::class, 'edit'])->name('selling.edit');
    Route::post('/selling/{listing}', [SellerListingController::class, 'update'])->name('selling.update');
    Route::post('/selling/{listing}/toggle', [SellerListingController::class, 'toggle'])->name('selling.toggle');
    Route::post('/selling/{listing}/delete', [SellerListingController::class, 'destroy'])->name('selling.destroy');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{order}/received', [OrderController::class, 'confirmReceipt'])->name('orders.received');
});

/*
 | Logging out needs `auth` but not `active`: a suspended user must still be
 | able to end their own session.
 */
Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')->name('logout');

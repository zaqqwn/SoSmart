<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerifyOtpController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\UrgentRequestMonitorController as AdminUrgentRequestController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ListingModerationController as AdminListingController;
use App\Http\Controllers\Admin\ReviewModerationController as AdminReviewController;
use App\Http\Controllers\Admin\TransactionController as AdminTransactionController;
use App\Http\Controllers\AvailableUrgentRequestController;
use App\Http\Controllers\UrgentRequestController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\ReviewController;
// Aliased: there are two ListingController classes, one for browsing and one
// for the seller's own listings.
use App\Http\Controllers\Seller\ListingController as SellerListingController;
use App\Http\Controllers\Seller\OrderController as SellerOrderController;
use App\Http\Controllers\Seller\PaymentController as SellerPaymentController;
use Illuminate\Support\Facades\Route;

// Invalid identifiers are a 404 instead of reaching an integer controller argument.
Route::pattern('order', '[0-9]+');
Route::pattern('listing', '[0-9]+');
Route::pattern('urgentRequest', '[0-9]+');
Route::pattern('response', '[0-9]+');
Route::pattern('user', '[0-9]+');
Route::pattern('review', '[0-9]+');

Route::view('/', 'welcome')->name('home');

/*
 | Guest-only routes. The `guest` middleware bounces anyone already logged in,
 | so a signed-in user cannot land on the registration form.
 */
Route::middleware('guest')->group(function () {
    // UC01 Register Account.
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    /*
     | UC01's email OTP step. Verification is also guest-only: the account is not usable until the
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
 | Every screen from here on - orders, payments, reviews, urgent requests - belongs
 | inside this group.
 */
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/notifications/push/status', [PushSubscriptionController::class, 'status'])
        ->middleware('throttle:30,1')->name('push.status');
    Route::post('/notifications/push/subscribe', [PushSubscriptionController::class, 'store'])
        ->middleware('throttle:10,1')->name('push.subscribe');
    Route::post('/notifications/push/unsubscribe', [PushSubscriptionController::class, 'destroy'])
        ->middleware('throttle:10,1')->name('push.unsubscribe');
    // Phone (push) notification setup lives on the Profile page; there is no
    // in-app notification inbox.

    // UC05 View Product and Service (list + details).
    Route::get('/browse', [ListingController::class, 'index'])->name('browse');
    Route::get('/listings/{listing}', [ListingController::class, 'show'])->name('listings.show');

    // UC12 Create Urgent Request and UC13 View Urgent Request (the buyer's own requests).
    Route::get('/urgent-requests', [UrgentRequestController::class, 'index'])->name('urgent-requests.index');
    Route::get('/urgent-requests/create', [UrgentRequestController::class, 'create'])->name('urgent-requests.create');
    Route::post('/urgent-requests', [UrgentRequestController::class, 'store'])->name('urgent-requests.store');

    // UC19 View Available Request and UC20 Accept Request (first seller wins).
    // The literal /available route must stay before the {urgentRequest} wildcard.
    Route::get('/urgent-requests/available', [AvailableUrgentRequestController::class, 'index'])->name('urgent-requests.available');
    Route::post('/urgent-requests/{urgentRequest}/accept', [AvailableUrgentRequestController::class, 'accept'])->name('urgent-requests.accept');

    Route::get('/urgent-requests/{urgentRequest}', [UrgentRequestController::class, 'show'])->name('urgent-requests.show');

    // UC06 Place Order. POST, because it creates a row.
    Route::post('/listings/{listing}/order', [OrderController::class, 'store'])->name('orders.store');

    /*
     | UC02 View Profile and UC03 Edit Profile. One page, four forms, four
     | actions — a failed password change must not discard an edited name.
     */
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile/details', [ProfileController::class, 'updateDetails'])->name('profile.details');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profile/qr', [ProfileController::class, 'updateQr'])->name('profile.qr');
    Route::post('/profile/availability', [ProfileController::class, 'updateAvailability'])->name('profile.availability');

    /*
     | UC14 Manage Product and Service — the seller's own listings.
     |
     | All POST rather than PUT/DELETE: an HTML form can only send GET or POST,
     | and Laravel's method spoofing would add a hidden field for no gain here.
     | The whole project is consistent about this.
     */
    Route::get('/selling', [SellerListingController::class, 'index'])->name('selling.index');
    Route::get('/selling/create', [SellerListingController::class, 'create'])->name('selling.create');
    Route::post('/selling', [SellerListingController::class, 'store'])->name('selling.store');
    /*
     | UC15 View Incoming Order, UC16 Accept Incoming Order (accept or
     | decline), UC17 Verify Payment and UC18 Mark as Delivered.
     |
     | Declared before the /selling/{listing} routes. Laravel matches in
     | declaration order, so a literal segment must always come before a
     | wildcard that could swallow it — otherwise adding a GET /selling/{listing}
     | later would silently start treating "orders" as a listing id.
     */
    Route::get('/selling/orders', [SellerOrderController::class, 'index'])->name('selling.orders.index');
    Route::get('/selling/orders/{order}', [SellerOrderController::class, 'show'])->name('selling.orders.show');
    Route::post('/selling/orders/{order}/accept', [SellerOrderController::class, 'accept'])->name('selling.orders.accept');
    Route::post('/selling/orders/{order}/decline', [SellerOrderController::class, 'decline'])->name('selling.orders.decline');
    Route::post('/selling/orders/{order}/delivered', [SellerOrderController::class, 'markDelivered'])->name('selling.orders.delivered');
    Route::post('/selling/orders/{order}/payment/verify', [SellerPaymentController::class, 'verify'])->name('selling.payments.verify');
    Route::post('/selling/orders/{order}/payment/reject', [SellerPaymentController::class, 'reject'])->name('selling.payments.reject');

    Route::get('/selling/{listing}/edit', [SellerListingController::class, 'edit'])->name('selling.edit');
    Route::post('/selling/{listing}', [SellerListingController::class, 'update'])->name('selling.update');
    Route::post('/selling/{listing}/toggle', [SellerListingController::class, 'toggle'])->name('selling.toggle');
    Route::post('/selling/{listing}/delete', [SellerListingController::class, 'destroy'])->name('selling.destroy');

    /*
     | UC07 View Order.
     |
     | {order} is an id, not a route-model-bound Order. The controller loads it
     | through the signed-in buyer's own relation, so one student cannot read
     | another's order by changing the number in the address bar.
     */
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    /*
     | UC09 Make Payment and UC04 View Receipt. The receipt route streams a
     | file that lives outside the web root, and is open to both parties on
     | the order plus admins — the seller needs it for UC17 Verify Payment,
     | an admin for a dispute.
     */
    Route::get('/orders/{order}/pay', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('/orders/{order}/pay', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('/orders/{order}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');

    // UC08 Cancel Order, UC10 Mark as Received, UC11 Leave Review.
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{order}/received', [OrderController::class, 'confirmReceipt'])->name('orders.received');
    Route::post('/orders/{order}/review', [ReviewController::class, 'store'])->name('reviews.store');
});

/*
 | Administration. This is separate from the student application because an
 | Admin is disjoint from Student and must never inherit buyer/seller actions.
 */
Route::prefix('admin')->name('admin.')->middleware(['auth', 'active', 'admin'])->group(function () {
    // UC21 View Dashboard. The Admin brand and post-login redirect both land here.
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    // UC22 View Users (list + details) and UC23 Update Account Status.
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
    Route::post('/users/{user}/verify', [AdminUserController::class, 'verify'])->name('users.verify');
    Route::post('/users/{user}/suspend', [AdminUserController::class, 'suspend'])->name('users.suspend');
    Route::post('/users/{user}/reinstate', [AdminUserController::class, 'reinstate'])->name('users.reinstate');

    // UC24 Moderate Product and Service.
    Route::get('/listings', [AdminListingController::class, 'index'])->name('listings.index');
    Route::get('/listings/{listing}', [AdminListingController::class, 'show'])->name('listings.show');
    Route::post('/listings/{listing}/remove', [AdminListingController::class, 'remove'])->name('listings.remove');
    Route::post('/listings/{listing}/restore', [AdminListingController::class, 'restore'])->name('listings.restore');

    // UC26 View Reviews and UC27 Moderate Review.
    Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
    Route::post('/reviews/{review}/remove', [AdminReviewController::class, 'remove'])->name('reviews.remove');
    Route::post('/reviews/{review}/restore', [AdminReviewController::class, 'restore'])->name('reviews.restore');

    // UC25 Manage Category.
    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::post('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::post('/categories/{category}/delete', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

    // UC28 View Order and Payment and UC29 View Urgent Request Details. Deliberately
    // read-only: administrators can inspect disputes but cannot rewrite a
    // buyer/seller transaction.
    Route::get('/orders', [AdminTransactionController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [AdminTransactionController::class, 'show'])->name('orders.show');
    Route::get('/urgent-requests', [AdminUrgentRequestController::class, 'index'])->name('urgent-requests.index');
    Route::get('/urgent-requests/{urgentRequest}', [AdminUrgentRequestController::class, 'show'])->name('urgent-requests.show');
});

/*
 | Logging out needs `auth` but not `active`: a suspended user must still be
 | able to end their own session.
 */
Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')->name('logout');

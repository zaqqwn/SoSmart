<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerifyOtpController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\UrgentRequestMonitorController as AdminUrgentRequestController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ItemModerationController as AdminItemController;
use App\Http\Controllers\Admin\ReviewModerationController as AdminReviewController;
use App\Http\Controllers\Admin\TransactionController as AdminTransactionController;
use App\Http\Controllers\AvailableUrgentRequestController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\UrgentRequestController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SetupSellingController;
use App\Http\Controllers\TelegramLinkController;
use App\Http\Controllers\ReviewController;
// Aliased: there are two ItemController classes, one for browsing and one
// for the seller's own items.
use App\Http\Controllers\Seller\ItemController as SellerItemController;
use App\Http\Controllers\Seller\OrderController as SellerOrderController;
use App\Http\Controllers\Seller\PaymentController as SellerPaymentController;
use Illuminate\Support\Facades\Route;

// Invalid identifiers are a 404 instead of reaching an integer controller argument.
Route::pattern('order', '[0-9]+');
Route::pattern('item', '[0-9]+');
Route::pattern('urgentRequest', '[0-9]+');
Route::pattern('response', '[0-9]+');
Route::pattern('user', '[0-9]+');
Route::pattern('review', '[0-9]+');

// The landing page shows the newest real items, so it needs a controller.
Route::get('/', HomeController::class)->name('home');

// Development only: the landing flythrough blockout (Step 1). Registered only when
// APP_ENV=local, so it never exists in production or in the test suite.
if (app()->environment('local')) {
    Route::view('/dev/flythrough', 'dev.flythrough')->name('dev.flythrough');
}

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
     | UC02 Verify Account, the email OTP step. Verification is also guest-only: the account is not usable until the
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
/*
 | Setting up (19 December 2026). Outside the `setup` gate, because the gate
 | sends an unfinished student here.
 */
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/setup/telegram', [TelegramLinkController::class, 'show'])->name('setup.telegram');
    Route::post('/setup/telegram/check', [TelegramLinkController::class, 'check'])
        ->middleware('throttle:20,1')->name('setup.telegram.check');
    Route::get('/setup/selling', [SetupSellingController::class, 'show'])->name('setup.selling');
    Route::post('/setup/selling', [SetupSellingController::class, 'store'])->name('setup.selling.store');
    Route::post('/setup/selling/buy-instead', [SetupSellingController::class, 'buyInstead'])->name('setup.selling.buy-instead');
});

Route::middleware(['auth', 'active', 'setup'])->group(function () {
    // There is no in-app notification inbox and no phone notifications: every
    // event shows on the page where the user acts on it.

    // UC09 View Product and Service (list + details).
    Route::get('/browse', [ItemController::class, 'index'])->name('browse');
    Route::get('/items/{item}', [ItemController::class, 'show'])->name('items.show');

    // UC16 Create Urgent Request and UC17 View Urgent Request (the buyer's own requests).
    Route::get('/urgent-requests', [UrgentRequestController::class, 'index'])->name('urgent-requests.index');
    Route::get('/urgent-requests/create', [UrgentRequestController::class, 'create'])->name('urgent-requests.create');
    Route::post('/urgent-requests', [UrgentRequestController::class, 'store'])->name('urgent-requests.store');

    // UC23 View Available Request and UC24 Accept Request (first seller wins).
    // The literal /available route must stay before the {urgentRequest} wildcard.
    Route::get('/urgent-requests/available', [AvailableUrgentRequestController::class, 'index'])->name('urgent-requests.available');
    Route::post('/urgent-requests/{urgentRequest}/accept', [AvailableUrgentRequestController::class, 'accept'])->name('urgent-requests.accept');

    Route::get('/urgent-requests/{urgentRequest}', [UrgentRequestController::class, 'show'])->name('urgent-requests.show');

    // UC10 Place Order. POST, because it creates a row. withTrashed(): a buyer
    // whose form was open when the seller deleted the item gets a message
    // from Order::fromItem(), not a 404. No order is ever made from it.
    Route::post('/items/{item}/order', [OrderController::class, 'store'])->name('orders.store')->withTrashed();

    /*
     | UC03 View Profile, UC04 Edit Profile, UC05 Change Password, UC06 Upload
     | DuitNow QR and UC07 Update Urgent Request Availability. One page, four forms, four
     | actions — a failed password change must not discard an edited name.
     */
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile/details', [ProfileController::class, 'updateDetails'])->name('profile.details');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profile/qr', [ProfileController::class, 'updateQr'])->name('profile.qr');
    Route::post('/profile/availability', [ProfileController::class, 'updateAvailability'])->name('profile.availability');
    Route::post('/profile/roles/buying', [ProfileController::class, 'toggleBuying'])->name('profile.roles.buying');
    Route::post('/profile/roles/selling', [ProfileController::class, 'toggleSelling'])->name('profile.roles.selling');
    Route::post('/profile/telegram/test', [TelegramLinkController::class, 'test'])
        ->middleware('throttle:5,1')->name('profile.telegram.test');

    /*
     | UC18 Manage Product and Service — the seller's own items: UC18a Add
     | (create/store), UC18b View (index), UC18c Edit (edit/update/toggle) and
     | UC18d Delete (destroy).
     |
     | All POST rather than PUT/DELETE: an HTML form can only send GET or POST,
     | and Laravel's method spoofing would add a hidden field for no gain here.
     | The whole project is consistent about this.
     */
    Route::get('/selling', [SellerItemController::class, 'index'])->name('selling.index');
    Route::get('/selling/create', [SellerItemController::class, 'create'])->name('selling.create');
    Route::post('/selling', [SellerItemController::class, 'store'])->name('selling.store');
    /*
     | UC19 View Incoming Order, UC20 Verify Incoming Order (accept or
     | decline), UC21 Verify Payment and UC22 Mark as Delivered.
     |
     | Declared before the /selling/{item} routes. Laravel matches in
     | declaration order, so a literal segment must always come before a
     | wildcard that could swallow it — otherwise adding a GET /selling/{item}
     | later would silently start treating "orders" as an item id.
     */
    Route::get('/selling/orders', [SellerOrderController::class, 'index'])->name('selling.orders.index');
    Route::get('/selling/orders/{order}', [SellerOrderController::class, 'show'])->name('selling.orders.show');
    Route::post('/selling/orders/{order}/accept', [SellerOrderController::class, 'accept'])->name('selling.orders.accept');
    Route::post('/selling/orders/{order}/decline', [SellerOrderController::class, 'decline'])->name('selling.orders.decline');
    Route::post('/selling/orders/{order}/delivered', [SellerOrderController::class, 'markDelivered'])->name('selling.orders.delivered');
    Route::post('/selling/orders/{order}/payment/verify', [SellerPaymentController::class, 'verify'])->name('selling.payments.verify');
    Route::post('/selling/orders/{order}/payment/reject', [SellerPaymentController::class, 'reject'])->name('selling.payments.reject');

    Route::get('/selling/{item}/edit', [SellerItemController::class, 'edit'])->name('selling.edit');
    Route::post('/selling/{item}', [SellerItemController::class, 'update'])->name('selling.update');
    Route::post('/selling/{item}/toggle', [SellerItemController::class, 'toggle'])->name('selling.toggle');
    Route::post('/selling/{item}/delete', [SellerItemController::class, 'destroy'])->name('selling.destroy');

    /*
     | UC11 View Order.
     |
     | {order} is an id, not a route-model-bound Order. The controller loads it
     | through the signed-in buyer's own relation, so one student cannot read
     | another's order by changing the number in the address bar.
     */
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    /*
     | UC13 Make Payment and UC08 View Receipt. The receipt route streams a
     | file that lives outside the web root, and is open to both parties on
     | the order plus admins — the seller needs it for UC21 Verify Payment,
     | an admin for a dispute.
     */
    Route::get('/orders/{order}/pay', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('/orders/{order}/pay', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('/orders/{order}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');

    // UC12 Cancel Order, UC14 Mark as Received, UC15 Leave Review.
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{order}/received', [OrderController::class, 'confirmReceipt'])->name('orders.received');
    Route::post('/orders/{order}/review', [ReviewController::class, 'store'])->name('reviews.store');
});

/*
 | Administration. This is separate from the student application because an
 | Admin is disjoint from Student and must never inherit buyer/seller actions.
 */
Route::prefix('admin')->name('admin.')->middleware(['auth', 'active', 'admin'])->group(function () {
    // UC25 View Dashboard. The Admin brand and post-login redirect both land here.
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    // UC26 View Users (list + details) and UC27 Update Account Status.
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
    Route::post('/users/{user}/verify', [AdminUserController::class, 'verify'])->name('users.verify');
    Route::post('/users/{user}/suspend', [AdminUserController::class, 'suspend'])->name('users.suspend');
    Route::post('/users/{user}/reactivate', [AdminUserController::class, 'reactivate'])->name('users.reactivate');

    // UC09 View Product and Service (index/show, the Admin side) and
    // UC28 Update Product and Service Status (remove/restore).
    Route::get('/items', [AdminItemController::class, 'index'])->name('items.index');
    Route::get('/items/{item}', [AdminItemController::class, 'show'])->name('items.show');
    Route::post('/items/{item}/remove', [AdminItemController::class, 'remove'])->name('items.remove');
    Route::post('/items/{item}/restore', [AdminItemController::class, 'restore'])->name('items.restore');

    // UC30 View Reviews and UC31 Update Review Status.
    Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
    Route::post('/reviews/{review}/remove', [AdminReviewController::class, 'remove'])->name('reviews.remove');
    Route::post('/reviews/{review}/restore', [AdminReviewController::class, 'restore'])->name('reviews.restore');

    // UC29 Manage Category: UC29a Add (store), UC29b View (index), UC29c Edit
    // (update) and UC29d Delete (destroy).
    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::post('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::post('/categories/{category}/delete', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

    // UC32 View Order and Payment and UC33 View Urgent Request Details. Deliberately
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

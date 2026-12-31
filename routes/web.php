<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\CustomerSignInController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Dashboard\BookingReportController;
use App\Http\Controllers\Dashboard\CalendarController;
use App\Http\Controllers\Dashboard\CoachPayController;
use App\Http\Controllers\Dashboard\CoachProfileController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\NotificationController;
use App\Http\Controllers\Dashboard\PasswordController;
use App\Http\Controllers\Dashboard\ScheduleController;
use App\Http\Controllers\Dashboard\SwimmerController;
use App\Http\Controllers\Dashboard\SwimmerHistoryController;
use App\Http\Controllers\Dashboard\TelegramController;
use App\Http\Controllers\Site\AccountController;
use App\Http\Controllers\Site\AccountPasswordController;
use App\Http\Controllers\Site\AccountPhoneController;
use App\Http\Controllers\Site\AccountSetupController;
use App\Http\Controllers\Site\AccountSwimmerController;
use App\Http\Controllers\Site\AccountTelegramController;
use App\Http\Controllers\Site\BookingPaymentController;
use App\Http\Controllers\Site\BookingRequestController;
use App\Http\Controllers\Site\CoachViewController;
use App\Http\Controllers\Site\EnquiryController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

/*
| Public website
*/
Route::controller(PageController::class)->middleware(['customer.setup', 'count.visit'])->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/about', 'about')->name('about');
    Route::get('/programmes', 'programmes')->name('programmes');
    Route::get('/coaches', 'coaches')->name('coaches');
    Route::get('/pricing', 'pricing')->name('pricing');
    Route::get('/news', 'news')->name('news');
    Route::get('/contact', 'contact')->name('contact');
    Route::get('/book', 'book')->name('book');
});

Route::post('/coaches/{coach:slug}/view', CoachViewController::class)->name('coaches.view');

// anyone can look around; sending something needs a user account
Route::middleware(['auth:customer', 'customer.setup'])->group(function () {
    Route::post('/enquiries', [EnquiryController::class, 'store'])->middleware('throttle:question')->name('enquiries.store');
    Route::post('/bookings', [BookingRequestController::class, 'store'])->middleware('throttle:booking')->name('bookings.store');
    Route::post('/bookings/{ref}/receipt', [BookingPaymentController::class, 'store'])->middleware('throttle:receipt')->name('bookings.receipt');
});

Route::get('/bookings/{ref}/receipt', [BookingPaymentController::class, 'show'])->middleware('auth:customer')->name('bookings.receipt.show');

// old addresses from the HTML template keep working
foreach ([
    'index.html' => '/', 'about.html' => '/about', 'lessons.html' => '/programmes', 'approach.html' => '/programmes',
    'coaches.html' => '/coaches', 'pricing.html' => '/pricing', 'news.html' => '/news', 'contact.html' => '/contact', 'book.html' => '/book',
] as $old => $new) {
    Route::permanentRedirect($old, $new);
}

/*
| Swimmers' accounts: Google or Telegram
*/
Route::middleware('customer.setup')->group(function () {
    Route::get('/account', AccountController::class)->name('account');
    Route::get('/account/swimmers', AccountSwimmerController::class)->name('account.swimmers');
    Route::put('/account/phone', [AccountPhoneController::class, 'update'])->middleware(['auth:customer', 'throttle:phone'])->name('account.phone');
    Route::controller(AccountTelegramController::class)->prefix('/account/telegram')->name('account.telegram')->middleware(['auth:customer', 'throttle:20,1'])->group(function () {
        Route::get('/', 'connect');
        Route::get('/offer', 'offer')->withoutMiddleware('throttle:20,1')->name('.offer');
        Route::delete('/', 'destroy')->name('.destroy');
    });
    Route::put('/account/password', [AccountPasswordController::class, 'update'])->middleware(['auth:customer', 'throttle:password'])->name('account.password');
});
Route::get('/account/setup', [AccountSetupController::class, 'show'])->name('account.setup');
Route::post('/account/setup', [AccountSetupController::class, 'store'])->middleware('throttle:sign-up');
Route::controller(CustomerSignInController::class)->group(function () {
    Route::get('/sign-in', 'create')->name('sign-in');
    Route::get('/sign-in/{provider}', 'redirect')->middleware('throttle:20,1')->name('customer.redirect');
    Route::get('/auth/{provider}/callback', 'callback')->middleware('throttle:20,1')->name('customer.callback');
    Route::post('/sign-out', 'destroy')->name('customer.sign-out');
});

// from Telegram's servers, so no session or form token: a secret header proves it
Route::post('/telegram/webhook', TelegramWebhookController::class)->withoutMiddleware('web')->name('telegram.webhook');

/*
| Staff sign in
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth:web')->name('logout');

/*
| Dashboard: coaches edit their own profile and schedule; admins can edit everything
*/
// auth.session: a changed password signs out the account's other devices
Route::middleware(['auth:web', 'auth.session'])->prefix('dashboard')->name('dashboard.')->group(function () {
    Route::get('/', DashboardController::class)->name('index');
    Route::get('/calendar', CalendarController::class)->name('calendar');
    Route::put('/password', [PasswordController::class, 'update'])->middleware('throttle:password')->name('password');
    Route::controller(TelegramController::class)->prefix('/telegram')->name('telegram')->group(function () {
        Route::get('/', 'connect');
        Route::delete('/', 'destroy')->name('.destroy');
    });
    Route::post('/notifications/read', [NotificationController::class, 'readAll'])->name('notifications.read');
    Route::post('/notifications/{notification}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    Route::get('/coaches/{coach}/profile', [CoachProfileController::class, 'edit'])->name('coaches.profile');
    Route::post('/coaches/{coach}/profile', [CoachProfileController::class, 'update'])->name('coaches.profile.update');

    Route::get('/coaches/{coach}/schedule', [ScheduleController::class, 'edit'])->name('coaches.schedule');
    Route::put('/coaches/{coach}/schedule', [ScheduleController::class, 'update'])->name('coaches.schedule.update');
    Route::post('/coaches/{coach}/time-off', [ScheduleController::class, 'storeTimeOff'])->name('coaches.time-off.store');
    Route::delete('/coaches/{coach}/time-off/{timeOff}', [ScheduleController::class, 'destroyTimeOff'])->name('coaches.time-off.destroy');

    Route::get('/pay/{coach}', [CoachPayController::class, 'show'])->name('pay.show');
    Route::get('/pay/{coach}/{payment}/receipt', [CoachPayController::class, 'receipt'])->name('pay.receipt');

    // coaches add, confirm, cancel and finish their own lessons (BookingPolicy)
    Route::post('/bookings', [Admin\BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/places', [Admin\BookingController::class, 'previousPlaces'])->name('bookings.places');
    Route::get('/swimmers/find', [SwimmerController::class, 'find'])->name('swimmers.find');
    Route::put('/bookings/{booking}', [Admin\BookingController::class, 'update'])->name('bookings.update');
    Route::put('/bookings/{booking}/schedule', [Admin\BookingController::class, 'reschedule'])->name('bookings.reschedule');
    Route::delete('/bookings/{booking}/weekly', [Admin\BookingController::class, 'stopWeekly'])->name('bookings.weekly.stop');
    Route::put('/bookings/{booking}/location', [Admin\BookingController::class, 'updateLocation'])->name('bookings.location');
    Route::get('/bookings/{booking}/history', SwimmerHistoryController::class)->name('bookings.history');
    Route::post('/bookings/{booking}/report', [BookingReportController::class, 'update'])->name('bookings.report');
    Route::get('/bookings/{booking}/report/{name}', [BookingReportController::class, 'photo'])->name('bookings.report.photo');

    Route::middleware('can:admin')->group(function () {
        Route::get('/finance', Admin\FinanceController::class)->name('finance');
        Route::get('/pay', [CoachPayController::class, 'index'])->name('pay.index');
        Route::post('/pay/{coach}', [CoachPayController::class, 'store'])->name('pay.store');
        Route::put('/pay/{coach}/rate', [CoachPayController::class, 'updateRate'])->name('pay.rate');
        Route::put('/pay/{coach}/{payment}/cancel', [CoachPayController::class, 'cancel'])->name('pay.cancel');
        Route::redirect('/coaches', '/dashboard/users');
        Route::resource('coaches', Admin\CoachController::class)->only(['destroy']);
        Route::resource('users', Admin\UserController::class)->only(['index', 'store', 'update']);
        Route::put('/users/{user}/status', [Admin\UserController::class, 'updateStatus'])->name('users.status');
        // user accounts and their swimmers; a coach moves a swimmer's step in the lesson report
        Route::resource('customers', Admin\CustomerController::class)->only(['index', 'store', 'show', 'update']);
        Route::resource('swimmers', SwimmerController::class)->only(['store', 'update', 'destroy']);
        Route::put('/swimmers/{swimmer}/account', [SwimmerController::class, 'join'])->name('swimmers.join');
        Route::put('/swimmers/{swimmer}/step', [SwimmerController::class, 'step'])->name('swimmers.step');
        Route::get('/swimmers', fn () => redirect()->route('dashboard.customers.index')); // old address
        Route::put('/bookings/{booking}/price', [Admin\BookingController::class, 'updatePrice'])->name('bookings.price');
        Route::put('/bookings/{booking}/swimmer', [Admin\BookingController::class, 'updateSwimmer'])->name('bookings.swimmer');
        Route::put('/customers/{customer}/status', [Admin\CustomerController::class, 'updateStatus'])->name('customers.status');
        Route::get('/bookings/transport', [Admin\TransportFeeController::class, 'index'])->name('transport.index');
        Route::put('/bookings/{booking}/transport', [Admin\TransportFeeController::class, 'update'])->name('transport.update');
        Route::resource('bookings', Admin\BookingController::class)->only(['index', 'destroy']);
        Route::controller(Admin\PaymentController::class)->name('payments.')->group(function () {
            Route::put('/bookings/{booking}/payment/approve', 'approve')->name('approve');
            Route::put('/bookings/{booking}/payment/reject', 'reject')->name('reject');
            Route::get('/payments/{payment}/receipt', 'receipt')->name('receipt');
        });
        Route::resource('enquiries', Admin\EnquiryController::class)->only(['index', 'update', 'destroy']);
        Route::put('/enquiries/{enquiry}/answer', [Admin\EnquiryController::class, 'answer'])->name('enquiries.answer');
        Route::resource('announcements', Admin\AnnouncementController::class)->only(['index', 'store']);
        Route::resource('news', Admin\NewsPostController::class)->except(['show'])->parameters(['news' => 'newsPost']);
        Route::get('/prices', [Admin\LessonTypeController::class, 'index'])->name('prices.index');
        Route::put('/prices', [Admin\LessonTypeController::class, 'update'])->name('prices.update');
        Route::post('/prices/payment', [Admin\PaymentSettingController::class, 'update'])->name('prices.payment');
        Route::get('/website', [Admin\SitePageController::class, 'index'])->name('website.index');
        Route::get('/website/{page}', [Admin\SitePageController::class, 'edit'])->name('website.edit');
        Route::put('/website/{page}', [Admin\SitePageController::class, 'update'])->name('website.update');
    });
});

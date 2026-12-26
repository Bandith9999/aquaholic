<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\CustomerSignInController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Dashboard\BookingReportController;
use App\Http\Controllers\Dashboard\CalendarController;
use App\Http\Controllers\Dashboard\CoachProfileController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\NotificationController;
use App\Http\Controllers\Dashboard\ScheduleController;
use App\Http\Controllers\Dashboard\SwimmerController;
use App\Http\Controllers\Site\AccountController;
use App\Http\Controllers\Site\AccountSwimmerController;
use App\Http\Controllers\Site\BookingRequestController;
use App\Http\Controllers\Site\EnquiryController;
use App\Http\Controllers\Site\PageController;
use Illuminate\Support\Facades\Route;

/*
| Public website
*/
Route::controller(PageController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/about', 'about')->name('about');
    Route::get('/programmes', 'programmes')->name('programmes');
    Route::get('/coaches', 'coaches')->name('coaches');
    Route::get('/pricing', 'pricing')->name('pricing');
    Route::get('/news', 'news')->name('news');
    Route::get('/contact', 'contact')->name('contact');
    Route::get('/book', 'book')->name('book');
});

// anyone can look around; sending something needs a user account
Route::middleware(['auth:customer', 'throttle:10,1'])->group(function () {
    Route::post('/enquiries', [EnquiryController::class, 'store'])->name('enquiries.store');
    Route::post('/bookings', [BookingRequestController::class, 'store'])->name('bookings.store');
});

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
Route::get('/account', AccountController::class)->name('account');
Route::get('/account/swimmers', AccountSwimmerController::class)->name('account.swimmers');
Route::controller(CustomerSignInController::class)->group(function () {
    Route::get('/sign-in', 'create')->name('sign-in');
    Route::get('/sign-in/{provider}', 'redirect')->middleware('throttle:20,1')->name('customer.redirect');
    Route::get('/auth/{provider}/callback', 'callback')->middleware('throttle:20,1')->name('customer.callback');
    Route::post('/sign-out', 'destroy')->name('customer.sign-out');
});

/*
| Staff sign in
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth:web')->name('logout');

/*
| Dashboard: coaches edit their own profile and schedule; admins can edit everything
*/
Route::middleware('auth:web')->prefix('dashboard')->name('dashboard.')->group(function () {
    Route::get('/', DashboardController::class)->name('index');
    Route::get('/calendar', CalendarController::class)->name('calendar');
    Route::post('/notifications/read', [NotificationController::class, 'readAll'])->name('notifications.read');
    Route::post('/notifications/{notification}', [NotificationController::class, 'open'])->name('notifications.open');

    Route::get('/coaches/{coach}/profile', [CoachProfileController::class, 'edit'])->name('coaches.profile');
    Route::post('/coaches/{coach}/profile', [CoachProfileController::class, 'update'])->name('coaches.profile.update');

    Route::get('/coaches/{coach}/schedule', [ScheduleController::class, 'edit'])->name('coaches.schedule');
    Route::put('/coaches/{coach}/schedule', [ScheduleController::class, 'update'])->name('coaches.schedule.update');
    Route::post('/coaches/{coach}/time-off', [ScheduleController::class, 'storeTimeOff'])->name('coaches.time-off.store');
    Route::delete('/coaches/{coach}/time-off/{timeOff}', [ScheduleController::class, 'destroyTimeOff'])->name('coaches.time-off.destroy');

    // coaches add, confirm, cancel and finish their own lessons (BookingPolicy)
    Route::post('/bookings', [Admin\BookingController::class, 'store'])->name('bookings.store');
    Route::put('/bookings/{booking}', [Admin\BookingController::class, 'update'])->name('bookings.update');
    Route::put('/bookings/{booking}/schedule', [Admin\BookingController::class, 'reschedule'])->name('bookings.reschedule');
    Route::put('/bookings/{booking}/location', [Admin\BookingController::class, 'updateLocation'])->name('bookings.location');
    Route::put('/bookings/{booking}/swimmer', [Admin\BookingController::class, 'updateSwimmer'])->name('bookings.swimmer');
    Route::post('/bookings/{booking}/report', [BookingReportController::class, 'update'])->name('bookings.report');
    Route::get('/bookings/{booking}/report/{name}', [BookingReportController::class, 'photo'])->name('bookings.report.photo');

    // user accounts and their swimmers: a coach manages those they have lessons with (SwimmerPolicy)
    Route::get('/customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/{customer}', [Admin\CustomerController::class, 'show'])->name('customers.show');
    Route::resource('swimmers', SwimmerController::class)->only(['store', 'update', 'destroy']);
    Route::put('/swimmers/{swimmer}/step', [SwimmerController::class, 'step'])->name('swimmers.step');
    Route::get('/swimmers', fn () => redirect()->route('dashboard.customers.index')); // old address

    Route::middleware('can:admin')->group(function () {
        Route::resource('coaches', Admin\CoachController::class)->only(['index', 'store', 'destroy']);
        Route::resource('users', Admin\UserController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::put('/customers/{customer}/status', [Admin\CustomerController::class, 'updateStatus'])->name('customers.status');
        Route::resource('bookings', Admin\BookingController::class)->only(['index', 'destroy']);
        Route::resource('enquiries', Admin\EnquiryController::class)->only(['index', 'update', 'destroy']);
        Route::resource('news', Admin\NewsPostController::class)->except(['show'])->parameters(['news' => 'newsPost']);
        Route::get('/prices', [Admin\LessonTypeController::class, 'index'])->name('prices.index');
        Route::put('/prices', [Admin\LessonTypeController::class, 'update'])->name('prices.update');
        Route::get('/website', [Admin\SitePageController::class, 'index'])->name('website.index');
        Route::get('/website/{page}', [Admin\SitePageController::class, 'edit'])->name('website.edit');
        Route::put('/website/{page}', [Admin\SitePageController::class, 'update'])->name('website.update');
    });
});

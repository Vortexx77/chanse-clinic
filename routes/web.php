<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\VisitRequestController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::view('/about', 'pages.about')->name('about');
Route::get('/services', [PageController::class, 'services'])->name('services');
Route::get('/doctors', [PageController::class, 'doctors'])->name('doctors');
Route::view('/privacy', 'pages.privacy')->name('privacy');

// These pages can show what a patient typed, which must not stay behind on a shared phone.
Route::middleware('cache.headers:no_store;private')->group(function () {
    Route::view('/contact', 'pages.contact')->name('contact');
    Route::view('/book', 'pages.book')->name('visits.create');
    Route::get('/book/received', [VisitRequestController::class, 'received'])->name('visits.received');
});
Route::middleware('throttle:patients')->group(function () {
    Route::post('/book', [VisitRequestController::class, 'store'])->name('visits.store');
    Route::post('/contact', [VisitRequestController::class, 'storeMessage'])->name('messages.store');
});
Route::post('/newsletter', NewsletterController::class)->middleware('throttle:newsletter')->name('newsletter.store');

Route::get('/robots.txt', [PageController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [PageController::class, 'sitemap'])->name('sitemap');

// Addresses used by the previous static site.
Route::permanentRedirect('/index.html', '/');
Route::permanentRedirect('/services.html', '/services');
Route::permanentRedirect('/doctors.html', '/doctors');
Route::permanentRedirect('/about.html', '/about');
Route::permanentRedirect('/contact.html', '/contact');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::view('/login', 'admin.login')->name('login');
        Route::post('/login', [Admin\SessionController::class, 'store'])->middleware('throttle:sign-in')->name('login.store');
    });

    // Patient details must not stay behind in the browser of a shared computer.
    Route::middleware(['auth', 'auth.session', 'active', 'cache.headers:no_store;private'])->group(function () {
        Route::post('/logout', [Admin\SessionController::class, 'destroy'])->name('logout');
        Route::get('/', Admin\TodayController::class)->name('today');

        Route::controller(Admin\RequestController::class)->prefix('requests')->name('requests.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{visit}', 'show')->name('show');
            Route::patch('/{visit}/status', 'updateStatus')->name('status');
            Route::patch('/{visit}/schedule', 'updateSchedule')->name('schedule');
            Route::delete('/{visit}', 'destroy')->name('destroy')->can('delete', 'visit');
        });

        Route::resource('team', Admin\TeamController::class)->except('show')->parameters(['team' => 'member']);
        Route::patch('/team/{member}/visibility', [Admin\TeamController::class, 'updateVisibility'])->name('team.visibility');
        Route::patch('/team/{member}/position', [Admin\TeamController::class, 'updatePosition'])->name('team.position');

        Route::resource('services', Admin\ServiceController::class)->except('show')->parameters(['services' => 'department']);
        Route::patch('/services/{department}/visibility', [Admin\ServiceController::class, 'updateVisibility'])->name('services.visibility');
        Route::patch('/services/{department}/position', [Admin\ServiceController::class, 'updatePosition'])->name('services.position');

        Route::middleware('can:viewAny,'.User::class)->group(function () {
            Route::resource('accounts', Admin\AccountController::class)->except('show')->parameters(['accounts' => 'account']);
            Route::patch('/accounts/{account}/access', [Admin\AccountController::class, 'updateAccess'])->name('accounts.access');
            Route::get('/newsletter.csv', Admin\NewsletterExportController::class)->name('newsletter');
        });
    });
});

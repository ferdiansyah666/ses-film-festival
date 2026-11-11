<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CheckinController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::view('/about', 'about')->name('about');
Route::view('/faqs', 'faqs')->name('faqs');
Route::view('/catalogue', 'catalogue.index')->name('catalogue');
Route::get('/catalogue/{slug}', function (string $slug) {
    $f = collect(config('festival.films'))->firstWhere('slug', $slug);
    abort_unless($f, 404);

    return view('catalogue.show', compact('f'));
})->name('catalogue.show');

// Tiket: passkey -> pilih tiket & kursi -> order -> upload bukti
Route::controller(TicketController::class)->group(function () {
    Route::get('/tickets', 'gate')->name('tickets');
    Route::post('/tickets', 'unlock')->name('tickets.unlock');
    Route::get('/tickets/book', 'create')->name('tickets.book');
    Route::post('/tickets/book', 'store')->middleware('throttle:20,1')->name('tickets.store');
    Route::get('/orders', 'find')->name('orders.find');
    Route::post('/orders', 'lookup')->name('orders.lookup');
    Route::get('/orders/{token}', 'show')->where('token', '[A-Za-z0-9]{40}')->name('orders.show');
    Route::post('/orders/{token}/proof', 'upload')->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:10,1')->name('orders.proof');
});

// Admin panitia (satu akun, dibuat lewat: php artisan admin:create email@domain)
Route::prefix('admin')->name('admin.')->controller(AdminController::class)->group(function () {
    Route::get('/login', 'loginForm')->name('login');
    Route::post('/login', 'login')->name('login.post');

    Route::middleware('auth')->group(function () {
        Route::post('/logout', 'logout')->name('logout');
        Route::get('/', 'dashboard')->name('dashboard');
        Route::get('/orders', 'orders')->name('orders');
        Route::get('/orders/export', 'export')->name('orders.export');
        Route::get('/orders/{id}', 'show')->whereNumber('id')->name('orders.show');
        Route::get('/orders/{id}/proof', 'proof')->whereNumber('id')->name('orders.proof');
        Route::post('/orders/{id}/approve', 'approve')->whereNumber('id')->name('orders.approve');
        Route::post('/orders/{id}/reject', 'reject')->whereNumber('id')->name('orders.reject');
        Route::post('/orders/{id}/cancel', 'cancel')->whereNumber('id')->name('orders.cancel');
        Route::get('/seats', 'seats')->name('seats');
        Route::post('/seats', 'saveSeats')->name('seats.save');
        Route::get('/settings', 'settings')->name('settings');
        Route::post('/settings', 'saveSettings')->name('settings.save');
    });
});

// Scanner check-in hari H: PIN bersama, tanpa akun
Route::prefix('checkin')->name('checkin')->controller(CheckinController::class)->group(function () {
    Route::get('/', 'index');
    Route::post('/', 'unlock')->name('.unlock');
    Route::post('/logout', 'logout')->name('.logout');
    Route::post('/scan', 'scan')->middleware('throttle:120,1')->name('.scan');
});

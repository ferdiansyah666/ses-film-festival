<?php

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

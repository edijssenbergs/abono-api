<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Publiska privātuma politika (vajadzīga App Store)
Route::get('/privacy', function () {
    return view('privacy');
});
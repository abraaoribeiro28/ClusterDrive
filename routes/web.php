<?php

use App\Http\Controllers\GoogleDriveAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/auth/google/redirect', [GoogleDriveAuthController::class, 'redirect'])->name('google.redirect');
Route::get('/auth/google/callback', [GoogleDriveAuthController::class, 'callback']);

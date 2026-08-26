<?php

use App\Http\Controllers\FileDownloadController;
use App\Http\Controllers\GoogleDriveAuthController;
use App\Livewire\Files;
use App\Livewire\Overview;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => to_route('dashboard.overview'));
Route::get('/dashboard', fn () => to_route('dashboard.overview'));

Route::prefix('dashboard')->group(function () {
    Route::get('/overview', Overview::class)->name('dashboard.overview');
    Route::get('/files', Files::class)->name('dashboard.files');
    Route::get('/files/{drive}/{fileId}/download', FileDownloadController::class)->name('files.download');
});

Route::prefix('/auth/google')->group(function () {
    Route::get('redirect', [GoogleDriveAuthController::class, 'redirect'])->name('google.redirect');
    Route::get('callback', [GoogleDriveAuthController::class, 'callback'])->name('google.callback');
});

<?php

use App\Http\Controllers\Admin\RepositoryController as AdminRepositoryController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BrowseController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\RawController;
use App\Http\Controllers\RepositoryController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\WebhookController;
use App\Models\Repository;
use Illuminate\Support\Facades\Route;

// Reading
Route::get('/', [RepositoryController::class, 'index'])->name('home');
Route::get('/search', SearchController::class)->name('search');
Route::get('/r/{repository}/{path?}', [BrowseController::class, 'show'])->where('path', '.*')->name('browse');
Route::get('/raw/{repository}/{path}', RawController::class)->where('path', '.*')->name('raw');

// Login (no registration – users are created with "php artisan docs:user")
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// Administration
Route::middleware(['auth', 'can:manage,'.Repository::class])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('repositories', AdminRepositoryController::class);
    Route::post('repositories/{repository}/sync', [AdminRepositoryController::class, 'sync'])->name('repositories.sync');
});

// Machine endpoints (CSRF-exempt, see bootstrap/app.php)
Route::post('/webhooks/{repository}', WebhookController::class)->middleware('throttle:30,1')->name('webhook');
Route::get('/cron/{token}', CronController::class)->middleware('throttle:10,1')->name('cron');

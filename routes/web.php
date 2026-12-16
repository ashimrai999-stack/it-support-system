<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('home') : view('welcome');
});

Auth::routes();

Route::middleware('auth')->group(function () {

    Route::get('/home', [HomeController::class, 'index'])->name('home');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
    });

    Route::middleware('role:technician')->prefix('technician')->name('technician.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'technician'])->name('dashboard');
    });

    Route::middleware('role:requester')->prefix('requester')->name('requester.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'requester'])->name('dashboard');
    });
});
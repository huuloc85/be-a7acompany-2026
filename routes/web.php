<?php

use App\Http\Controllers\ApiDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ApiDashboardController::class, 'index'])->name('login');
Route::post('/monitor/login', [ApiDashboardController::class, 'login'])->middleware('throttle:5,1');
Route::post('/monitor/logout', [ApiDashboardController::class, 'logout']);
Route::redirect('/admin/home', '/')->name('admin.home');

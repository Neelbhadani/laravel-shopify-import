<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UploadController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/upload');

Route::get('/upload', [UploadController::class, 'create'])->name('upload.create');
Route::post('/upload', [UploadController::class, 'store'])->name('upload.store');

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/uploads/{upload}', [DashboardController::class, 'show'])->name('uploads.show');
Route::get('/uploads/{upload}/logs', [DashboardController::class, 'logs'])->name('uploads.logs');

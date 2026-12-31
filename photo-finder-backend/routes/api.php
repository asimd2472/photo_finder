<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\GoogleDriveController;
use App\Http\Controllers\Api\PhotoController;
use App\Http\Controllers\Api\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/search', SearchController::class)->middleware('throttle:10,1');
Route::post('/google-drive/callback', [GoogleDriveController::class, 'callback']);
Route::get('/photos/{photo:uuid}/preview', [PhotoController::class, 'preview'])
    ->middleware('signed')
    ->name('photos.preview');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/google-drive/redirect', [GoogleDriveController::class, 'redirect']);
    Route::post('/google-drive/folder', [GoogleDriveController::class, 'selectFolder']);
    Route::get('/google-drive/status', [GoogleDriveController::class, 'status']);
});

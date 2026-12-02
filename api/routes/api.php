<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\Owner;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\VenueController;
use Illuminate\Support\Facades\Route;

// ---- Public ----
Route::prefix('auth')->middleware('throttle:10,1')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

Route::get('venues', [VenueController::class, 'index']);
Route::get('venues/{venue}', [VenueController::class, 'show']);
Route::get('courts/{court}/availability', AvailabilityController::class);

Route::get('payments/vnpay/ipn', [PaymentController::class, 'vnpayIpn']);
Route::get('payments/vnpay/return', [PaymentController::class, 'vnpayReturn']);

// ---- Đã đăng nhập ----
Route::middleware('auth:sanctum')->group(function () {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::patch('auth/me', [AuthController::class, 'updateProfile']);
    Route::put('auth/password', [AuthController::class, 'changePassword']);

    Route::get('bookings', [BookingController::class, 'index']);
    Route::post('bookings', [BookingController::class, 'store'])->middleware('throttle:20,1');
    Route::get('bookings/{booking}', [BookingController::class, 'show']);
    Route::post('bookings/{booking}/cancel', [BookingController::class, 'cancel']);
    Route::post('bookings/{booking}/pay', [BookingController::class, 'pay']);
    Route::post('bookings/{booking}/demo-pay', [BookingController::class, 'demoPay']);

    // ---- Chủ sân ----
    Route::prefix('owner')->middleware('role:owner,admin')->group(function () {
        Route::apiResource('venues', Owner\VenueController::class)->except('show');
        Route::post('venues/{venue}/courts', [Owner\CourtController::class, 'store']);
        Route::patch('courts/{court}', [Owner\CourtController::class, 'update']);
        Route::delete('courts/{court}', [Owner\CourtController::class, 'destroy']);
        Route::post('courts/{court}/price-rules', [Owner\CourtController::class, 'storePriceRule']);
        Route::delete('price-rules/{priceRule}', [Owner\CourtController::class, 'destroyPriceRule']);
        Route::get('bookings', [Owner\DashboardController::class, 'bookings']);
        Route::post('bookings', [Owner\BookingController::class, 'store']);
        Route::post('bookings/{booking}/cancel', [Owner\BookingController::class, 'cancel']);
        Route::post('bookings/{booking}/no-show', [Owner\BookingController::class, 'noShow']);
        Route::get('stats', [Owner\DashboardController::class, 'stats']);
    });
});

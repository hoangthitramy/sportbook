<?php

use Illuminate\Support\Facades\Route;

// Giao diện web (single page) — gọi REST API tại /api.
Route::view('/', 'app');

// VNPay chuyển người dùng về đây sau khi thanh toán.
Route::view('/payment/vnpay-return', 'app');

Route::fallback(fn () => response()->view('app', [], 404));

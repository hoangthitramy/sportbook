<?php

return [
    // Thời gian giữ chỗ chờ thanh toán cọc (phút).
    'hold_minutes' => (int) env('BOOKING_HOLD_MINUTES', 10),

    // Tỷ lệ đặt cọc trên tổng tiền.
    'deposit_ratio' => (float) env('BOOKING_DEPOSIT_RATIO', 0.3),

    // Hủy trước giờ đá ít nhất N giờ thì được hoàn cọc.
    'free_cancel_hours' => (int) env('BOOKING_FREE_CANCEL_HOURS', 24),

    // Bước thời gian của lịch (phút) và giới hạn thời lượng một lần đặt.
    'slot_minutes' => 30,
    'min_minutes' => 60,
    'max_minutes' => 240,

    // Cho phép "thanh toán thử" không qua VNPay — chỉ dùng cho bản demo.
    'demo_payments' => (bool) env('BOOKING_DEMO_PAYMENTS', false),

    // Được đặt trước tối đa bao nhiêu ngày.
    'max_days_ahead' => 30,
];

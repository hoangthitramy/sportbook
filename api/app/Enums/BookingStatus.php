<?php

namespace App\Enums;

enum BookingStatus: string
{
    /** Đang giữ chỗ, chờ thanh toán cọc (hết hạn sau N phút). */
    case Pending = 'pending';
    /** Đã thanh toán cọc. */
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
    /** Quá hạn giữ chỗ mà chưa thanh toán. */
    case Expired = 'expired';
    case Completed = 'completed';
    /** Đã đặt cọc nhưng khách không đến (chủ sân đánh dấu). */
    case NoShow = 'no_show';

    /** Các trạng thái đang chiếm slot trên lịch sân. */
    public static function blocking(): array
    {
        return [self::Pending, self::Confirmed];
    }
}

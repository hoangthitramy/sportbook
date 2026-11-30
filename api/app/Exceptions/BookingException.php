<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/**
 * Lỗi nghiệp vụ đặt sân — tự render ra JSON với HTTP status phù hợp.
 */
class BookingException extends Exception
{
    public function __construct(string $message, private int $status = 422, private string $errorCode = 'booking_error')
    {
        parent::__construct($message);
    }

    public static function slotUnavailable(): self
    {
        return new self('Khung giờ này đã có người đặt, vui lòng chọn giờ khác.', 409, 'slot_unavailable');
    }

    public static function invalidState(string $message): self
    {
        return new self($message, 422, 'invalid_state');
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'error' => $this->errorCode,
        ], $this->status);
    }
}

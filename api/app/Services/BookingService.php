<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BookingException;
use App\Jobs\PublishSlotUpdate;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public function __construct(private PricingService $pricing) {}

    /**
     * Tạo booking ở trạng thái "giữ chỗ".
     *
     * Chống đặt trùng khi nhiều người bấm cùng lúc: trong một transaction, khóa
     * dòng của sân (SELECT ... FOR UPDATE) để các request đặt cùng sân phải xếp
     * hàng, sau đó mới kiểm tra trùng lịch và ghi booking.
     */
    public function create(User $user, Court $court, CarbonInterface $start, CarbonInterface $end, ?string $note = null): Booking
    {
        $this->assertBookable($court, $start, $end);

        $booking = DB::transaction(function () use ($user, $court, $start, $end, $note) {
            Court::whereKey($court->id)->lockForUpdate()->first();

            $conflict = Booking::where('court_id', $court->id)
                ->blocking()
                ->overlapping($start, $end)
                ->exists();

            if ($conflict) {
                throw BookingException::slotUnavailable();
            }

            $total = $this->pricing->quote($court, $start, $end);

            return Booking::create([
                'code' => $this->generateCode(),
                'court_id' => $court->id,
                'user_id' => $user->id,
                'starts_at' => $start,
                'ends_at' => $end,
                'total_price' => $total,
                'deposit_amount' => $this->pricing->deposit($total),
                'status' => BookingStatus::Pending,
                'expires_at' => now()->addMinutes(config('booking.hold_minutes')),
                'note' => $note,
            ]);
        });

        PublishSlotUpdate::dispatchFor($booking);

        return $booking;
    }

    /**
     * Hủy booking. Đã cọc và hủy trước giờ đá >= N giờ thì được hoàn toàn bộ cọc.
     */
    public function cancel(Booking $booking): Booking
    {
        $booking = DB::transaction(function () use ($booking) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! in_array($booking->status, BookingStatus::blocking(), true)) {
                throw BookingException::invalidState('Booking này không thể hủy.');
            }
            if ($booking->starts_at->isPast()) {
                throw BookingException::invalidState('Đã quá giờ bắt đầu, không thể hủy.');
            }

            $refund = 0;
            if ($booking->status === BookingStatus::Confirmed
                && now()->diffInHours($booking->starts_at) >= config('booking.free_cancel_hours')) {
                $refund = $booking->deposit_amount;
            }

            $booking->update([
                'status' => BookingStatus::Cancelled,
                'cancelled_at' => now(),
                'refund_amount' => $refund,
            ]);

            return $booking;
        });

        PublishSlotUpdate::dispatchFor($booking);

        return $booking;
    }

    public function confirmPayment(Booking $booking): void
    {
        $booking->update([
            'status' => BookingStatus::Confirmed,
            'paid_at' => now(),
            'expires_at' => null,
        ]);

        PublishSlotUpdate::dispatchFor($booking);
    }

    /**
     * Dọn dẹp định kỳ: hết hạn giữ chỗ -> expired, đã đá xong -> completed.
     *
     * @return array{expired:int, completed:int}
     */
    public function sweep(): array
    {
        $expired = Booking::where('status', BookingStatus::Pending)
            ->where('expires_at', '<=', now())
            ->get();

        foreach ($expired as $booking) {
            $booking->update(['status' => BookingStatus::Expired]);
            PublishSlotUpdate::dispatchFor($booking);
        }

        $completed = Booking::where('status', BookingStatus::Confirmed)
            ->where('ends_at', '<=', now())
            ->update(['status' => BookingStatus::Completed]);

        return ['expired' => $expired->count(), 'completed' => $completed];
    }

    private function assertBookable(Court $court, CarbonInterface $start, CarbonInterface $end): void
    {
        $step = config('booking.slot_minutes');
        $minutes = $start->diffInMinutes($end, false);

        if (! $court->is_active || ! $court->venue->is_active) {
            throw BookingException::invalidState('Sân đang tạm ngưng hoạt động.');
        }
        if ($start->minute % $step !== 0 || $end->minute % $step !== 0 || $start->second || $end->second) {
            throw BookingException::invalidState("Giờ bắt đầu/kết thúc phải tròn {$step} phút.");
        }
        if ($minutes < config('booking.min_minutes') || $minutes > config('booking.max_minutes')) {
            throw BookingException::invalidState(sprintf(
                'Thời lượng đặt phải từ %d đến %d phút.', config('booking.min_minutes'), config('booking.max_minutes')
            ));
        }
        if ($start->lte(now())) {
            throw BookingException::invalidState('Không thể đặt khung giờ trong quá khứ.');
        }
        if ($start->gt(now()->addDays(config('booking.max_days_ahead')))) {
            throw BookingException::invalidState('Chỉ được đặt trước tối đa '.config('booking.max_days_ahead').' ngày.');
        }
        if (! $start->isSameDay($end)
            || $start->format('H:i:s') < $this->time($court->venue->open_time)
            || $end->format('H:i:s') > $this->time($court->venue->close_time)) {
            throw BookingException::invalidState('Khung giờ nằm ngoài giờ mở cửa của sân.');
        }
    }

    private function time(string $t): string
    {
        return strlen($t) === 5 ? $t.':00' : $t;
    }

    private function generateCode(): string
    {
        do {
            $code = 'SB'.now()->format('ymd').strtoupper(Str::random(6));
        } while (Booking::where('code', $code)->exists());

        return $code;
    }
}

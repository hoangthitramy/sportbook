<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BookingException;
use App\Jobs\PublishSlotUpdate;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Notifications\BookingCancelled;
use App\Notifications\BookingConfirmed;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public const CHANNEL_ONLINE = 'online';

    public const CHANNEL_WALK_IN = 'walk_in';

    public function __construct(private PricingService $pricing) {}

    /**
     * Khách đặt online: tạo booking ở trạng thái "giữ chỗ", chờ đặt cọc.
     */
    public function create(User $user, Court $court, CarbonInterface $start, CarbonInterface $end, ?string $note = null): Booking
    {
        return $this->reserve($court, $start, $end, fn (int $total) => [
            'user_id' => $user->id,
            'channel' => self::CHANNEL_ONLINE,
            'deposit_amount' => $this->pricing->deposit($total),
            'status' => BookingStatus::Pending,
            'expires_at' => now()->addMinutes(config('booking.hold_minutes')),
            'note' => $note,
        ]);
    }

    /**
     * Chủ sân đặt hộ khách gọi điện hoặc đến tại quầy: xác nhận ngay, trả tiền tại sân.
     * Đi qua cùng một khóa với đặt online nên hai bên không thể đặt trùng giờ.
     */
    public function createWalkIn(User $owner, Court $court, CarbonInterface $start, CarbonInterface $end, string $guestName, ?string $guestPhone = null, ?string $note = null): Booking
    {
        return $this->reserve($court, $start, $end, fn () => [
            'channel' => self::CHANNEL_WALK_IN,
            'guest_name' => $guestName,
            'guest_phone' => $guestPhone,
            'created_by' => $owner->id,
            'deposit_amount' => 0,
            'status' => BookingStatus::Confirmed,
            'note' => $note,
        ]);
    }

    /**
     * Khách tự hủy. Đã cọc và hủy trước giờ đá >= N giờ thì được hoàn toàn bộ cọc.
     */
    public function cancel(Booking $booking): Booking
    {
        return $this->cancelWith($booking, 'customer', null, function (Booking $b) {
            return $b->status === BookingStatus::Confirmed
                && now()->diffInHours($b->starts_at) >= config('booking.free_cancel_hours')
                ? $b->deposit_amount : 0;
        });
    }

    /**
     * Chủ sân hủy (sân hỏng, thời tiết...): khách luôn được hoàn toàn bộ tiền cọc.
     */
    public function cancelByOwner(Booking $booking, string $reason): Booking
    {
        return $this->cancelWith($booking, 'owner', $reason, fn (Booking $b) => $b->paid_at ? $b->deposit_amount : 0);
    }

    /**
     * Khách đã đặt cọc nhưng không đến: chủ sân đánh dấu sau giờ bắt đầu, cọc không hoàn.
     */
    public function markNoShow(Booking $booking): Booking
    {
        return DB::transaction(function () use ($booking) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! in_array($booking->status, [BookingStatus::Confirmed, BookingStatus::Completed], true)) {
                throw BookingException::invalidState('Chỉ đánh dấu không đến cho đơn đã xác nhận.');
            }
            if ($booking->starts_at->isFuture()) {
                throw BookingException::invalidState('Chưa tới giờ bắt đầu, chưa thể đánh dấu khách không đến.');
            }

            $booking->update(['status' => BookingStatus::NoShow]);

            return $booking;
        });
    }

    public function confirmPayment(Booking $booking): void
    {
        $booking->update([
            'status' => BookingStatus::Confirmed,
            'paid_at' => now(),
            'expires_at' => null,
        ]);

        PublishSlotUpdate::dispatchFor($booking);
        $booking->user?->notify(new BookingConfirmed($booking));
    }

    /**
     * Giữ chỗ trên một sân: khóa dòng của sân (SELECT ... FOR UPDATE) để mọi request
     * đặt cùng sân phải xếp hàng, rồi mới kiểm tra trùng lịch và ghi booking.
     *
     * @param  callable(int $total): array  $attributes
     */
    private function reserve(Court $court, CarbonInterface $start, CarbonInterface $end, callable $attributes): Booking
    {
        $this->assertBookable($court, $start, $end);

        $booking = DB::transaction(function () use ($court, $start, $end, $attributes) {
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
                'starts_at' => $start,
                'ends_at' => $end,
                'total_price' => $total,
                ...$attributes($total),
            ]);
        });

        PublishSlotUpdate::dispatchFor($booking);

        return $booking;
    }

    /**
     * @param  callable(Booking): int  $refund
     */
    private function cancelWith(Booking $booking, string $by, ?string $reason, callable $refund): Booking
    {
        $booking = DB::transaction(function () use ($booking, $by, $reason, $refund) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! in_array($booking->status, BookingStatus::blocking(), true)) {
                throw BookingException::invalidState('Booking này không thể hủy.');
            }
            if ($booking->starts_at->isPast()) {
                throw BookingException::invalidState('Đã quá giờ bắt đầu, không thể hủy.');
            }

            $booking->update([
                'status' => BookingStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by' => $by,
                'cancel_reason' => $reason,
                'refund_amount' => $refund($booking),
            ]);

            return $booking;
        });

        PublishSlotUpdate::dispatchFor($booking);
        $booking->user?->notify(new BookingCancelled($booking));

        return $booking;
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

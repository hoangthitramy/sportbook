<?php

namespace App\Jobs;

use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Báo cho service realtime (Node.js) rằng lịch của một sân trong một ngày vừa
 * thay đổi, để đẩy cập nhật tới các client đang xem qua Socket.IO.
 * Chạy qua queue nên service realtime có lỗi cũng không làm hỏng việc đặt sân.
 */
class PublishSlotUpdate implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [2, 10];

    public function __construct(
        public int $courtId,
        public string $date,
        public string $bookingStatus,
    ) {}

    public static function dispatchFor(Booking $booking): void
    {
        if (! config('services.realtime.url')) {
            return;
        }

        static::dispatch($booking->court_id, $booking->starts_at->toDateString(), $booking->status->value)
            ->afterCommit();
    }

    public function handle(): void
    {
        try {
            Http::timeout(3)
                ->withHeaders(['X-Internal-Secret' => config('services.realtime.secret')])
                ->post(rtrim(config('services.realtime.url'), '/').'/internal/slot-updated', [
                    'court_id' => $this->courtId,
                    'date' => $this->date,
                    'status' => $this->bookingStatus,
                ])
                ->throw();
        } catch (Throwable $e) {
            // Queue thật: ném lỗi để worker retry. Queue "sync" (chạy ngay trong
            // request): chỉ ghi log, không để lỗi realtime làm hỏng việc đặt sân.
            if ($this->job && $this->job->getConnectionName() !== 'sync') {
                throw $e;
            }
            report($e);
        }
    }
}

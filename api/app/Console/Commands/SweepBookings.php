<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bookings:sweep')]
#[Description('Hủy giữ chỗ quá hạn chưa thanh toán và đánh dấu booking đã hoàn thành')]
class SweepBookings extends Command
{
    public function handle(BookingService $bookings): int
    {
        $result = $bookings->sweep();
        $this->info("Expired: {$result['expired']}, completed: {$result['completed']}");

        return self::SUCCESS;
    }
}

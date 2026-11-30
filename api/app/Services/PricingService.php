<?php

namespace App\Services;

use App\Models\Court;
use App\Models\PriceRule;
use Carbon\CarbonInterface;

/**
 * Tính tiền sân theo từng bước 30 phút: mỗi bước lấy giá của price rule khớp
 * (theo ngày thường/cuối tuần + khung giờ), không khớp thì dùng giá gốc.
 */
class PricingService
{
    public function quote(Court $court, CarbonInterface $start, CarbonInterface $end): int
    {
        $step = config('booking.slot_minutes');
        $rules = $court->priceRules;
        $total = 0;

        for ($t = $start->copy(); $t->lt($end); $t = $t->addMinutes($step)) {
            $total += intdiv($this->hourlyPriceAt($court, $rules, $t) * $step, 60);
        }

        return $total;
    }

    public function hourlyPriceAt(Court $court, $rules, CarbonInterface $moment): int
    {
        $dayType = $moment->isWeekend() ? PriceRule::WEEKEND : PriceRule::WEEKDAY;
        $time = $moment->format('H:i:s');

        $rule = $rules->first(fn (PriceRule $r) => $r->day_type === $dayType
            && $time >= $this->normalize($r->start_time)
            && $time < $this->normalize($r->end_time));

        return $rule?->price_per_hour ?? $court->base_price_per_hour;
    }

    public function deposit(int $total): int
    {
        // Làm tròn lên đến nghìn đồng.
        return (int) (ceil($total * config('booking.deposit_ratio') / 1000) * 1000);
    }

    private function normalize(string $time): string
    {
        return strlen($time) === 5 ? $time.':00' : $time;
    }
}

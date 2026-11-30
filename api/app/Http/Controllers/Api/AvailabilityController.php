<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Court;
use App\Services\PricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Lịch trống của một sân trong một ngày, chia theo bước 30 phút. */
class AvailabilityController extends Controller
{
    public function __invoke(Request $request, Court $court, PricingService $pricing)
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);

        $court->load(['venue', 'priceRules']);
        $date = Carbon::parse($data['date'])->startOfDay();
        $open = $date->copy()->setTimeFromTimeString($court->venue->open_time);
        $close = $date->copy()->setTimeFromTimeString($court->venue->close_time);
        $step = config('booking.slot_minutes');

        $busy = Booking::where('court_id', $court->id)
            ->blocking()
            ->overlapping($open, $close)
            ->get(['starts_at', 'ends_at']);

        $slots = [];
        for ($t = $open->copy(); $t->lt($close); $t->addMinutes($step)) {
            $end = $t->copy()->addMinutes($step);
            $taken = $busy->contains(fn ($b) => $b->starts_at->lt($end) && $b->ends_at->gt($t));

            $slots[] = [
                'start' => $t->format('H:i'),
                'end' => $end->format('H:i'),
                'price_per_hour' => $pricing->hourlyPriceAt($court, $court->priceRules, $t),
                'available' => ! $taken && $t->isFuture(),
                'booked' => $taken,
                'past' => ! $t->isFuture(),
            ];
        }

        return response()->json([
            'court_id' => $court->id,
            'date' => $date->toDateString(),
            'slots' => $slots,
        ]);
    }
}

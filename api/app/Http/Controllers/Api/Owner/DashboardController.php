<?php

namespace App\Http\Controllers\Api\Owner;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Court;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    /** Danh sách booking tại các sân của chủ sân. */
    public function bookings(Request $request)
    {
        $data = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'string'],
            'venue_id' => ['nullable', 'integer'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $items = Booking::query()
            ->whereHas('court.venue', fn ($q) => $q->where('owner_id', $request->user()->id)
                ->when($data['venue_id'] ?? null, fn ($q, $v) => $q->whereKey($v)))
            ->when($data['date'] ?? null, fn ($q, $d) => $q->whereDate('starts_at', $d))
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->with(['court.venue', 'user'])
            ->orderBy('starts_at')
            ->paginate($data['per_page'] ?? 30);

        return BookingResource::collection($items);
    }

    /** Doanh thu, số booking theo trạng thái, tỷ lệ lấp đầy sân. */
    public function stats(Request $request)
    {
        $data = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:'.Carbon::parse($request->input('from', 'now'))->addDays(92)->toDateString()],
        ]);

        $from = Carbon::parse($data['from'])->startOfDay();
        $to = Carbon::parse($data['to'])->endOfDay();
        $days = (int) $from->diffInDays($to->copy()->startOfDay()) + 1;

        $courts = Court::whereHas('venue', fn ($q) => $q->where('owner_id', $request->user()->id))
            ->where('is_active', true)
            ->with('venue')
            ->get();

        $bookings = Booking::whereIn('court_id', $courts->pluck('id'))
            ->whereBetween('starts_at', [$from, $to])
            ->get();

        $earned = $bookings->whereIn('status', [BookingStatus::Confirmed, BookingStatus::Completed]);
        // Khách không đến vẫn mất cọc: chủ sân giữ tiền cọc.
        $deposits = $bookings->whereIn('status', [BookingStatus::Confirmed, BookingStatus::Completed, BookingStatus::NoShow]);

        $bookedMinutes = $earned->sum(fn (Booking $b) => $b->starts_at->diffInMinutes($b->ends_at));
        $capacityMinutes = $courts->sum(function (Court $c) use ($days) {
            $open = Carbon::parse($c->venue->open_time);
            $close = Carbon::parse($c->venue->close_time);

            return $open->diffInMinutes($close) * $days;
        });

        return response()->json([
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'revenue' => $earned->sum('total_price'),
            'deposits_collected' => $deposits->sum('deposit_amount'),
            'walk_in_bookings' => $earned->where('channel', 'walk_in')->count(),
            'bookings_by_status' => collect(BookingStatus::cases())
                ->mapWithKeys(fn ($s) => [$s->value => $bookings->where('status', $s)->count()]),
            'occupancy_rate' => $capacityMinutes ? round($bookedMinutes / $capacityMinutes, 4) : 0,
            'revenue_by_day' => collect(range(0, $days - 1))->map(function ($i) use ($from, $earned) {
                $day = $from->copy()->addDays($i)->toDateString();
                $items = $earned->filter(fn (Booking $b) => $b->starts_at->toDateString() === $day);

                return ['date' => $day, 'revenue' => $items->sum('total_price'), 'bookings' => $items->count()];
            }),
            'top_courts' => $earned->groupBy('court_id')
                ->map(fn ($g, $id) => [
                    'court_id' => $id,
                    'court_name' => $courts->firstWhere('id', $id)?->name,
                    'bookings' => $g->count(),
                    'revenue' => $g->sum('total_price'),
                ])
                ->sortByDesc('revenue')->values()->take(5),
        ]);
    }
}

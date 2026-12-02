<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\VenueResource;
use App\Models\Booking;
use App\Models\Venue;
use App\Services\PricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** API công khai: tìm sân. */
class VenueController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'city' => ['nullable', 'string'],
            'district' => ['nullable', 'string'],
            'sport_type' => ['nullable', 'string'],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            // Tìm sân còn trống: ngày + giờ bắt đầu + thời lượng (phút)
            'date' => ['nullable', 'required_with:start_time', 'date_format:Y-m-d'],
            'start_time' => ['nullable', 'required_with:date', 'date_format:H:i', 'regex:/:(00|30)$/'],
            'duration' => ['nullable', 'integer', 'in:60,90,120,150,180,210,240'],
        ]);

        $sport = $filters['sport_type'] ?? null;

        $query = Venue::query()
            ->where('is_active', true)
            ->when($filters['city'] ?? null, fn ($q, $v) => $q->where('city', $v))
            ->when($filters['district'] ?? null, fn ($q, $v) => $q->where('district', $v))
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->where('name', 'like', "%{$v}%"))
            ->when($sport, fn ($q, $v) => $q->whereHas('courts', fn ($c) => $c->where('sport_type', $v)->where('is_active', true)))
            ->with(['courts' => fn ($c) => $c->where('is_active', true)])
            ->withMin(['courts' => fn ($c) => $c->where('is_active', true)->when($sport, fn ($c) => $c->where('sport_type', $sport))], 'base_price_per_hour')
            ->orderBy('name');

        if (! empty($filters['date'])) {
            return VenueResource::collection($this->withFreeCourts($query->limit(100)->get(), $filters, $sport));
        }

        return VenueResource::collection($query->paginate($filters['per_page'] ?? 15));
    }

    /**
     * Giữ lại các cụm sân có ít nhất một sân con trống trọn khung giờ yêu cầu,
     * kèm danh sách sân trống và giá cho đúng khung giờ đó (tính cả giờ vàng).
     */
    private function withFreeCourts(Collection $venues, array $filters, ?string $sport): Collection
    {
        $start = Carbon::parse("{$filters['date']} {$filters['start_time']}");
        $end = $start->copy()->addMinutes((int) ($filters['duration'] ?? 60));

        if ($start->lte(now()) || ! $start->isSameDay($end)) {
            return collect();
        }

        $venues->load(['courts' => fn ($c) => $c->where('is_active', true)
            ->when($sport, fn ($c) => $c->where('sport_type', $sport))
            ->with('priceRules')]);

        $busy = Booking::whereIn('court_id', $venues->pluck('courts')->flatten()->pluck('id'))
            ->blocking()
            ->overlapping($start, $end)
            ->pluck('court_id')
            ->flip();

        $pricing = app(PricingService::class);

        return $venues->filter(function (Venue $venue) use ($start, $end, $busy, $pricing) {
            $hms = fn (string $t) => strlen($t) === 5 ? "{$t}:00" : $t;
            if ($start->format('H:i:s') < $hms($venue->open_time) || $end->format('H:i:s') > $hms($venue->close_time)) {
                return false;
            }

            $free = $venue->courts
                ->reject(fn ($court) => $busy->has($court->id))
                ->map(fn ($court) => [
                    'id' => $court->id,
                    'name' => $court->name,
                    'sport_type' => $court->sport_type,
                    'price' => $pricing->quote($court, $start, $end),
                ])->values();

            $venue->setAttribute('available_courts', $free);

            return $free->isNotEmpty();
        })->values();
    }

    public function show(Venue $venue)
    {
        abort_unless($venue->is_active, 404);

        return new VenueResource($venue->load(['courts' => fn ($q) => $q->where('is_active', true)->with('priceRules')]));
    }
}

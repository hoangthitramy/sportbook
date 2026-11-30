<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\VenueResource;
use App\Models\Venue;
use Illuminate\Http\Request;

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
        ]);

        $sport = $filters['sport_type'] ?? null;

        $venues = Venue::query()
            ->where('is_active', true)
            ->when($filters['city'] ?? null, fn ($q, $v) => $q->where('city', $v))
            ->when($filters['district'] ?? null, fn ($q, $v) => $q->where('district', $v))
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->where('name', 'like', "%{$v}%"))
            ->when($sport, fn ($q, $v) => $q->whereHas('courts', fn ($c) => $c->where('sport_type', $v)->where('is_active', true)))
            ->with(['courts' => fn ($c) => $c->where('is_active', true)])
            ->withMin(['courts' => fn ($c) => $c->where('is_active', true)->when($sport, fn ($c) => $c->where('sport_type', $sport))], 'base_price_per_hour')
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 15);

        return VenueResource::collection($venues);
    }

    public function show(Venue $venue)
    {
        abort_unless($venue->is_active, 404);

        return new VenueResource($venue->load(['courts' => fn ($q) => $q->where('is_active', true)->with('priceRules')]));
    }
}

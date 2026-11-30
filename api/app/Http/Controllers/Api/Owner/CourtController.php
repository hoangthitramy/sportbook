<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\CourtRequest;
use App\Http\Resources\CourtResource;
use App\Models\Court;
use App\Models\PriceRule;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CourtController extends Controller
{
    public function store(CourtRequest $request, Venue $venue)
    {
        Gate::authorize('manage', $venue);
        $court = $venue->courts()->create($request->validated());

        return (new CourtResource($court->refresh()))->response()->setStatusCode(201);
    }

    public function update(CourtRequest $request, Court $court)
    {
        Gate::authorize('manage', $court->venue);
        $court->update($request->validated());

        return new CourtResource($court);
    }

    public function destroy(Court $court)
    {
        Gate::authorize('manage', $court->venue);
        $court->delete();

        return response()->noContent();
    }

    /** Thêm khung giá (VD: giờ vàng 17:00–21:00 ngày thường). */
    public function storePriceRule(Request $request, Court $court)
    {
        Gate::authorize('manage', $court->venue);

        $data = $request->validate([
            'day_type' => ['required', Rule::in([PriceRule::WEEKDAY, PriceRule::WEEKEND])],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'price_per_hour' => ['required', 'integer', 'min:10000', 'max:10000000'],
        ]);

        $overlaps = $court->priceRules()
            ->where('day_type', $data['day_type'])
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->exists();

        abort_if($overlaps, 422, 'Khung giá bị chồng lên khung giá đã có.');

        $court->priceRules()->create($data);

        return (new CourtResource($court->load('priceRules')))->response()->setStatusCode(201);
    }

    public function destroyPriceRule(PriceRule $priceRule)
    {
        Gate::authorize('manage', $priceRule->court->venue);
        $priceRule->delete();

        return response()->noContent();
    }
}

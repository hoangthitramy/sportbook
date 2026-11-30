<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\VenueRequest;
use App\Http\Resources\VenueResource;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class VenueController extends Controller
{
    public function index(Request $request)
    {
        return VenueResource::collection($request->user()->venues()->with('courts.priceRules')->get());
    }

    public function store(VenueRequest $request)
    {
        $venue = $request->user()->venues()->create($request->validated());

        return (new VenueResource($venue->refresh()))->response()->setStatusCode(201);
    }

    public function update(VenueRequest $request, Venue $venue)
    {
        Gate::authorize('manage', $venue);
        $venue->update($request->validated());

        return new VenueResource($venue);
    }

    public function destroy(Venue $venue)
    {
        Gate::authorize('manage', $venue);
        $venue->delete();

        return response()->noContent();
    }
}

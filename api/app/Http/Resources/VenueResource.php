<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VenueResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'district' => $this->district,
            'city' => $this->city,
            'phone' => $this->phone,
            'description' => $this->description,
            'amenities' => $this->amenities ?? [],
            'open_time' => substr($this->open_time, 0, 5),
            'close_time' => substr($this->close_time, 0, 5),
            'is_active' => $this->is_active,
            'min_price_per_hour' => $this->whenHas('courts_min_base_price_per_hour'),
            'courts' => CourtResource::collection($this->whenLoaded('courts')),
            'available_courts' => $this->when($this->resource->getAttribute('available_courts') !== null, fn () => $this->resource->getAttribute('available_courts')),
        ];
    }
}

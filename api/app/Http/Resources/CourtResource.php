<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourtResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'venue_id' => $this->venue_id,
            'name' => $this->name,
            'sport_type' => $this->sport_type,
            'base_price_per_hour' => $this->base_price_per_hour,
            'is_active' => $this->is_active,
            'price_rules' => $this->whenLoaded('priceRules', fn () => $this->priceRules->map->only(
                ['id', 'day_type', 'start_time', 'end_time', 'price_per_hour']
            )),
        ];
    }
}

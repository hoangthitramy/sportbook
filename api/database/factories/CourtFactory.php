<?php

namespace Database\Factories;

use App\Enums\SportType;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Factories\Factory;

class CourtFactory extends Factory
{
    public function definition(): array
    {
        return [
            'venue_id' => Venue::factory(),
            'name' => 'Sân '.fake()->numberBetween(1, 9),
            'sport_type' => SportType::Football5,
            'base_price_per_hour' => 300000,
            'is_active' => true,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class VenueFactory extends Factory
{
    public function definition(): array
    {
        return [
            'owner_id' => User::factory()->state(['role' => Role::Owner]),
            'name' => 'Sân '.fake()->unique()->lastName(),
            'address' => fake()->streetAddress(),
            'district' => fake()->randomElement(['Cầu Giấy', 'Đống Đa', 'Hoàng Mai', 'Thanh Xuân']),
            'city' => 'Hà Nội',
            'phone' => '09'.fake()->numerify('########'),
            'open_time' => '06:00',
            'close_time' => '23:00',
            'is_active' => true,
        ];
    }
}

<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\SportType;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Dữ liệu demo. Mật khẩu mọi tài khoản: password */
    public function run(): void
    {
        $owner = User::factory()->create(['name' => 'Chủ sân Demo', 'email' => 'owner@sportbook.test', 'role' => Role::Owner]);
        User::factory()->create(['name' => 'Khách Demo', 'email' => 'customer@sportbook.test', 'role' => Role::Customer]);
        User::factory()->create(['name' => 'Admin', 'email' => 'admin@sportbook.test', 'role' => Role::Admin]);

        $venues = [
            ['Sân bóng Hoàng Mai Arena', 'Hoàng Mai', SportType::Football5, 300000, 450000],
            ['Cầu lông Cầu Giấy Club', 'Cầu Giấy', SportType::Badminton, 80000, 120000],
            ['Pickleball Thanh Xuân', 'Thanh Xuân', SportType::Pickleball, 150000, 220000],
        ];

        foreach ($venues as [$name, $district, $sport, $base, $peak]) {
            $venue = Venue::factory()->for($owner, 'owner')->create(['name' => $name, 'district' => $district]);

            foreach (range(1, 3) as $i) {
                $court = Court::factory()->for($venue)->create([
                    'name' => "Sân $i",
                    'sport_type' => $sport,
                    'base_price_per_hour' => $base,
                ]);
                // Giờ vàng buổi tối ngày thường + cả ngày cuối tuần.
                $court->priceRules()->createMany([
                    ['day_type' => 'weekday', 'start_time' => '17:00', 'end_time' => '22:00', 'price_per_hour' => $peak],
                    ['day_type' => 'weekend', 'start_time' => '06:00', 'end_time' => '23:00', 'price_per_hour' => $peak],
                ]);
            }
        }
    }
}

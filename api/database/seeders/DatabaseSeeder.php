<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Enums\SportType;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use App\Services\PricingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /** Dữ liệu demo. Mật khẩu mọi tài khoản: password */
    public function run(): void
    {
        $owner = User::factory()->create(['name' => 'Chủ sân Demo', 'email' => 'owner@sportbook.test', 'role' => Role::Owner]);
        $customer = User::factory()->create(['name' => 'Khách Demo', 'email' => 'customer@sportbook.test', 'role' => Role::Customer, 'phone' => '0912345678']);
        User::factory()->create(['name' => 'Admin', 'email' => 'admin@sportbook.test', 'role' => Role::Admin]);

        $venues = [
            ['Sân bóng Hoàng Mai Arena', '128 Lĩnh Nam', 'Hoàng Mai', SportType::Football5, 300000, 450000],
            ['Sân bóng Mỹ Đình Xanh', '15 Lê Đức Thọ', 'Nam Từ Liêm', SportType::Football7, 500000, 700000],
            ['Cầu lông Cầu Giấy Club', '36 Trần Thái Tông', 'Cầu Giấy', SportType::Badminton, 80000, 120000],
            ['Pickleball Thanh Xuân', '210 Nguyễn Trãi', 'Thanh Xuân', SportType::Pickleball, 150000, 220000],
            ['Tennis Hồ Tây', '45 Quảng An', 'Tây Hồ', SportType::Tennis, 200000, 300000],
        ];

        foreach ($venues as [$name, $address, $district, $sport, $base, $peak]) {
            $venue = Venue::factory()->for($owner, 'owner')->create([
                'name' => $name, 'address' => $address, 'district' => $district,
            ]);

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

        $this->seedSampleBookings($customer);
    }

    /**
     * Lịch sử đặt sân mẫu (14 ngày trước → 7 ngày tới) để trang thống kê có dữ liệu.
     */
    private function seedSampleBookings(User $demoCustomer): void
    {
        mt_srand(2026);
        $pricing = app(PricingService::class);
        $names = ['Nguyễn Văn An', 'Trần Minh Đức', 'Lê Thu Hà', 'Phạm Quang Huy', 'Hoàng Gia Bảo', 'Vũ Ngọc Lan', 'Đặng Tuấn Kiệt', 'Bùi Thanh Tâm'];
        $customers = collect($names)->map(fn ($name, $i) => User::factory()->create([
            'name' => $name,
            'email' => 'khach'.($i + 1).'@sportbook.test',
            'phone' => '09'.str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT),
        ]))->push($demoCustomer);

        $starts = ['06:00', '08:00', '15:30', '17:00', '18:30', '20:00', '21:30'];

        foreach (Court::with('priceRules')->get() as $court) {
            for ($day = -14; $day <= 7; $day++) {
                $date = now()->startOfDay()->addDays($day);
                $picked = collect($starts)->shuffle()->take(mt_rand(1, 4));

                foreach ($picked as $time) {
                    $start = $date->copy()->setTimeFromTimeString($time);
                    if ($day === 1) {
                        continue; // để trống ngày mai cho người dùng thử đặt
                    }
                    $end = $start->copy()->addMinutes(90);
                    $total = $pricing->quote($court, $start, $end);
                    $status = $end->isPast()
                        ? (mt_rand(1, 100) <= 85 ? BookingStatus::Completed : BookingStatus::Cancelled)
                        : BookingStatus::Confirmed;

                    Booking::create([
                        'code' => 'SB'.$start->format('ymd').strtoupper(Str::random(6)),
                        'court_id' => $court->id,
                        'user_id' => $customers->random()->id,
                        'starts_at' => $start,
                        'ends_at' => $end,
                        'total_price' => $total,
                        'deposit_amount' => $pricing->deposit($total),
                        'status' => $status,
                        'paid_at' => $start->copy()->subDays(2),
                        'cancelled_at' => $status === BookingStatus::Cancelled ? $start->copy()->subDays(1) : null,
                        'created_at' => $start->copy()->subDays(3),
                    ]);
                }
            }
        }
    }
}

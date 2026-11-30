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
            [
                'name' => 'Sân bóng Hoàng Mai Arena', 'address' => '128 Lĩnh Nam', 'district' => 'Hoàng Mai', 'phone' => '0904 128 128',
                'description' => 'Cụm 3 sân bóng đá 5 người cỏ nhân tạo thế hệ mới, hệ thống đèn LED chiếu sáng đủ chuẩn đá tối. Có khu ghế chờ có mái che, phòng thay đồ và bãi gửi xe máy miễn phí.',
                'amenities' => ['parking', 'water', 'locker_room', 'lighting', 'equipment_rental'],
                'sport' => SportType::Football5, 'base' => 300000, 'peak' => 450000,
            ],
            [
                'name' => 'Sân bóng Mỹ Đình Xanh', 'address' => '15 Lê Đức Thọ', 'district' => 'Nam Từ Liêm', 'phone' => '0912 015 015',
                'description' => 'Sân bóng đá 7 người kích thước chuẩn, mặt cỏ được thay mới năm 2026. Nhận tổ chức giải phong trào, có trọng tài theo yêu cầu.',
                'amenities' => ['parking', 'water', 'locker_room', 'lighting', 'referee', 'canteen'],
                'sport' => SportType::Football7, 'base' => 500000, 'peak' => 700000,
            ],
            [
                'name' => 'Cầu lông Cầu Giấy Club', 'address' => '36 Trần Thái Tông', 'district' => 'Cầu Giấy', 'phone' => '0983 036 036',
                'description' => 'Nhà thi đấu trong nhà, thảm PVC chống trơn, trần cao 9m, không bị gió. Cho thuê vợt và bán cầu tại chỗ.',
                'amenities' => ['parking', 'water', 'locker_room', 'wifi', 'equipment_rental'],
                'sport' => SportType::Badminton, 'base' => 80000, 'peak' => 120000,
            ],
            [
                'name' => 'Pickleball Thanh Xuân', 'address' => '210 Nguyễn Trãi', 'district' => 'Thanh Xuân', 'phone' => '0936 210 210',
                'description' => 'Sân pickleball ngoài trời mặt acrylic tiêu chuẩn thi đấu, có mái che nắng mưa. Phù hợp người mới chơi, có lớp hướng dẫn cuối tuần.',
                'amenities' => ['parking', 'water', 'lighting', 'equipment_rental', 'canteen'],
                'sport' => SportType::Pickleball, 'base' => 150000, 'peak' => 220000,
            ],
            [
                'name' => 'Tennis Hồ Tây', 'address' => '45 Quảng An', 'district' => 'Tây Hồ', 'phone' => '0977 045 045',
                'description' => 'Sân tennis mặt cứng ven Hồ Tây, không gian thoáng mát. Có huấn luyện viên kèm 1-1 và dịch vụ nhặt bóng.',
                'amenities' => ['parking', 'water', 'locker_room', 'lighting', 'wifi'],
                'sport' => SportType::Tennis, 'base' => 200000, 'peak' => 300000,
            ],
        ];

        foreach ($venues as $data) {
            $venue = Venue::factory()->for($owner, 'owner')->create(collect($data)->only([
                'name', 'address', 'district', 'phone', 'description', 'amenities',
            ])->all());
            ['sport' => $sport, 'base' => $base, 'peak' => $peak] = $data;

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
     * Lịch sử đặt sân mẫu (30 ngày trước → 7 ngày tới) để trang thống kê có dữ liệu.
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
        ]));

        $starts = ['06:00', '08:00', '15:30', '17:00', '18:30', '20:00', '21:30'];

        foreach (Court::with('priceRules')->get() as $court) {
            for ($day = -30; $day <= 7; $day++) {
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
                        // Khách demo có khoảng 1/40 số đơn để trang "Đơn của tôi" có dữ liệu mà vẫn gọn.
                        'user_id' => mt_rand(1, 40) === 1 ? $demoCustomer->id : $customers->random()->id,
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

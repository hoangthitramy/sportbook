<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OwnerTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_login_and_me(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'An', 'email' => 'an@example.com', 'password' => 'secret123',
            'password_confirmation' => 'secret123', 'role' => 'owner',
        ])->assertCreated()->assertJsonPath('user.role', 'owner');

        $token = $this->postJson('/api/auth/login', ['email' => 'an@example.com', 'password' => 'secret123'])
            ->assertOk()->json('token');

        $this->withToken($token)->getJson('/api/auth/me')->assertJsonPath('user.email', 'an@example.com');
    }

    public function test_cannot_self_register_as_admin(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'X', 'email' => 'x@example.com', 'password' => 'secret123',
            'password_confirmation' => 'secret123', 'role' => 'admin',
        ])->assertUnprocessable();
    }

    public function test_owner_manages_venue_court_and_price_rules(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => Role::Owner]));

        $this->postJson('/api/owner/venues', [
            'name' => 'Sân B', 'address' => '2 Láng', 'district' => 'Đống Đa', 'city' => 'Hà Nội', 'amenities' => ['spa'],
        ])->assertUnprocessable();

        $venueId = $this->postJson('/api/owner/venues', [
            'name' => 'Sân A', 'address' => '1 Láng', 'district' => 'Đống Đa', 'city' => 'Hà Nội', 'amenities' => ['parking', 'wifi'],
        ])->assertCreated()->assertJsonPath('data.amenities', ['parking', 'wifi'])->json('data.id');

        $courtId = $this->postJson("/api/owner/venues/$venueId/courts", [
            'name' => 'Sân 1', 'sport_type' => 'football_7', 'base_price_per_hour' => 400000,
        ])->assertCreated()->json('data.id');

        $rule = ['day_type' => 'weekday', 'start_time' => '17:00', 'end_time' => '21:00', 'price_per_hour' => 600000];
        $this->postJson("/api/owner/courts/$courtId/price-rules", $rule)->assertCreated();
        $this->postJson("/api/owner/courts/$courtId/price-rules", array_merge($rule, ['start_time' => '20:00', 'end_time' => '22:00']))
            ->assertStatus(422); // chồng khung giá

        $this->getJson('/api/venues?sport_type=football_7')
            ->assertOk()
            ->assertJsonPath('data.0.id', $venueId)
            ->assertJsonPath('data.0.min_price_per_hour', 400000);
    }

    public function test_owner_cannot_touch_other_owners_venue(): void
    {
        $venue = Venue::factory()->create();
        Sanctum::actingAs(User::factory()->create(['role' => Role::Owner]));

        $this->patchJson("/api/owner/venues/{$venue->id}", ['name' => 'Hack'])->assertForbidden();
        $this->postJson("/api/owner/venues/{$venue->id}/courts", [
            'name' => 'X', 'sport_type' => 'tennis', 'base_price_per_hour' => 100000,
        ])->assertForbidden();
    }

    public function test_stats_report_revenue_and_occupancy(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 08:00:00'));
        $court = Court::factory()->create(['base_price_per_hour' => 300000]);
        $owner = $court->venue->owner;

        $make = fn ($start, $status, $price) => Booking::create([
            'code' => uniqid(), 'court_id' => $court->id, 'user_id' => User::factory()->create()->id,
            'starts_at' => $start, 'ends_at' => Carbon::parse($start)->addHours(2),
            'total_price' => $price, 'deposit_amount' => $price * 0.3, 'status' => $status,
        ]);
        $make('2026-12-08 18:00', BookingStatus::Confirmed, 600000);
        $make('2026-12-08 08:00', BookingStatus::Completed, 600000);
        $make('2026-12-08 10:00', BookingStatus::Cancelled, 600000);

        Sanctum::actingAs($owner);
        $this->getJson('/api/owner/stats?from=2026-12-08&to=2026-12-08')
            ->assertOk()
            ->assertJsonPath('revenue', 1200000)
            ->assertJsonPath('bookings_by_status.cancelled', 1)
            ->assertJsonPath('occupancy_rate', round(240 / (17 * 60), 4)) // 4h / 17h mở cửa
            ->assertJsonPath('revenue_by_day.0.date', '2026-12-08')
            ->assertJsonPath('revenue_by_day.0.revenue', 1200000)
            ->assertJsonPath('revenue_by_day.0.bookings', 2);
    }
}

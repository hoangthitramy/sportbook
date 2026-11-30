<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private Court $court;

    protected function setUp(): void
    {
        parent::setUp();
        // Thứ Hai, 07/12/2026 08:00
        Carbon::setTestNow(Carbon::parse('2026-12-07 08:00:00'));

        $this->court = Court::factory()->create(['base_price_per_hour' => 300000]);
        $this->court->priceRules()->create([
            'day_type' => 'weekday', 'start_time' => '17:00', 'end_time' => '22:00', 'price_per_hour' => 500000,
        ]);
    }

    private function book(array $overrides = [], ?User $user = null)
    {
        Sanctum::actingAs($user ?? User::factory()->create());

        return $this->postJson('/api/bookings', array_merge([
            'court_id' => $this->court->id,
            'date' => '2026-12-08',
            'start_time' => '18:00',
            'end_time' => '19:30',
        ], $overrides));
    }

    public function test_customer_can_book_and_price_uses_peak_rule(): void
    {
        $this->book()
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.total_price', 750000)   // 1.5h * 500k
            ->assertJsonPath('data.deposit_amount', 225000); // 30%
    }

    public function test_price_spanning_normal_and_peak_hours(): void
    {
        // 16:00-18:00: 1h giá thường (300k) + 1h giờ vàng (500k)
        $this->book(['start_time' => '16:00', 'end_time' => '18:00'])
            ->assertCreated()
            ->assertJsonPath('data.total_price', 800000);
    }

    public function test_overlapping_booking_is_rejected(): void
    {
        $this->book()->assertCreated();

        $this->book(['start_time' => '19:00', 'end_time' => '20:00'])
            ->assertStatus(409)
            ->assertJsonPath('error', 'slot_unavailable');
    }

    public function test_adjacent_booking_is_allowed(): void
    {
        $this->book()->assertCreated();
        $this->book(['start_time' => '19:30', 'end_time' => '21:00'])->assertCreated();
    }

    public function test_expired_hold_frees_the_slot(): void
    {
        $this->book()->assertCreated();

        Carbon::setTestNow(now()->addMinutes(11));
        $this->artisan('bookings:sweep')->assertSuccessful();

        $this->assertSame(BookingStatus::Expired, Booking::first()->status);
        $this->book()->assertCreated();
    }

    public function test_invalid_slots_are_rejected(): void
    {
        $this->book(['start_time' => '18:15', 'end_time' => '19:15'])->assertStatus(422);  // không tròn 30'
        $this->book(['start_time' => '18:00', 'end_time' => '18:30'])->assertStatus(422);  // < 60'
        $this->book(['date' => '2026-12-06'])->assertStatus(422);                           // quá khứ
        $this->book(['start_time' => '22:30', 'end_time' => '23:30'])->assertStatus(422);  // quá giờ đóng cửa
    }

    public function test_cancel_confirmed_booking_early_refunds_deposit(): void
    {
        $user = User::factory()->create();
        $id = $this->book([], $user)->json('data.id');
        Booking::find($id)->update(['status' => BookingStatus::Confirmed, 'paid_at' => now()]);

        $this->postJson("/api/bookings/$id/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.refund_amount', 225000);
    }

    public function test_cancel_late_gets_no_refund(): void
    {
        $user = User::factory()->create();
        $id = $this->book([], $user)->json('data.id');
        Booking::find($id)->update(['status' => BookingStatus::Confirmed, 'paid_at' => now()]);

        Carbon::setTestNow(Carbon::parse('2026-12-08 10:00')); // còn 8 tiếng
        $this->postJson("/api/bookings/$id/cancel")->assertOk()->assertJsonPath('data.refund_amount', 0);
    }

    public function test_other_user_cannot_view_or_cancel_booking(): void
    {
        $id = $this->book()->json('data.id');

        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/bookings/$id")->assertForbidden();
        $this->postJson("/api/bookings/$id/cancel")->assertForbidden();
    }

    public function test_availability_marks_booked_slots(): void
    {
        $this->book()->assertCreated();

        $slots = collect($this->getJson("/api/courts/{$this->court->id}/availability?date=2026-12-08")
            ->assertOk()->json('slots'))->keyBy('start');

        $this->assertTrue($slots['17:30']['available']);
        $this->assertFalse($slots['18:00']['available']);
        $this->assertTrue($slots['18:00']['booked']);
        $this->assertFalse($slots['18:00']['past']);
        $this->assertFalse($slots['19:00']['available']);
        $this->assertTrue($slots['19:30']['available']);
        $this->assertSame(500000, $slots['19:30']['price_per_hour']);
        $this->assertSame(300000, $slots['10:00']['price_per_hour']);
    }

    public function test_realtime_push_on_booking_and_outage_does_not_break_booking(): void
    {
        config(['services.realtime.url' => 'http://realtime.test', 'services.realtime.secret' => 's3cret']);

        Http::fake(['realtime.test/*' => Http::response(null, 202)]);
        $this->book()->assertCreated();
        Http::assertSent(fn ($r) => $r->url() === 'http://realtime.test/internal/slot-updated'
            && $r->header('X-Internal-Secret')[0] === 's3cret'
            && $r['court_id'] === $this->court->id
            && $r['date'] === '2026-12-08');

        Http::fake(['realtime.test/*' => Http::failedConnection()]);
        $this->book(['start_time' => '20:00', 'end_time' => '21:00'])->assertCreated();
    }

    public function test_customer_cannot_access_owner_api(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => Role::Customer]));
        $this->getJson('/api/owner/venues')->assertForbidden();
    }
}

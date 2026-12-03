<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Notifications\BookingCancelled;
use App\Notifications\BookingConfirmed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OwnerBookingTest extends TestCase
{
    use RefreshDatabase;

    private Court $court;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-07 08:00:00')); // thứ Hai
        Notification::fake();
        config(['booking.demo_payments' => true]);

        $this->court = Court::factory()->create(['base_price_per_hour' => 300000]);
        $this->owner = $this->court->venue->owner;
    }

    private function walkIn(array $overrides = [])
    {
        Sanctum::actingAs($this->owner);

        return $this->postJson('/api/owner/bookings', array_merge([
            'court_id' => $this->court->id,
            'date' => '2026-12-08',
            'start_time' => '18:00',
            'end_time' => '19:30',
            'guest_name' => 'Anh Tuấn',
            'guest_phone' => '0900 000 000',
        ], $overrides));
    }

    private function customerBooking(): Booking
    {
        Sanctum::actingAs(User::factory()->create());
        $id = $this->postJson('/api/bookings', [
            'court_id' => $this->court->id, 'date' => '2026-12-09', 'start_time' => '18:00', 'end_time' => '19:00',
        ])->assertCreated()->json('data.id');
        $this->postJson("/api/bookings/$id/demo-pay")->assertOk();

        return Booking::find($id);
    }

    public function test_owner_books_for_a_walk_in_guest(): void
    {
        $this->walkIn()
            ->assertCreated()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.channel', 'walk_in')
            ->assertJsonPath('data.deposit_amount', 0)
            ->assertJsonPath('data.total_price', 450000)
            ->assertJsonPath('data.customer.name', 'Anh Tuấn');
    }

    public function test_walk_in_and_online_bookings_never_overlap(): void
    {
        $this->walkIn()->assertCreated();

        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/bookings', [
            'court_id' => $this->court->id, 'date' => '2026-12-08', 'start_time' => '19:00', 'end_time' => '20:00',
        ])->assertStatus(409);

        $this->walkIn(['start_time' => '19:00', 'end_time' => '20:30'])->assertStatus(409);
    }

    public function test_owner_cannot_book_or_manage_other_owners_courts(): void
    {
        $stranger = User::factory()->create(['role' => Role::Owner]);
        Sanctum::actingAs($stranger);

        $this->postJson('/api/owner/bookings', [
            'court_id' => $this->court->id, 'date' => '2026-12-08', 'start_time' => '18:00',
            'end_time' => '19:00', 'guest_name' => 'X',
        ])->assertForbidden();

        $booking = $this->customerBooking();
        Sanctum::actingAs($stranger);
        $this->postJson("/api/owner/bookings/{$booking->id}/cancel", ['reason' => 'x'])->assertForbidden();
    }

    public function test_owner_cancel_refunds_full_deposit_and_emails_customer(): void
    {
        $booking = $this->customerBooking();
        Notification::assertSentTo($booking->user, BookingConfirmed::class);

        // Còn 34 giờ: khách tự hủy vẫn được hoàn, nhưng ở đây là chủ sân hủy sát giờ hơn
        Carbon::setTestNow(Carbon::parse('2026-12-09 12:00:00'));
        Sanctum::actingAs($this->owner);
        $this->postJson("/api/owner/bookings/{$booking->id}/cancel", ['reason' => 'Sân đang sửa đèn'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.cancelled_by', 'owner')
            ->assertJsonPath('data.cancel_reason', 'Sân đang sửa đèn')
            ->assertJsonPath('data.refund_amount', $booking->deposit_amount);

        Notification::assertSentTo($booking->user, BookingCancelled::class);
    }

    public function test_no_show_only_after_start_and_keeps_deposit(): void
    {
        $booking = $this->customerBooking();
        Sanctum::actingAs($this->owner);

        $this->postJson("/api/owner/bookings/{$booking->id}/no-show")->assertStatus(422);

        Carbon::setTestNow(Carbon::parse('2026-12-09 18:20:00'));
        $this->postJson("/api/owner/bookings/{$booking->id}/no-show")
            ->assertOk()
            ->assertJsonPath('data.status', 'no_show');

        $this->getJson('/api/owner/stats?from=2026-12-09&to=2026-12-09')
            ->assertJsonPath('bookings_by_status.no_show', 1)
            ->assertJsonPath('deposits_collected', $booking->deposit_amount)
            ->assertJsonPath('revenue', 0);
    }

    public function test_customer_cancel_sends_email(): void
    {
        $booking = $this->customerBooking();
        Sanctum::actingAs($booking->user);

        $this->postJson("/api/bookings/{$booking->id}/cancel")->assertOk()->assertJsonPath('data.cancelled_by', 'customer');
        Notification::assertSentTo($booking->user, BookingCancelled::class);
    }

    public function test_search_returns_only_venues_with_a_free_court_and_slot_price(): void
    {
        $court2 = Court::factory()->create(['venue_id' => $this->court->venue_id, 'name' => 'Sân 2', 'base_price_per_hour' => 300000]);
        $other = Court::factory()->create(['base_price_per_hour' => 200000]);

        $this->walkIn(); // Sân 1 bận 18:00–19:30 ngày 8/12
        $this->walkIn(['court_id' => $other->id]); // không phải sân của owner → 403, sân kia vẫn trống

        $res = $this->getJson('/api/venues?date=2026-12-08&start_time=18:30&duration=60')->assertOk();
        $venues = collect($res->json('data'))->keyBy('id');

        $this->assertSame([$court2->id], collect($venues[$this->court->venue_id]['available_courts'])->pluck('id')->all());
        $this->assertSame(300000, $venues[$this->court->venue_id]['available_courts'][0]['price']);
        $this->assertTrue($venues->has($other->venue_id));

        // Khung giờ đã qua hoặc ngoài giờ mở cửa: không có sân nào
        $this->assertCount(0, $this->getJson('/api/venues?date=2026-12-07&start_time=07:00&duration=60')->json('data'));
        $this->assertCount(0, $this->getJson('/api/venues?date=2026-12-08&start_time=22:30&duration=60')->json('data'));
        // Kết thúc đúng giờ đóng cửa vẫn hợp lệ
        $this->assertNotEmpty($this->getJson('/api/venues?date=2026-12-08&start_time=22:00&duration=60')->json('data'));
    }

    public function test_owner_daily_schedule_returns_every_booking_of_the_day(): void
    {
        foreach (range(0, 34) as $i) {
            Booking::create([
                'code' => 'T'.$i, 'court_id' => $this->court->id, 'user_id' => $this->owner->id,
                'starts_at' => Carbon::parse('2026-12-08 06:00')->addMinutes(30 * $i),
                'ends_at' => Carbon::parse('2026-12-08 06:30')->addMinutes(30 * $i),
                'total_price' => 150000, 'deposit_amount' => 45000, 'status' => BookingStatus::Confirmed,
            ]);
        }
        Sanctum::actingAs($this->owner);

        $this->getJson('/api/owner/bookings?date=2026-12-08&per_page=200')->assertOk()->assertJsonCount(35, 'data');
    }
}

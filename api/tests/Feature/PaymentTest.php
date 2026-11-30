<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Services\VnpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-07 08:00:00'));
        config(['services.vnpay.tmn_code' => 'TESTCODE', 'services.vnpay.hash_secret' => 'test-secret']);

        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $court = Court::factory()->create();

        $id = $this->postJson('/api/bookings', [
            'court_id' => $court->id, 'date' => '2026-12-08', 'start_time' => '08:00', 'end_time' => '09:00',
        ])->json('data.id');
        $this->booking = Booking::find($id);
    }

    /** Giả lập VNPay gọi IPN với chữ ký hợp lệ. */
    private function ipn(array $overrides = [])
    {
        $vnpay = app(VnpayService::class);
        $payment = $this->booking->payments()->latest('id')->first();

        $params = array_merge([
            'vnp_TmnCode' => 'TESTCODE',
            'vnp_TxnRef' => $payment->txn_ref,
            'vnp_Amount' => $payment->amount * 100,
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
            'vnp_TransactionNo' => '14000001',
        ], $overrides);
        $params['vnp_SecureHash'] = $vnpay->sign($vnpay->buildQuery($params));

        return $this->getJson('/api/payments/vnpay/ipn?'.http_build_query($params));
    }

    public function test_pay_returns_signed_vnpay_url(): void
    {
        $url = $this->postJson("/api/bookings/{$this->booking->id}/pay")->assertOk()->json('payment_url');

        $this->assertStringStartsWith('https://sandbox.vnpayment.vn/', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->assertTrue(app(VnpayService::class)->verify($query));
        $this->assertEquals(90000 * 100, $query['vnp_Amount']); // cọc 30% của 300k
    }

    public function test_successful_ipn_confirms_booking_and_is_idempotent(): void
    {
        $this->postJson("/api/bookings/{$this->booking->id}/pay")->assertOk();

        $this->ipn()->assertJson(['RspCode' => '00']);
        $this->assertSame(BookingStatus::Confirmed, $this->booking->fresh()->status);

        $this->ipn()->assertJson(['RspCode' => '02']); // gọi lại không xử lý 2 lần
    }

    public function test_ipn_with_bad_signature_or_amount_is_rejected(): void
    {
        $this->postJson("/api/bookings/{$this->booking->id}/pay")->assertOk();
        $payment = $this->booking->payments()->first();

        $this->getJson('/api/payments/vnpay/ipn?vnp_TxnRef='.$payment->txn_ref.'&vnp_SecureHash=abc')
            ->assertJson(['RspCode' => '97']);
        $this->ipn(['vnp_Amount' => 100])->assertJson(['RspCode' => '04']);
        $this->assertSame(BookingStatus::Pending, $this->booking->fresh()->status);
    }

    public function test_failed_payment_keeps_booking_pending(): void
    {
        $this->postJson("/api/bookings/{$this->booking->id}/pay")->assertOk();

        $this->ipn(['vnp_ResponseCode' => '24', 'vnp_TransactionStatus' => '02'])->assertJson(['RspCode' => '00']);
        $this->assertSame(BookingStatus::Pending, $this->booking->fresh()->status);
        $this->assertSame('failed', $this->booking->payments()->first()->status);
    }

    public function test_pay_fails_clearly_when_vnpay_not_configured(): void
    {
        config(['services.vnpay.tmn_code' => null]);

        $this->postJson("/api/bookings/{$this->booking->id}/pay")
            ->assertStatus(503)
            ->assertJsonPath('error', 'payment_unavailable');
    }

    public function test_demo_pay_only_works_when_enabled(): void
    {
        config(['booking.demo_payments' => false]);
        $this->postJson("/api/bookings/{$this->booking->id}/demo-pay")->assertNotFound();

        config(['booking.demo_payments' => true]);
        $this->postJson("/api/bookings/{$this->booking->id}/demo-pay")
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed');
        $this->assertSame('demo', $this->booking->payments()->first()->provider);
    }
}

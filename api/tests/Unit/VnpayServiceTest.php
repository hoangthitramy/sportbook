<?php

namespace Tests\Unit;

use App\Services\VnpayService;
use Tests\TestCase;

class VnpayServiceTest extends TestCase
{
    private VnpayService $vnpay;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.vnpay.hash_secret' => 'unit-secret']);
        $this->vnpay = new VnpayService;
    }

    public function test_query_is_sorted_and_url_encoded(): void
    {
        $query = $this->vnpay->buildQuery(['vnp_b' => 'x y', 'vnp_a' => 'Đặt cọc']);

        $this->assertSame('vnp_a='.urlencode('Đặt cọc').'&vnp_b=x+y', $query);
    }

    public function test_verify_accepts_valid_and_rejects_tampered_signature(): void
    {
        $params = ['vnp_TxnRef' => 'SB1', 'vnp_Amount' => '9000000', 'vnp_ResponseCode' => '00'];
        $params['vnp_SecureHash'] = $this->vnpay->sign($this->vnpay->buildQuery($params));

        $this->assertTrue($this->vnpay->verify($params));
        $this->assertFalse($this->vnpay->verify(array_merge($params, ['vnp_Amount' => '100'])));
        $this->assertFalse($this->vnpay->verify(['vnp_TxnRef' => 'SB1']));
    }
}

<?php

namespace App\Services;

use App\Models\Payment;

/**
 * Tích hợp cổng VNPay (bản 2.1.0). Đăng ký tài khoản sandbox tại
 * https://sandbox.vnpayment.vn/devreg/ để lấy TMN_CODE và HASH_SECRET.
 */
class VnpayService
{
    public function createPaymentUrl(Payment $payment, string $ip): string
    {
        $params = [
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => config('services.vnpay.tmn_code'),
            'vnp_Amount' => $payment->amount * 100, // VNPay yêu cầu nhân 100
            'vnp_CurrCode' => 'VND',
            'vnp_TxnRef' => $payment->txn_ref,
            'vnp_OrderInfo' => 'Dat coc booking '.$payment->booking->code,
            'vnp_OrderType' => 'other',
            'vnp_Locale' => 'vn',
            'vnp_ReturnUrl' => config('services.vnpay.return_url'),
            'vnp_IpAddr' => $ip,
            'vnp_CreateDate' => now()->format('YmdHis'),
            'vnp_ExpireDate' => now()->addMinutes(config('booking.hold_minutes'))->format('YmdHis'),
        ];

        $query = $this->buildQuery($params);

        return config('services.vnpay.url').'?'.$query.'&vnp_SecureHash='.$this->sign($query);
    }

    /** Kiểm tra chữ ký dữ liệu VNPay gửi về (IPN / return URL). */
    public function verify(array $params): bool
    {
        $hash = $params['vnp_SecureHash'] ?? '';
        $data = array_filter(
            $params,
            fn ($v, $k) => str_starts_with($k, 'vnp_') && ! in_array($k, ['vnp_SecureHash', 'vnp_SecureHashType'], true),
            ARRAY_FILTER_USE_BOTH,
        );

        return $hash !== '' && hash_equals($this->sign($this->buildQuery($data)), strtolower($hash));
    }

    public function buildQuery(array $params): string
    {
        ksort($params);

        return collect($params)
            ->map(fn ($v, $k) => urlencode($k).'='.urlencode((string) $v))
            ->implode('&');
    }

    public function sign(string $data): string
    {
        return hash_hmac('sha512', $data, (string) config('services.vnpay.hash_secret'));
    }
}

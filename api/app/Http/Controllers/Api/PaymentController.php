<?php

namespace App\Http\Controllers\Api;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\BookingService;
use App\Services\VnpayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    /**
     * IPN: VNPay gọi server-to-server để báo kết quả thanh toán.
     * Đây là nguồn sự thật duy nhất để xác nhận booking (không tin return URL).
     * Xử lý idempotent: VNPay có thể gọi lại nhiều lần.
     */
    public function vnpayIpn(Request $request, VnpayService $vnpay, BookingService $bookings): JsonResponse
    {
        $params = $request->query();

        if (! $vnpay->verify($params)) {
            return $this->ipn('97', 'Invalid signature');
        }

        return DB::transaction(function () use ($params, $bookings) {
            $payment = Payment::where('txn_ref', $params['vnp_TxnRef'] ?? '')->lockForUpdate()->first();

            if (! $payment) {
                return $this->ipn('01', 'Order not found');
            }
            if ((int) ($params['vnp_Amount'] ?? 0) !== $payment->amount * 100) {
                return $this->ipn('04', 'Invalid amount');
            }
            if ($payment->status !== 'pending') {
                return $this->ipn('02', 'Order already confirmed');
            }

            $success = ($params['vnp_ResponseCode'] ?? '') === '00'
                && ($params['vnp_TransactionStatus'] ?? '') === '00';

            $payment->update([
                'status' => $success ? 'success' : 'failed',
                'provider_transaction_no' => $params['vnp_TransactionNo'] ?? null,
                'payload' => $params,
            ]);

            if ($success) {
                $booking = Booking::whereKey($payment->booking_id)->lockForUpdate()->first();

                if ($booking->status === BookingStatus::Pending && $booking->expires_at->isFuture()) {
                    $bookings->confirmPayment($booking);
                } else {
                    // Tiền về sau khi hết hạn giữ chỗ: slot có thể đã thuộc người khác.
                    $payment->update(['status' => 'refund_required']);
                    Log::warning('Payment received for non-pending booking', ['booking' => $booking->code]);
                }
            }

            return $this->ipn('00', 'Confirm Success');
        });
    }

    /** Trang VNPay redirect người dùng về — chỉ để hiển thị, không cập nhật DB. */
    public function vnpayReturn(Request $request, VnpayService $vnpay): JsonResponse
    {
        $valid = $vnpay->verify($request->query());
        $payment = Payment::with('booking')->where('txn_ref', $request->query('vnp_TxnRef'))->first();

        return response()->json([
            'valid_signature' => $valid,
            'success' => $valid && $request->query('vnp_ResponseCode') === '00',
            'booking_id' => $payment?->booking->id,
            'booking_code' => $payment?->booking->code,
            'booking_status' => $payment?->booking->status,
        ]);
    }

    private function ipn(string $code, string $message): JsonResponse
    {
        return response()->json(['RspCode' => $code, 'Message' => $message]);
    }
}

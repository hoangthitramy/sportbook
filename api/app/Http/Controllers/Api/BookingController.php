<?php

namespace App\Http\Controllers\Api;

use App\Enums\BookingStatus;
use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Court;
use App\Services\BookingService;
use App\Services\VnpayService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** Khách hàng: đặt sân, xem, hủy, thanh toán cọc. */
class BookingController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function index(Request $request)
    {
        $request->validate(['status' => ['nullable', 'string']]);

        $items = $request->user()->bookings()
            ->with('court.venue')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest('starts_at')
            ->paginate(15);

        return BookingResource::collection($items);
    }

    public function store(StoreBookingRequest $request)
    {
        $court = Court::with('venue', 'priceRules')->findOrFail($request->court_id);
        $start = Carbon::parse("{$request->date} {$request->start_time}");
        $end = Carbon::parse("{$request->date} {$request->end_time}");

        $booking = $this->bookings->create($request->user(), $court, $start, $end, $request->note);

        return (new BookingResource($booking->load('court.venue')))->response()->setStatusCode(201);
    }

    public function show(Booking $booking)
    {
        Gate::authorize('view', $booking);

        return new BookingResource($booking->load('court.venue', 'user'));
    }

    public function cancel(Booking $booking)
    {
        Gate::authorize('update', $booking);

        return new BookingResource($this->bookings->cancel($booking)->load('court.venue'));
    }

    /** Tạo link thanh toán cọc qua VNPay. */
    public function pay(Request $request, Booking $booking, VnpayService $vnpay)
    {
        Gate::authorize('update', $booking);

        if ($booking->status !== BookingStatus::Pending || $booking->expires_at->isPast()) {
            throw BookingException::invalidState('Booking không còn ở trạng thái chờ thanh toán.');
        }

        $payment = $booking->payments()->create([
            'provider' => 'vnpay',
            'txn_ref' => $booking->code.'-'.Str::upper(Str::random(4)),
            'amount' => $booking->deposit_amount,
        ]);

        return response()->json([
            'payment_url' => $vnpay->createPaymentUrl($payment->setRelation('booking', $booking), $request->ip()),
            'amount' => $payment->amount,
            'expires_at' => $booking->expires_at->toIso8601String(),
        ]);
    }
}

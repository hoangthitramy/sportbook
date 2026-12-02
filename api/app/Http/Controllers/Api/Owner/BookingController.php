<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Court;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/** Chủ sân xử lý đơn: đặt hộ khách, hủy đơn, đánh dấu khách không đến. */
class BookingController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    /** Đặt hộ khách gọi điện hoặc đến tại quầy. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'court_id' => ['required', 'integer', 'exists:courts,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'guest_name' => ['required', 'string', 'max:100'],
            'guest_phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+ ]{8,20}$/'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $court = Court::with('venue', 'priceRules')->findOrFail($data['court_id']);
        Gate::authorize('manage', $court->venue);

        $booking = $this->bookings->createWalkIn(
            $request->user(),
            $court,
            Carbon::parse("{$data['date']} {$data['start_time']}"),
            Carbon::parse("{$data['date']} {$data['end_time']}"),
            $data['guest_name'],
            $data['guest_phone'] ?? null,
            $data['note'] ?? null,
        );

        return (new BookingResource($booking->load('court.venue', 'user')))->response()->setStatusCode(201);
    }

    /** Hủy đơn (sân hỏng, thời tiết...): khách được hoàn toàn bộ tiền cọc. */
    public function cancel(Request $request, Booking $booking)
    {
        Gate::authorize('manage', $booking);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        return new BookingResource($this->bookings->cancelByOwner($booking, $data['reason'])->load('court.venue', 'user'));
    }

    /** Khách đã đặt cọc nhưng không đến. */
    public function noShow(Booking $booking)
    {
        Gate::authorize('manage', $booking);

        return new BookingResource($this->bookings->markNoShow($booking)->load('court.venue', 'user'));
    }
}

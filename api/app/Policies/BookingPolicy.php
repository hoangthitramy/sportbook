<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        return $user->role === Role::Admin
            || $booking->user_id === $user->id
            || $booking->court->venue->owner_id === $user->id;
    }

    public function update(User $user, Booking $booking): bool
    {
        return $booking->user_id !== null && $booking->user_id === $user->id;
    }

    /** Chủ sân xử lý đơn tại sân của mình (hủy, đánh dấu không đến). */
    public function manage(User $user, Booking $booking): bool
    {
        return $user->role === Role::Admin || $booking->court->venue->owner_id === $user->id;
    }
}

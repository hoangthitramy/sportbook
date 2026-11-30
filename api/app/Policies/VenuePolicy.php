<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use App\Models\Venue;

class VenuePolicy
{
    public function manage(User $user, Venue $venue): bool
    {
        return $user->role === Role::Admin || $venue->owner_id === $user->id;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'address', 'district', 'city', 'phone', 'description', 'amenities', 'open_time', 'close_time', 'is_active'])]
class Venue extends Model
{
    use HasFactory;

    /** Tiện ích chủ sân có thể chọn. */
    public const AMENITIES = ['parking', 'water', 'locker_room', 'lighting', 'wifi', 'equipment_rental', 'referee', 'canteen'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'amenities' => 'array'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function courts(): HasMany
    {
        return $this->hasMany(Court::class);
    }
}

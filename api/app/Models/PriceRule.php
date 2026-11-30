<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['day_type', 'start_time', 'end_time', 'price_per_hour'])]
class PriceRule extends Model
{
    use HasFactory;

    public const WEEKDAY = 'weekday';

    public const WEEKEND = 'weekend';

    protected function casts(): array
    {
        return ['price_per_hour' => 'integer'];
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }
}

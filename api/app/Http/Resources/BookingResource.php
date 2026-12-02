<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'status' => $this->status,
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
            'total_price' => $this->total_price,
            'deposit_amount' => $this->deposit_amount,
            'refund_amount' => $this->refund_amount,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'note' => $this->note,
            'channel' => $this->channel,
            'cancelled_by' => $this->cancelled_by,
            'cancel_reason' => $this->cancel_reason,
            'created_at' => $this->created_at?->toIso8601String(),
            'court' => new CourtResource($this->whenLoaded('court')),
            'venue' => $this->whenLoaded('court', fn () => $this->court->relationLoaded('venue')
                ? $this->court->venue->only(['id', 'name', 'address'])
                : null),
            'customer' => $this->when($this->relationLoaded('user'), fn () => $this->user
                ? $this->user->only(['id', 'name', 'phone'])
                : ['id' => null, 'name' => $this->guest_name, 'phone' => $this->guest_phone]),
        ];
    }
}

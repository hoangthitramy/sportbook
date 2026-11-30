<?php

namespace App\Http\Requests;

use App\Models\Venue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VenueRequest extends FormRequest
{
    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'string', 'max:255'],
            'address' => [$required, 'string', 'max:255'],
            'district' => [$required, 'string', 'max:100'],
            'city' => [$required, 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:2000'],
            'amenities' => ['sometimes', 'array'],
            'amenities.*' => ['string', Rule::in(Venue::AMENITIES)],
            'open_time' => ['sometimes', 'date_format:H:i'],
            'close_time' => ['sometimes', 'date_format:H:i', 'after:open_time'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}

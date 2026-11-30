<?php

namespace App\Http\Requests;

use App\Enums\SportType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourtRequest extends FormRequest
{
    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'string', 'max:100'],
            'sport_type' => [$required, Rule::enum(SportType::class)],
            'base_price_per_hour' => [$required, 'integer', 'min:10000', 'max:10000000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}

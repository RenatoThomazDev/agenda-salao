<?php

namespace App\Http\Requests;

use App\Services\BookingCalendar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SlotsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(BookingCalendar $calendar): array
    {
        return [
            'date' => [
                'required', 'date_format:Y-m-d', 'after_or_equal:today',
                'before_or_equal:'.$calendar->lastDay()->toDateString(),
            ],
            'services' => ['required', 'array', 'max:20'],
            'services.*' => ['integer', 'distinct', Rule::exists('services', 'id')->where('active', true)],
            'professional_id' => ['nullable', 'integer', Rule::exists('professionals', 'id')->where('active', true)],
        ];
    }
}

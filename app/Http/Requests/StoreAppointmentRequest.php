<?php

namespace App\Http\Requests;

use App\Services\BookingCalendar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAppointmentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // "(11) 90000-0000" e "11900000000" são o mesmo número.
        if (is_string($this->client_phone)) {
            $this->merge(['client_phone' => preg_replace('/\D/', '', $this->client_phone)]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(BookingCalendar $calendar): array
    {
        return [
            'services' => ['required', 'array', 'max:20'],
            'services.*' => ['integer', 'distinct', Rule::exists('services', 'id')->where('active', true)],
            'professional_id' => ['nullable', 'integer', Rule::exists('professionals', 'id')->where('active', true)],
            'starts_at' => [
                'required', 'date_format:Y-m-d H:i', 'before:'.$calendar->lastDay()->addDay()->toDateString(),
            ],
            'client_name' => ['required', 'string', 'min:2', 'max:80'],
            'client_phone' => ['required', 'digits_between:10,11'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'services.*' => 'Escolha pelo menos um serviço da lista.',
            'services.*.*' => 'Um dos serviços não está mais disponível. Confira a lista.',
            'professional_id.*' => 'Essa profissional não está disponível. Escolha outra.',
            'starts_at.*' => 'Escolha um dia e um horário.',
            'client_name.*' => 'Digite o seu nome, com 2 a 80 letras.',
            'client_phone.*' => 'Digite o celular com DDD, por exemplo (11) 90000-0000.',
        ];
    }
}

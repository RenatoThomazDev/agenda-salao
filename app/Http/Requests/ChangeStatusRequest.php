<?php

namespace App\Http\Requests;

use App\Enums\AppointmentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** from e starts_at são o que estava na tela: servem para perceber que o agendamento mudou nesse meio tempo. */
class ChangeStatusRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'from' => ['required', Rule::enum(AppointmentStatus::class)],
            'to' => ['required', Rule::enum(AppointmentStatus::class)],
            'starts_at' => ['required', 'date_format:Y-m-d H:i:s'],
        ];
    }
}

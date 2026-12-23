<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTimeOffRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'professional_id' => ['nullable', 'integer', Rule::exists('professionals', 'id')->where('active', true)],
            'starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before:+1 year'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on', 'before:+1 year'],
            'all_day' => ['nullable', 'boolean'],
            'starts_time' => ['exclude_if:all_day,1', 'required', 'date_format:H:i'],
            'ends_time' => ['exclude_if:all_day,1', 'required', 'date_format:H:i'],
            'reason' => ['nullable', 'string', 'max:80'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isEmpty() && $this->endsAt()->lessThanOrEqualTo($this->startsAt())) {
                $validator->errors()->add('ends_time', 'O fim precisa ser depois do começo.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'professional_id.*' => 'Escolha alguém da equipe.',
            'starts_on.*' => 'Escolha o primeiro dia, de hoje em diante.',
            'ends_on.*' => 'Escolha o último dia, igual ou depois do primeiro.',
            'starts_time.*' => 'Digite a hora de início.',
            'ends_time.*' => 'Digite a hora do fim.',
            'reason.*' => 'Use até 80 letras no motivo.',
        ];
    }

    public function startsAt(): CarbonImmutable
    {
        $day = CarbonImmutable::parse($this->string('starts_on'));

        return $this->boolean('all_day') ? $day : $day->setTimeFromTimeString($this->string('starts_time'));
    }

    /** Dia inteiro termina à meia-noite do dia seguinte ao último. */
    public function endsAt(): CarbonImmutable
    {
        $day = CarbonImmutable::parse($this->string('ends_on'));

        return $this->boolean('all_day') ? $day->addDay() : $day->setTimeFromTimeString($this->string('ends_time'));
    }
}

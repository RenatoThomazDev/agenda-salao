<?php

namespace App\Http\Requests;

use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Cada dia vem com "open" e até dois períodos. O segundo é opcional: o intervalo é o espaço entre eles. */
class SaveProfessionalRequest extends FormRequest
{
    /** Na demonstração, o nome iria para a página pública: veja SaveServiceRequest. */
    public function authorize(): bool
    {
        return ! config('demo.enabled') || $this->route('professional') !== null;
    }

    protected function prepareForValidation(): void
    {
        if (config('demo.enabled')) {
            $this->merge($this->route('professional')?->only(['name']) ?? []);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:40', Rule::unique('professionals')->ignore($this->route('professional'))],
            'active' => ['nullable', 'boolean'],
            'services' => ['nullable', 'array'],
            'services.*' => ['integer', 'distinct', Rule::exists('services', 'id')],
            'days' => ['nullable', 'array'],
        ];

        foreach (array_keys(Format::WEEKDAYS) as $day) {
            $closed = "exclude_unless:days.{$day}.open,1";
            $second = "days.{$day}.periods.1";

            $rules["days.{$day}.open"] = ['nullable', 'boolean'];
            $rules["days.{$day}.periods.0.starts_at"] = [$closed, 'required', 'date_format:H:i'];
            $rules["days.{$day}.periods.0.ends_at"] = [$closed, 'required', 'date_format:H:i'];
            $rules["{$second}.starts_at"] = [$closed, 'nullable', "required_with:{$second}.ends_at", 'date_format:H:i'];
            $rules["{$second}.ends_at"] = [$closed, 'nullable', "required_with:{$second}.starts_at", 'date_format:H:i'];
        }

        return $rules;
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            foreach (collect($this->workHours())->groupBy('weekday') as $day => $periods) {
                $previousEnd = null;

                foreach ($periods as $period) {
                    if ($period['ends_at'] <= $period['starts_at']) {
                        $validator->errors()->add("days.{$day}.periods", 'O fim precisa ser depois do começo.');
                    } elseif ($previousEnd !== null && $period['starts_at'] <= $previousEnd) {
                        $validator->errors()->add("days.{$day}.periods", 'O segundo período começa depois que o primeiro termina.');
                    }

                    $previousEnd = $period['ends_at'];
                }
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.unique' => 'Já existe alguém com esse nome na equipe.',
            'name.*' => 'Digite o nome, com até 40 letras.',
            'services.*' => 'Escolha serviços da lista.',
            'services.*.*' => 'Um dos serviços não existe mais. Confira a lista.',
            'days.*.periods.*.*.*' => 'Digite o começo e o fim de cada período.',
        ];
    }

    /** @return list<int> */
    public function serviceIds(): array
    {
        return array_map(intval(...), $this->validated('services') ?? []);
    }

    /** @return list<array{weekday: int, starts_at: string, ends_at: string}> */
    public function workHours(): array
    {
        $hours = [];

        foreach (array_keys(Format::WEEKDAYS) as $day) {
            foreach ($this->boolean("days.{$day}.open") ? [0, 1] : [] as $index) {
                $startsAt = $this->input("days.{$day}.periods.{$index}.starts_at");

                if ($startsAt !== null) {
                    $hours[] = [
                        'weekday' => $day,
                        'starts_at' => $startsAt,
                        'ends_at' => $this->input("days.{$day}.periods.{$index}.ends_at"),
                    ];
                }
            }
        }

        return $hours;
    }
}

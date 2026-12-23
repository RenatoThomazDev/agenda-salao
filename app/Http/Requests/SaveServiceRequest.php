<?php

namespace App\Http\Requests;

use App\Support\Format;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveServiceRequest extends FormRequest
{
    private const MAX_CENTS = 1_000_000;

    /** Na demonstração, o que o visitante digitasse aqui iria para a página pública: sem nomes novos. */
    public function authorize(): bool
    {
        return ! config('demo.enabled') || $this->route('service') !== null;
    }

    protected function prepareForValidation(): void
    {
        if (config('demo.enabled')) {
            $this->merge($this->route('service')?->only(['name', 'category']) ?? []);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('services')->ignore($this->route('service'))],
            'category' => ['required', 'string', 'max:40'],
            'duration_minutes' => ['required', 'integer', 'between:5,480'],
            'price' => ['bail', 'required', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                $cents = Format::cents($value);

                if ($cents === null || $cents > self::MAX_CENTS) {
                    $fail('Digite o preço em reais, por exemplo 80 ou 80,50. O máximo é R$ 10.000.');
                }
            }],
            'price_is_minimum' => ['nullable', 'boolean'],
            'active' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.unique' => 'Já existe um serviço com esse nome.',
            'name.*' => 'Digite o nome do serviço, com até 60 letras.',
            'category.*' => 'Digite a categoria, com até 40 letras.',
            'duration_minutes.*' => 'Digite a duração em minutos, de 5 a 480.',
            'price.*' => 'Digite o preço em reais, por exemplo 80 ou 80,50.',
        ];
    }

    /** @return array<string, mixed> */
    public function attributesToSave(): array
    {
        return [
            ...$this->safe(['name', 'category']),
            'duration_minutes' => $this->integer('duration_minutes'),
            'price_cents' => Format::cents($this->validated('price')),
            // Caixa desmarcada não vem no envio.
            'price_is_minimum' => $this->boolean('price_is_minimum'),
            'active' => $this->boolean('active'),
        ];
    }
}

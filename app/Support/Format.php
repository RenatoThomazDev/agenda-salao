<?php

namespace App\Support;

use App\Models\WorkHour;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Format
{
    /** Na numeração ISO, a mesma da tabela de expediente. */
    public const WEEKDAYS = [
        1 => 'segunda', 2 => 'terça', 3 => 'quarta', 4 => 'quinta', 5 => 'sexta', 6 => 'sábado', 7 => 'domingo',
    ];

    /** 8000 vira "R$ 80", e 8050 vira "R$ 80,50". */
    public static function money(int $cents): string
    {
        return 'R$ '.number_format($cents / 100, $cents % 100 === 0 ? 0 : 2, ',', '.');
    }

    /** O caminho de volta: "80", "80,5", "R$ 1.200,00" e "80.50" viram centavos. Null quando não é um preço. */
    public static function cents(string $text): ?int
    {
        $text = preg_replace('/^R\$|\s/u', '', trim($text));

        // Ponto seguido de três números separa o milhar. Qualquer outro ponto vale como vírgula.
        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $text)) {
            $text = str_replace('.', '', $text);
        }

        // Até 7 dígitos: cabe no banco, e o limite de cada campo fica na validação.
        if (! preg_match('/^(\d{1,7})(?:[.,](\d{1,2}))?$/', $text, $parts)) {
            return null;
        }

        return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    /** 40 vira "40 min", 60 vira "1h" e 105 vira "1h45". */
    public static function duration(int $minutes): string
    {
        [$hours, $rest] = [intdiv($minutes, 60), $minutes % 60];

        return match (true) {
            $hours === 0 => "{$rest} min",
            $rest === 0 => "{$hours}h",
            default => sprintf('%dh%02d', $hours, $rest),
        };
    }

    /**
     * "11900001234" vira "(11) 90000-1234". Na demonstração, o painel é aberto a qualquer visitante, e alguém pode ter
     * digitado um número de verdade: o meio sai escondido, "(11) *****-1234".
     */
    public static function phone(string $digits): string
    {
        $middle = substr($digits, 2, -4);

        if (config('demo.enabled')) {
            $middle = str_repeat('*', strlen($middle));
        }

        return sprintf('(%s) %s-%s', substr($digits, 0, 2), $middle, substr($digits, -4));
    }

    /**
     * O expediente em poucas linhas, juntando dias seguidos com as mesmas horas: "Terça a sábado: 09:00 às 13:00 e
     * 14:00 às 20:00".
     *
     * @param  Collection<int, WorkHour>  $workHours
     * @return list<string>
     */
    public static function weekHours(Collection $workHours): array
    {
        $byDay = $workHours->sortBy('starts_at')->groupBy('weekday')->sortKeys()->map(
            fn (Collection $periods) => $periods
                ->map(fn (WorkHour $period) => substr($period->starts_at, 0, 5).' às '.substr($period->ends_at, 0, 5))
                ->join(', ', ' e ')
        );

        $runs = [];

        foreach ($byDay as $weekday => $hours) {
            $last = array_key_last($runs);

            if ($last !== null && $runs[$last]['to'] === $weekday - 1 && $runs[$last]['hours'] === $hours) {
                $runs[$last]['to'] = $weekday;
            } else {
                $runs[] = ['from' => $weekday, 'to' => $weekday, 'hours' => $hours];
            }
        }

        return array_map(function (array $run) {
            $days = self::WEEKDAYS[$run['from']].match ($run['to'] - $run['from']) {
                0 => '',
                1 => ' e '.self::WEEKDAYS[$run['to']],
                default => ' a '.self::WEEKDAYS[$run['to']],
            };

            return Str::ucfirst($days).": {$run['hours']}";
        }, $runs);
    }

    /** "terça-feira, 29 de dezembro" */
    public static function day(CarbonImmutable $date): string
    {
        return $date->isoFormat('dddd, D [de] MMMM');
    }
}

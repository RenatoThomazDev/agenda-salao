<?php

namespace App\Support;

use App\Models\Appointment;
use Illuminate\Support\Collection;

class Conflicts
{
    /**
     * Atendimentos que impedem uma mudança, com o caminho para resolver cada um. Quem mostra é o componente
     * panel-conflicts.
     *
     * @param  Collection<int, Appointment>  $appointments
     * @return list<array{text: string, url: string}>
     */
    public static function links(Collection $appointments): array
    {
        return $appointments->toBase()->map(fn (Appointment $appointment) => [
            'text' => "{$appointment->starts_at->format('d/m, H:i')}: {$appointment->client_name}"
                ." com {$appointment->professional->name}",
            'url' => route('panel.agenda', ['dia' => $appointment->starts_at->toDateString()])
                ."#agendamento-{$appointment->id}",
        ])->values()->all();
    }
}

<?php

namespace App\Actions;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Professional;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SaveProfessional
{
    /**
     * Grava os dados, os serviços e o expediente de uma vez. Como na folga, não passa por cima de quem já marcou: se um
     * atendimento ficar fora do expediente novo, ou se a pessoa sair da equipe com gente marcada, nada é gravado.
     *
     * @param  array{name: string, active: bool}  $attributes
     * @param  list<int>  $serviceIds
     * @param  list<array{weekday: int, starts_at: string, ends_at: string}>  $workHours
     * @return Collection<int, Appointment> atendimentos que impedem a mudança (vazia = tudo gravado)
     */
    public function handle(Professional $professional, array $attributes, array $serviceIds, array $workHours): Collection
    {
        return DB::transaction(function () use ($professional, $attributes, $serviceIds, $workHours) {
            if ($professional->exists) {
                // A mesma trava da marcação: ninguém marca no expediente antigo entre a conferência e a gravação.
                Professional::query()->whereKey($professional->getKey())->lockForUpdate()->get();

                $conflicts = $this->conflicts($professional, $attributes['active'], $workHours);

                if ($conflicts->isNotEmpty()) {
                    return $conflicts;
                }
            }

            $professional->fill($attributes)->save();
            $professional->services()->sync($serviceIds);
            $professional->workHours()->delete();
            $professional->workHours()->createMany($workHours);

            return new Collection;
        });
    }

    /**
     * @param  list<array{weekday: int, starts_at: string, ends_at: string}>  $workHours
     * @return Collection<int, Appointment>
     */
    private function conflicts(Professional $professional, bool $active, array $workHours): Collection
    {
        $current = $professional->workHours()->get(['weekday', 'starts_at', 'ends_at'])->toArray();

        return $professional->appointments()->with('professional')
            ->whereIn('status', AppointmentStatus::open())
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->get()
            // Só conta quem esta mudança deixa de fora: o que já estava fora do expediente não trava uma correção de nome.
            ->filter(fn (Appointment $appointment) => ! $active
                || ($this->covers($current, $appointment) && ! $this->covers($workHours, $appointment)))
            ->values();
    }

    /** @param  list<array{weekday: int, starts_at: string, ends_at: string}>  $workHours */
    private function covers(array $workHours, Appointment $appointment): bool
    {
        $start = $appointment->starts_at->format('H:i');
        $end = $appointment->ends_at->format('H:i');

        // Alguns bancos devolvem a hora com segundos: compara só "09:00".
        return array_any($workHours, fn (array $period) => $period['weekday'] === $appointment->starts_at->dayOfWeekIso
            && substr($period['starts_at'], 0, 5) <= $start
            && substr($period['ends_at'], 0, 5) >= $end);
    }
}

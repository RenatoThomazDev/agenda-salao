<?php

namespace App\Actions;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Professional;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class BlockTime
{
    /**
     * Fecha a agenda de uma profissional, ou da equipe toda. Não passa por cima de quem já marcou: com atendimento no
     * período, nada é gravado, e o salão resolve esses casos primeiro.
     *
     * @param  int|null  $professionalId  null = toda a equipe
     * @return Collection<int, Appointment> atendimentos que impedem a folga (vazia = folga gravada)
     */
    public function handle(
        ?int $professionalId,
        CarbonImmutable $startsAt,
        CarbonImmutable $endsAt,
        ?string $reason,
    ): Collection {
        return DB::transaction(function () use ($professionalId, $startsAt, $endsAt, $reason) {
            // A mesma trava da marcação: ninguém marca no período entre a conferência e a gravação.
            $team = Professional::query()->where('active', true)
                ->when($professionalId, fn ($query) => $query->whereKey($professionalId))
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $conflicts = Appointment::query()->with('professional')
                ->whereIn('professional_id', $team->modelKeys())
                ->whereIn('status', AppointmentStatus::open())
                ->where('starts_at', '<', $endsAt)
                ->where('ends_at', '>', $startsAt)
                ->orderBy('starts_at')
                ->get();

            if ($conflicts->isEmpty()) {
                $team->each(fn (Professional $professional) => $professional->timeOff()->create([
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'reason' => $reason,
                ]));
            }

            return $conflicts;
        });
    }
}

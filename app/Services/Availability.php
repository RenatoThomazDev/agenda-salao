<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Professional;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Horários livres = expediente, menos folgas, menos agendamentos ativos, em passos de 15 minutos e cabendo a duração
 * total dos serviços. É a única fonte dessa regra: a tela usa para mostrar, e BookAppointment usa de novo ao gravar.
 */
class Availability
{
    public const STEP_MINUTES = 15;

    /**
     * Horários de início livres no dia, sem repetir, em ordem. Sem profissional, junta os de toda a equipe que faz os
     * serviços ("quem estiver livre").
     *
     * @param  Collection<int, Service>  $services
     * @return Collection<int, CarbonImmutable>
     */
    public function slots(Collection $services, CarbonImmutable $day, ?Professional $professional = null): Collection
    {
        $team = $this->capable($services)
            ->when($professional, fn (Builder $query) => $query->whereKey($professional->getKey()))
            ->get();

        return $this->slotsByProfessional($team, (int) $services->sum('duration_minutes'), $day)
            ->flatten()
            ->unique(fn (CarbonImmutable $slot) => $slot->getTimestamp())
            ->sortBy(fn (CarbonImmutable $slot) => $slot->getTimestamp())
            ->values();
    }

    /**
     * Profissionais ativas que fazem todos os serviços pedidos.
     *
     * @param  Collection<int, Service>  $services
     * @return Builder<Professional>
     */
    public function capable(Collection $services): Builder
    {
        $ids = $services->pluck('id')->unique();

        return Professional::query()
            ->where('active', true)
            ->whereHas('services', fn (Builder $query) => $query->whereKey($ids), '=', $ids->count())
            ->orderBy('id');
    }

    /**
     * Horários para onde um agendamento pode ir, com a mesma profissional e a mesma duração.
     *
     * @return Collection<int, CarbonImmutable>
     */
    public function slotsToReschedule(Appointment $appointment, CarbonImmutable $day): Collection
    {
        $team = Professional::query()->whereKey($appointment->professional_id)->where('active', true)->get();

        return $this->slotsByProfessional($team, $appointment->durationInMinutes(), $day, $appointment)
            ->first(default: collect())
            ->reject(fn (CarbonImmutable $slot) => $slot->equalTo($appointment->starts_at))
            ->values();
    }

    /**
     * @param  EloquentCollection<int, Professional>  $professionals
     * @param  Appointment|null  $moving  agendamento sendo remarcado: o lugar dele conta como livre
     * @return Collection<int, Collection<int, CarbonImmutable>> por id da profissional
     */
    public function slotsByProfessional(
        EloquentCollection $professionals,
        int $minutes,
        CarbonImmutable $day,
        ?Appointment $moving = null,
    ): Collection {
        $dayStart = $day->startOfDay();
        $dayEnd = $dayStart->addDay();

        // Tudo que toca o dia, inclusive o que começou antes ou termina depois dele (férias, por exemplo).
        $touchesDay = fn ($query) => $query->where('starts_at', '<', $dayEnd)->where('ends_at', '>', $dayStart);

        // setRelations: descarta o que estiver carregado, para a conta sempre partir do que está no banco.
        $professionals->each(fn (Professional $professional) => $professional->setRelations([]))->load([
            'workHours' => fn ($query) => $query->where('weekday', $dayStart->dayOfWeekIso)->orderBy('starts_at'),
            'timeOff' => $touchesDay,
            'appointments' => fn ($query) => $touchesDay($query)
                ->whereIn('status', AppointmentStatus::blocking())
                ->when($moving, fn ($query) => $query->whereKeyNot($moving->getKey())),
        ]);

        return $professionals->mapWithKeys(fn (Professional $professional) => [
            $professional->id => $this->slotsFor($professional, $minutes, $dayStart),
        ])->toBase();
    }

    /** @return Collection<int, CarbonImmutable> */
    private function slotsFor(Professional $professional, int $minutes, CarbonImmutable $day): Collection
    {
        $slots = collect();

        if ($minutes <= 0) {
            return $slots;
        }

        $busy = $professional->timeOff->toBase()->merge($professional->appointments);
        $now = CarbonImmutable::now();

        foreach ($professional->workHours as $period) {
            $end = $day->setTimeFromTimeString($period->ends_at);

            for (
                $start = $day->setTimeFromTimeString($period->starts_at);
                ($finish = $start->addMinutes($minutes))->lessThanOrEqualTo($end);
                $start = $start->addMinutes(self::STEP_MINUTES)
            ) {
                // Encostar não é sobrepor: um atendimento pode começar no minuto em que o outro termina.
                $overlaps = fn ($item) => $item->starts_at->lessThan($finish) && $item->ends_at->greaterThan($start);

                if ($start->greaterThan($now) && ! $busy->contains($overlaps)) {
                    $slots->push($start);
                }
            }
        }

        return $slots;
    }
}

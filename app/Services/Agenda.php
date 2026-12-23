<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Professional;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** A agenda como o salão vê: um dia com uma coluna por profissional, e a semana em volta dele. */
class Agenda
{
    /**
     * @return array{
     *     opensAt: CarbonImmutable, closesAt: CarbonImmutable, closed: bool,
     *     professionals: Collection<int, Professional>, cancelled: Collection<int, Appointment>
     * }
     */
    public function day(CarbonImmutable $day): array
    {
        $start = $day->startOfDay();
        $end = $start->addDay();
        $touchesDay = fn ($query) => $query->where('starts_at', '<', $end)->where('ends_at', '>', $start);

        // Quem saiu da equipe continua aparecendo nos dias em que atendeu.
        $professionals = Professional::query()
            ->where(fn ($query) => $query->where('active', true)->orWhereHas('appointments', $touchesDay))
            ->with([
                'workHours' => fn ($query) => $query->where('weekday', $start->dayOfWeekIso)->orderBy('starts_at'),
                'timeOff' => $touchesDay,
                'appointments' => fn ($query) => $touchesDay($query)->with('services')->orderBy('starts_at'),
            ])
            ->orderBy('name')
            ->get();

        $appointments = $professionals->flatMap(fn (Professional $professional) => $professional->appointments
            ->each(fn (Appointment $appointment) => $appointment->setRelation('professional', $professional)));
        $periods = $professionals->flatMap->workHours;

        // A régua vai da primeira à última hora cheia em uso.
        $starts = $periods->map(fn ($period) => $start->setTimeFromTimeString($period->starts_at))
            ->merge($appointments->pluck('starts_at'));
        $ends = $periods->map(fn ($period) => $start->setTimeFromTimeString($period->ends_at))
            ->merge($appointments->pluck('ends_at'));

        return [
            'opensAt' => ($starts->min() ?? $start->setHour(9))->startOfHour(),
            'closesAt' => ($ends->max() ?? $start->setHour(18))->ceilHour(),
            'closed' => $starts->isEmpty(),
            'professionals' => $professionals,
            'cancelled' => $appointments->where('status', AppointmentStatus::Cancelled)->sortBy('starts_at')->values(),
        ];
    }

    /**
     * Segunda a domingo, com o total de atendimentos e quantos esperam confirmação.
     *
     * @return Collection<int, array{date: CarbonImmutable, total: int, pending: int}>
     */
    public function week(CarbonImmutable $day): Collection
    {
        $monday = $day->startOfWeek(CarbonImmutable::MONDAY);

        $byDay = Appointment::query()
            ->whereIn('status', AppointmentStatus::blocking())
            ->where('starts_at', '>=', $monday)
            ->where('starts_at', '<', $monday->addWeek())
            ->get(['starts_at', 'status'])
            ->groupBy(fn (Appointment $appointment) => $appointment->starts_at->toDateString());

        return collect(range(0, 6))->map(function (int $offset) use ($monday, $byDay) {
            $date = $monday->addDays($offset);
            $appointments = $byDay->get($date->toDateString(), collect());

            return [
                'date' => $date,
                'total' => $appointments->count(),
                'pending' => $appointments->where('status', AppointmentStatus::Pending)->count(),
            ];
        });
    }
}

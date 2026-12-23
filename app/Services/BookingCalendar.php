<?php

namespace App\Services;

use App\Models\Professional;
use App\Models\WorkHour;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Até quando dá para marcar, e em que dias o salão abre. */
class BookingCalendar
{
    private const HORIZON_DAYS = 21;

    public function lastDay(): CarbonImmutable
    {
        return CarbonImmutable::today()->addDays(self::HORIZON_DAYS);
    }

    /**
     * Dias em que alguém da equipe (ou a profissional informada) tem expediente, prontos para a tela.
     *
     * @return Collection<int, array{date: string, weekday: string, short: string, label: string}>
     */
    public function openDays(?Professional $professional = null): Collection
    {
        $weekdays = WorkHour::query()
            ->whereHas('professional', fn ($query) => $query->where('active', true))
            ->when($professional, fn ($query) => $query->where('professional_id', $professional->getKey()))
            ->distinct()
            ->pluck('weekday');

        return collect(range(0, self::HORIZON_DAYS))
            ->map(fn (int $offset) => CarbonImmutable::today()->addDays($offset))
            ->filter(fn (CarbonImmutable $day) => $weekdays->contains($day->dayOfWeekIso))
            ->map(fn (CarbonImmutable $day) => [
                'date' => $day->toDateString(),
                'weekday' => $day->isToday() ? 'hoje' : $day->isoFormat('ddd'),
                'short' => $day->format('d/m'),
                'label' => Format::day($day),
            ])
            ->values();
    }
}

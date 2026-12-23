<?php

namespace App\Actions;

use App\Enums\AppointmentStatus;
use App\Exceptions\SlotUnavailable;
use App\Models\Appointment;
use App\Models\Professional;
use App\Services\Availability;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class RescheduleAppointment
{
    public function __construct(private readonly Availability $availability) {}

    /**
     * Muda o dia e a hora. Profissional, serviços e preços combinados continuam os mesmos.
     *
     * @return bool false se o agendamento já não pode ser mudado (cancelado, atendido ou no passado)
     *
     * @throws SlotUnavailable
     */
    public function handle(Appointment $appointment, CarbonImmutable $startsAt): bool
    {
        return DB::transaction(function () use ($appointment, $startsAt) {
            // Mesma trava de BookAppointment, na mesma ordem: primeiro a profissional, depois a agenda.
            Professional::query()->whereKey($appointment->professional_id)->lockForUpdate()->get();
            $current = Appointment::query()->whereKey($appointment->getKey())->lockForUpdate()->firstOrFail();

            if (! $current->canBeChanged()) {
                return false;
            }

            $free = $this->availability->slotsToReschedule($current, $startsAt)
                ->contains(fn (CarbonImmutable $slot) => $slot->equalTo($startsAt));

            if (! $free) {
                throw new SlotUnavailable;
            }

            $current->update([
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->addMinutes($current->durationInMinutes()),
                // Horário novo: o salão precisa confirmar de novo.
                'status' => AppointmentStatus::Pending,
            ]);

            return true;
        });
    }
}

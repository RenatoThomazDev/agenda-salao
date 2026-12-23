<?php

namespace App\Actions;

use App\Enums\AppointmentStatus;
use App\Exceptions\SlotUnavailable;
use App\Models\Appointment;
use App\Models\Professional;
use App\Models\Service;
use App\Services\Availability;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BookAppointment
{
    public function __construct(private readonly Availability $availability) {}

    /**
     * @param  list<int>  $serviceIds
     * @param  int|null  $professionalId  null = quem estiver livre
     *
     * @throws SlotUnavailable
     */
    public function handle(
        array $serviceIds,
        ?int $professionalId,
        CarbonImmutable $startsAt,
        string $clientName,
        string $clientPhone,
    ): Appointment {
        $serviceIds = array_values(array_unique($serviceIds));
        $services = Service::query()->whereKey($serviceIds)->where('active', true)->get();

        if ($serviceIds === [] || $services->count() !== count($serviceIds)) {
            throw new InvalidArgumentException('Serviço inexistente ou fora de oferta.');
        }

        $minutes = (int) $services->sum('duration_minutes');

        return DB::transaction(function () use ($services, $professionalId, $startsAt, $minutes, $clientName, $clientPhone) {
            // A trava vem antes de ler a agenda: quem chegar depois espera aqui e já lê este agendamento gravado.
            // Em MySQL e PostgreSQL ela é nas linhas da equipe, sempre em ordem de id para não haver deadlock. No
            // SQLite, quem trava é a própria transação (transaction_mode em config/database.php).
            $team = $this->availability->capable($services)
                ->when($professionalId, fn ($query) => $query->whereKey($professionalId))
                ->lockForUpdate()
                ->get();

            $professional = $this->pick($team, $minutes, $startsAt) ?? throw new SlotUnavailable;

            $appointment = Appointment::create([
                'professional_id' => $professional->id,
                'client_name' => $clientName,
                'client_phone' => $clientPhone,
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->addMinutes($minutes),
                'status' => AppointmentStatus::Pending,
            ]);

            $appointment->services()->attach($services->mapWithKeys(fn (Service $service) => [
                $service->id => [
                    'price_cents' => $service->price_cents,
                    'duration_minutes' => $service->duration_minutes,
                ],
            ])->all());

            return $appointment;
        });
    }

    /**
     * Entre as livres, fica a que tem menos tempo marcado no dia, para dividir o movimento. No empate, a primeira.
     *
     * @param  Collection<int, Professional>  $team
     */
    private function pick(Collection $team, int $minutes, CarbonImmutable $startsAt): ?Professional
    {
        $slots = $this->availability->slotsByProfessional($team, $minutes, $startsAt);

        return $team
            ->filter(fn (Professional $professional) => $slots[$professional->id]->contains(
                fn (CarbonImmutable $slot) => $slot->equalTo($startsAt)
            ))
            ->sortBy(fn (Professional $professional) => $professional->appointments->sum(
                fn (Appointment $appointment) => $appointment->starts_at->diffInMinutes($appointment->ends_at)
            ))
            ->first();
    }
}

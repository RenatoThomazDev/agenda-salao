<?php

namespace App\Actions;

use App\Enums\AppointmentStatus;
use App\Jobs\SendMessage;
use App\Models\Appointment;
use App\Models\Message;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

class QueueReminders
{
    /**
     * Põe na fila o lembrete de quem tem horário confirmado amanhã. Pode rodar mais de uma vez: quem já recebeu fica de
     * fora, e o que falhou é tentado de novo. Quem ainda espera a confirmação do salão não recebe.
     *
     * @return int quantos lembretes foram para a fila
     */
    public function handle(): int
    {
        $tomorrow = CarbonImmutable::tomorrow();

        $appointments = Appointment::query()
            ->with('professional', 'services')
            ->where('status', AppointmentStatus::Confirmed)
            ->where('starts_at', '>=', $tomorrow)
            ->where('starts_at', '<', $tomorrow->addDay())
            ->whereDoesntHave('messages', fn ($query) => $query
                ->where('type', Message::REMINDER)
                ->whereColumn('appointment_starts_at', 'appointments.starts_at')
                ->whereNotNull('sent_at'))
            ->orderBy('starts_at')
            ->get();

        foreach ($appointments as $appointment) {
            $message = Message::firstOrCreate([
                'appointment_id' => $appointment->id,
                'type' => Message::REMINDER,
                'appointment_starts_at' => $appointment->starts_at,
            ], ['body' => self::text($appointment)]);

            $message->update(['failed_at' => null]);
            SendMessage::dispatch($message);
        }

        return $appointments->count();
    }

    public static function text(Appointment $appointment): string
    {
        return sprintf(
            'Oi, %s! Lembrete do %s: %s, às %s, %s com %s. Para remarcar ou cancelar: %s',
            Str::before($appointment->client_name, ' '),
            config('app.name'),
            Format::day($appointment->starts_at),
            $appointment->starts_at->format('H:i'),
            $appointment->services->pluck('name')->join(', ', ' e '),
            $appointment->professional->name,
            route('appointments.show', $appointment),
        );
    }
}

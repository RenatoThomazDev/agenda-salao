<?php

namespace Database\Seeders;

use App\Actions\QueueReminders;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Message;
use App\Models\Professional;
use App\Models\Service;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Studio Lume, salão fictício. Nomes e telefones são inventados. As datas partem de hoje, para a agenda da
 * demonstração nunca ficar vazia.
 */
class DatabaseSeeder extends Seeder
{
    private const CLIENTS = [
        'Marina Alves', 'Júlia Prado', 'Renata Lima', 'Beatriz Souza', 'Camila Rocha', 'Patrícia Nunes',
        'Larissa Melo', 'Fernanda Dias', 'Sofia Martins', 'Helena Castro', 'Aline Freitas', 'Débora Pinto',
    ];

    public function run(): void
    {
        // Usuário público de demonstração: a senha aparece na tela de login. Não usar num salão de verdade.
        // Sem factory: ela depende do Faker, que não é instalado em produção.
        User::create([
            'name' => 'Recepção',
            'email' => config('demo.email'),
            'password' => config('demo.password'),
        ]);

        $services = $this->services();
        $professionals = $this->professionals($services);

        $this->appointments($professionals);
    }

    /** @return Collection<string, Service> */
    private function services(): Collection
    {
        // nome, categoria, minutos, preço em centavos, "a partir de"
        $rows = [
            ['Corte feminino', 'Cabelo', 60, 8000, true],
            ['Corte masculino', 'Cabelo', 30, 5000, false],
            ['Escova', 'Cabelo', 45, 5000, true],
            ['Coloração', 'Cabelo', 120, 16000, true],
            ['Manicure', 'Unhas', 40, 3500, false],
            ['Pedicure', 'Unhas', 45, 4000, false],
            ['Design de sobrancelha', 'Sobrancelha', 30, 4500, false],
            ['Design com henna', 'Sobrancelha', 45, 6000, false],
        ];

        return collect($rows)->mapWithKeys(fn (array $row) => [$row[0] => Service::create([
            'name' => $row[0],
            'category' => $row[1],
            'duration_minutes' => $row[2],
            'price_cents' => $row[3],
            'price_is_minimum' => $row[4],
        ])]);
    }

    /**
     * @param  Collection<string, Service>  $services
     * @return Collection<int, Professional>
     */
    private function professionals(Collection $services): Collection
    {
        // A Bia faz tudo, para sempre haver quem atenda uma combinação como cabelo e unhas.
        $team = [
            'Ana' => ['Cabelo'],
            'Bia' => ['Cabelo', 'Unhas', 'Sobrancelha'],
            'Carla' => ['Unhas', 'Sobrancelha'],
        ];

        return collect($team)->map(function (array $categories, string $name) use ($services) {
            $professional = Professional::create(['name' => $name]);
            $professional->services()->attach($services->whereIn('category', $categories)->pluck('id'));

            // Terça a sábado, das 9h às 20h, com uma hora de almoço.
            foreach (range(2, 6) as $weekday) {
                $professional->workHours()->createMany([
                    ['weekday' => $weekday, 'starts_at' => '09:00', 'ends_at' => '13:00'],
                    ['weekday' => $weekday, 'starts_at' => '14:00', 'ends_at' => '20:00'],
                ]);
            }

            // Natal e Ano-Novo entram como folga: é o mesmo caminho que o salão usa para fechar um dia.
            foreach (range(0, 30) as $offset) {
                $day = CarbonImmutable::today()->addDays($offset);

                if ($this->isHoliday($day)) {
                    $professional->timeOff()->create([
                        'starts_at' => $day, 'ends_at' => $day->addDay(), 'reason' => 'Feriado',
                    ]);
                }
            }

            return $professional;
        })->values();
    }

    private function isHoliday(CarbonImmutable $day): bool
    {
        return in_array($day->format('m-d'), ['12-25', '01-01'], true);
    }

    /** @param  Collection<int, Professional>  $professionals */
    private function appointments(Collection $professionals): void
    {
        $today = CarbonImmutable::today();
        $n = 0;

        foreach ($professionals as $professional) {
            $services = $professional->services()->orderBy('services.id')->get();
            $hours = $professional->workHours()->orderBy('starts_at')->get();

            foreach (range(-3, 10) as $offset) {
                $day = $today->addDays($offset);

                if ($this->isHoliday($day)) {
                    continue;
                }

                foreach ($hours->where('weekday', $day->dayOfWeekIso) as $period) {
                    $start = $day->setTimeFromTimeString($period->starts_at)->addMinutes(30 * ($n % 3));
                    $end = $day->setTimeFromTimeString($period->ends_at);

                    // Enche o período em sequência, com folga entre um e outro: nunca há sobreposição.
                    while (true) {
                        $service = $services[$n % $services->count()];
                        $finish = $start->addMinutes($service->duration_minutes);

                        if ($finish->greaterThan($end)) {
                            break;
                        }

                        $this->appointment($professional, $service, $start, $finish, $n);
                        $n++;
                        $start = $finish->ceilMinutes(15)->addMinutes(45 + 30 * ($n % 3));
                    }
                }
            }
        }
    }

    private function appointment(
        Professional $professional,
        Service $service,
        CarbonImmutable $start,
        CarbonImmutable $finish,
        int $n,
    ): void {
        $appointment = Appointment::create([
            'professional_id' => $professional->id,
            'client_name' => self::CLIENTS[$n % count(self::CLIENTS)],
            // Começa com 0 depois do DDD: número que não existe, para nunca chegar mensagem a alguém.
            'client_phone' => sprintf('1100000%04d', $n),
            'starts_at' => $start,
            'ends_at' => $finish,
            'status' => match (true) {
                $n % 11 === 10 => AppointmentStatus::Cancelled,
                $finish->isPast() => $n % 9 === 8 ? AppointmentStatus::NoShow : AppointmentStatus::Completed,
                default => $n % 3 === 0 ? AppointmentStatus::Pending : AppointmentStatus::Confirmed,
            },
        ]);

        $appointment->services()->attach($service->id, [
            'price_cents' => $service->price_cents,
            'duration_minutes' => $service->duration_minutes,
        ]);

        // Os lembretes que já teriam saído, às 10h da véspera, para a tela de mensagens não começar vazia.
        $sentAt = $start->subDay()->setTime(10, 0);
        $hadReminder = ! in_array($appointment->status, [AppointmentStatus::Pending, AppointmentStatus::Cancelled], true);

        if ($hadReminder && $sentAt->isPast()) {
            $appointment->messages()->create([
                'type' => Message::REMINDER,
                'appointment_starts_at' => $start,
                'body' => QueueReminders::text($appointment),
                'sent_at' => $sentAt,
            ]);
        }
    }
}

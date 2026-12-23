<?php

use App\Enums\AppointmentStatus;
use App\Models\Professional;
use App\Services\Availability;
use Carbon\CarbonImmutable;

beforeEach(function () {
    // Segunda-feira; os testes olham para a terça, dia 29.
    $this->travelTo(CarbonImmutable::parse('2026-12-28 10:00'));
    $this->tuesday = CarbonImmutable::parse('2026-12-29');
    $this->cut = service('Corte', 60);
});

/** @return list<string> */
function times(array $services, CarbonImmutable $day, ?Professional $professional = null): array
{
    return app(Availability::class)->slots(collect($services), $day, $professional)
        ->map(fn (CarbonImmutable $slot) => $slot->format('H:i'))
        ->all();
}

it('oferece de 15 em 15 minutos, e o último ainda cabe no expediente', function () {
    professional('Ana', [$this->cut], [['09:00', '11:00']]);

    expect(times([$this->cut], $this->tuesday))->toBe(['09:00', '09:15', '09:30', '09:45', '10:00']);
});

it('soma a duração de todos os serviços', function () {
    $blowDry = service('Escova', 45);
    professional('Ana', [$this->cut, $blowDry], [['09:00', '11:00']]);

    expect(times([$this->cut, $blowDry], $this->tuesday))->toBe(['09:00', '09:15']);
});

it('não atravessa o intervalo de almoço', function () {
    professional('Ana', [$this->cut], [['12:00', '13:00'], ['14:00', '15:00']]);

    expect(times([$this->cut], $this->tuesday))->toBe(['12:00', '14:00']);
});

it('tira o que já está marcado, mas aceita encostar antes e depois', function () {
    $ana = professional('Ana', [$this->cut], [['09:00', '12:00']]);
    booked($ana, '2026-12-29 10:00', '2026-12-29 11:00');

    expect(times([$this->cut], $this->tuesday))->toBe(['09:00', '11:00']);
});

it('devolve o horário quando o agendamento é cancelado', function () {
    $ana = professional('Ana', [$this->cut], [['09:00', '10:00']]);
    $appointment = booked($ana, '2026-12-29 09:00', '2026-12-29 10:00');

    expect(times([$this->cut], $this->tuesday))->toBe([]);

    $appointment->update(['status' => AppointmentStatus::Cancelled]);

    expect(times([$this->cut], $this->tuesday))->toBe(['09:00']);
});

it('respeita folga de algumas horas e férias que começaram antes', function () {
    $ana = professional('Ana', [$this->cut], [['09:00', '12:00']]);
    $off = $ana->timeOff()->create(['starts_at' => '2026-12-29 09:00:00', 'ends_at' => '2026-12-29 11:00:00']);

    expect(times([$this->cut], $this->tuesday))->toBe(['11:00']);

    $off->update(['starts_at' => '2026-12-20 00:00:00', 'ends_at' => '2027-01-05 00:00:00']);

    expect(times([$this->cut], $this->tuesday))->toBe([]);
});

it('não oferece horário que já passou', function () {
    professional('Ana', [$this->cut], [['09:00', '12:00']]);
    $this->travelTo(CarbonImmutable::parse('2026-12-29 10:20'));

    expect(times([$this->cut], $this->tuesday))->toBe(['10:30', '10:45', '11:00']);
});

it('não oferece nada em dia sem expediente', function () {
    professional('Ana', [$this->cut]);

    expect(times([$this->cut], $this->tuesday->addDay()))->toBe([]);
});

it('só considera quem faz todos os serviços pedidos', function () {
    $nails = service('Manicure', 30);
    professional('Ana', [$this->cut], [['09:00', '12:00']]);
    professional('Carla', [$nails], [['09:00', '12:00']]);

    expect(times([$this->cut, $nails], $this->tuesday))->toBe([]);

    professional('Bia', [$this->cut, $nails], [['09:00', '10:30']]);

    expect(times([$this->cut, $nails], $this->tuesday))->toBe(['09:00']);
});

it('ignora profissional inativa', function () {
    professional('Ana', [$this->cut])->update(['active' => false]);

    expect(times([$this->cut], $this->tuesday))->toBe([]);
});

it('junta a equipe sem repetir horário quando ninguém é escolhido', function () {
    $ana = professional('Ana', [$this->cut], [['09:00', '10:15']]);
    professional('Bia', [$this->cut], [['09:15', '10:30']]);

    expect(times([$this->cut], $this->tuesday))->toBe(['09:00', '09:15', '09:30'])
        ->and(times([$this->cut], $this->tuesday, $ana))->toBe(['09:00', '09:15']);
});

it('não oferece nada sem serviço escolhido', function () {
    professional('Ana', [$this->cut]);

    expect(times([], $this->tuesday))->toBe([]);
});

<?php

use App\Actions\BookAppointment;
use App\Enums\AppointmentStatus;
use App\Exceptions\SlotUnavailable;
use App\Models\Appointment;
use App\Models\Professional;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-28 10:00'));
    $this->cut = service('Corte', 60, 8000);
});

function book(array $serviceIds, ?Professional $professional, string $startsAt): Appointment
{
    return app(BookAppointment::class)->handle(
        $serviceIds, $professional?->id, CarbonImmutable::parse($startsAt), 'Marina', '11000000000'
    );
}

it('grava com fim, preço e duração de cada serviço', function () {
    $blowDry = service('Escova', 45, 5000);
    $ana = professional('Ana', [$this->cut, $blowDry]);

    $appointment = book([$this->cut->id, $blowDry->id], $ana, '2026-12-29 09:00')->fresh('services');

    expect($appointment->ends_at->format('H:i'))->toBe('10:45')
        ->and($appointment->status)->toBe(AppointmentStatus::Pending)
        ->and($appointment->professional_id)->toBe($ana->id)
        ->and($appointment->services->pluck('pivot.price_cents')->sort()->values()->all())->toBe([5000, 8000])
        ->and($appointment->services->sum('pivot.duration_minutes'))->toBe(105);
});

it('recusa horário que não está na lista de livres', function (string $startsAt) {
    $ana = professional('Ana', [$this->cut], [['09:00', '12:00']]);
    booked($ana, '2026-12-29 09:00', '2026-12-29 10:00');

    expect(fn () => book([$this->cut->id], $ana, $startsAt))->toThrow(SlotUnavailable::class)
        ->and(Appointment::count())->toBe(1);
})->with([
    'ocupado' => '2026-12-29 09:00',
    'sobrepõe em parte' => '2026-12-29 09:30',
    'passa do expediente' => '2026-12-29 11:30',
    'fora do passo de 15 minutos' => '2026-12-29 10:07',
    'dia sem expediente' => '2026-12-30 10:00',
    'no passado' => '2026-12-22 10:00',
]);

it('recusa profissional que não faz o serviço', function () {
    $carla = professional('Carla', [service('Manicure', 30)]);

    expect(fn () => book([$this->cut->id], $carla, '2026-12-29 09:00'))->toThrow(SlotUnavailable::class);
});

it('recusa serviço inexistente, inativo ou lista vazia', function () {
    professional('Ana', [$this->cut]);
    $this->cut->update(['active' => false]);

    expect(fn () => book([$this->cut->id], null, '2026-12-29 09:00'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => book([999], null, '2026-12-29 09:00'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => book([], null, '2026-12-29 09:00'))->toThrow(InvalidArgumentException::class);
});

it('sem preferência, escolhe quem está livre e com menos movimento no dia', function () {
    $ana = professional('Ana', [$this->cut], [['09:00', '18:00']]);
    $bia = professional('Bia', [$this->cut], [['09:00', '18:00']]);
    booked($ana, '2026-12-29 14:00', '2026-12-29 16:00');

    // As duas estão livres às 9h, e a Ana tem mais tempo marcado. Depois, só resta a Ana, e por fim ninguém.
    expect(book([$this->cut->id], null, '2026-12-29 09:00')->professional_id)->toBe($bia->id)
        ->and(book([$this->cut->id], null, '2026-12-29 09:00')->professional_id)->toBe($ana->id)
        ->and(fn () => book([$this->cut->id], null, '2026-12-29 09:00'))->toThrow(SlotUnavailable::class);
});

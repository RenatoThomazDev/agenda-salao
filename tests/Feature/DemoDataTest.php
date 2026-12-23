<?php

use App\Models\Appointment;
use App\Models\Professional;
use App\Models\Service;
use App\Services\Availability;
use Carbon\CarbonImmutable;

// Dia fixo: a quantidade de agendamentos depende do dia da semana em que o seed roda.
beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-22 10:00'));
    $this->seed();
});

it('cria o salão com serviços, equipe e agenda', function () {
    expect(Service::count())->toBe(8)
        ->and(Professional::count())->toBe(3)
        ->and(Appointment::count())->toBeGreaterThan(30);
});

it('não sobrepõe agendamentos da mesma profissional', function () {
    Professional::with('appointments')->get()->each(function (Professional $professional) {
        $professional->appointments->sortBy('starts_at')->values()->sliding(2)->each(function ($pair) {
            [$current, $next] = $pair->values();
            expect($next->starts_at->greaterThanOrEqualTo($current->ends_at))->toBeTrue();
        });
    });
});

it('só marca dentro do expediente de quem atende', function () {
    Appointment::with('professional.workHours')->get()->each(function (Appointment $appointment) {
        $fits = $appointment->professional->workHours->contains(
            fn ($period) => $period->weekday === $appointment->starts_at->dayOfWeekIso
                && $appointment->starts_at->format('H:i') >= $period->starts_at
                && $appointment->ends_at->format('H:i') <= $period->ends_at
        );

        expect($fits)->toBeTrue();
    });
});

it('gera um token diferente para cada agendamento', function () {
    $tokens = Appointment::pluck('token');

    expect($tokens->unique())->toHaveCount($tokens->count())
        ->and(strlen($tokens->first()))->toBe(40);
});

it('fecha no Natal', function () {
    expect(Appointment::whereDate('starts_at', '2026-12-25')->count())->toBe(0)
        ->and(app(Availability::class)->slots(Service::take(1)->get(), CarbonImmutable::parse('2026-12-25')))->toBeEmpty();
});

it('recria os dados só no modo demonstração', function () {
    $total = Appointment::count();
    $kept = Appointment::first()->token;
    Appointment::latest('id')->first()->delete();

    config(['demo.enabled' => false]);
    $this->artisan('demo:reset')->assertFailed();
    expect(Appointment::where('token', $kept)->exists())->toBeTrue();

    config(['demo.enabled' => true]);
    $this->artisan('demo:reset')->assertSuccessful();
    expect(Appointment::where('token', $kept)->exists())->toBeFalse()
        ->and(Appointment::count())->toBe($total)
        ->and(Service::count())->toBe(8);
});

it('guarda o preço combinado mesmo se o serviço mudar depois', function () {
    $appointment = Appointment::with('services')->first();
    $service = $appointment->services->first();
    $agreed = $service->pivot->price_cents;

    Service::whereKey($service->id)->update(['price_cents' => $agreed + 1000]);

    expect($appointment->fresh('services')->services->first()->pivot->price_cents)->toBe($agreed);
});

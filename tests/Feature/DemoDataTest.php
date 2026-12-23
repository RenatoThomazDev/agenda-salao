<?php

use App\Models\Appointment;
use App\Models\Professional;
use App\Models\Service;
use App\Models\User;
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

it('recria os dados sem derrubar quem está no painel', function () {
    config(['demo.enabled' => true]);
    $this->withoutVite();
    $this->post(route('panel.login.store'), ['email' => config('demo.email'), 'password' => config('demo.password')]);

    $this->artisan('demo:reset')->assertSuccessful();
    auth()->forgetGuards();

    $this->get(route('panel.agenda'))->assertOk();
    expect(User::count())->toBe(1);
});

it('não deixa o visitante escrever na página pública', function () {
    config(['demo.enabled' => true]);
    $this->withoutVite();
    $this->actingAs(User::sole());
    $service = Service::first();
    $ana = Professional::first();

    $this->put(route('panel.services.update', $service), [
        'name' => 'Texto do visitante', 'category' => 'Outro texto', 'duration_minutes' => 30, 'price' => '99', 'active' => 1,
    ])->assertSessionHasNoErrors();
    $this->post(route('panel.services.store'), ['name' => 'Texto do visitante'])->assertForbidden()->assertSee('ficam desligados');
    $this->put(route('panel.professionals.update', $ana), ['name' => 'Texto do visitante', 'active' => 1])->assertRedirect();
    $this->post(route('panel.professionals.store'), ['name' => 'Texto do visitante'])->assertForbidden();

    expect($service->refresh()->only(['name', 'category', 'price_cents']))
        ->toBe(['name' => 'Corte feminino', 'category' => 'Cabelo', 'price_cents' => 9900])
        ->and($ana->refresh()->name)->toBe('Ana')
        ->and(Service::count())->toBe(8)
        ->and(Professional::count())->toBe(3);
    $this->get(route('panel.services.create'))->assertSee('é só para ver');
});

it('gera endereços https atrás de outro servidor só quando confia nele', function (?string $proxies, string $scheme) {
    config(['trustedproxy.proxies' => $proxies]);
    $this->withoutVite();

    $this->get('http://agenda.test/painel', ['X-Forwarded-Proto' => 'https'])
        ->assertRedirect("{$scheme}://agenda.test/painel/entrar");
})->with([['*', 'https'], [null, 'http']]);

it('conta o limite de pedidos por visitante só com o cabeçalho configurado', function (?string $header, int $remaining) {
    config(['trustedproxy.ip_header' => $header]);
    $this->get(route('booking.slots'), ['CF-Connecting-IP' => '203.0.113.1']);

    $this->get(route('booking.slots'), ['CF-Connecting-IP' => '203.0.113.2'])
        ->assertHeader('X-RateLimit-Remaining', $remaining);
})->with([['CF-Connecting-IP', 119], [null, 118]]);

it('leva de volta ao portfólio configurado, marcando a tela inicial', function () {
    $this->withoutVite();
    config(['demo.portfolio' => 'https://portfolio.test']);

    $this->get(route('booking.create'))->assertSee('href="https://portfolio.test/#projetos" data-portfolio="inicio"', false);
    $this->get('/painel/entrar')->assertSee('href="https://portfolio.test/#projetos" data-portfolio=""', false);
});

it('explica em português o link que não existe mais', function () {
    $this->withoutVite();
    $this->get('/agendamento/'.str_repeat('x', 40))->assertNotFound()->assertSee('Página não encontrada');
});

it('guarda o preço combinado mesmo se o serviço mudar depois', function () {
    $appointment = Appointment::with('services')->first();
    $service = $appointment->services->first();
    $agreed = $service->pivot->price_cents;

    Service::whereKey($service->id)->update(['price_cents' => $agreed + 1000]);

    expect($appointment->fresh('services')->services->first()->pivot->price_cents)->toBe($agreed);
});

<?php

use App\Enums\AppointmentStatus;
use App\Models\Professional;
use App\Models\Service;
use App\Models\User;
use App\Support\Format;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->withoutVite();
    // Terça-feira, dia de expediente dos testes (das 9h às 12h).
    $this->travelTo(CarbonImmutable::parse('2026-12-29 08:00'));
    $this->cut = service('Corte', 60, 8000);
    $this->ana = professional('Ana', [$this->cut]);
    $this->actingAs(User::create([
        'name' => 'Recepção', 'email' => 'recepcao@salao.test', 'password' => 'segredo-de-teste',
    ]));
});

it('fecha os cadastros para quem não entrou', function (string $method, string $url) {
    auth()->logout();
    $this->call($method, $url)->assertRedirect(route('panel.login'));
})->with([
    ['GET', '/painel/servicos'],
    ['POST', '/painel/servicos'],
    ['PUT', '/painel/servicos/1'],
    ['GET', '/painel/equipe'],
    ['POST', '/painel/equipe'],
    ['PUT', '/painel/equipe/1'],
]);

it('entende o preço como a pessoa digita', function (string $text, ?int $cents) {
    expect(Format::cents($text))->toBe($cents);
})->with([
    ['80', 8000], ['80,5', 8050], ['80,50', 8050], ['80.50', 8050], ['R$ 1.200,00', 120000], ['1.200', 120000],
    ['0,29', 29], ['', null], ['-5', null], ['oitenta', null], ['80,505', null], ['1.20.300', null],
    ['99999999999999999999', null],
]);

describe('serviços', function () {
    beforeEach(function () {
        $this->form = [
            'name' => 'Hidratação', 'category' => 'Cabelo', 'duration_minutes' => '45', 'price' => '90,50',
            'price_is_minimum' => '1', 'active' => '1',
        ];
    });

    it('cadastra, e só mostra para a cliente quando alguém faz', function () {
        $this->post(route('panel.services.store'), $this->form)->assertRedirect(route('panel.services.index'));

        $service = Service::query()->where('name', 'Hidratação')->sole();
        expect($service->only(['duration_minutes', 'price_cents', 'price_is_minimum', 'active']))->toBe([
            'duration_minutes' => 45, 'price_cents' => 9050, 'price_is_minimum' => true, 'active' => true,
        ]);
        $this->get(route('panel.services.index'))->assertSee('a partir de R$ 90,50')->assertSee('ninguém com expediente faz');
        $this->get('/')->assertDontSee('Hidratação');

        $this->ana->services()->attach($service);
        $this->get('/')->assertSee('Hidratação');
    });

    it('muda o preço só das próximas marcações', function () {
        $old = booked($this->ana, '2027-01-05 09:00', '2027-01-05 10:00');
        $old->services()->attach($this->cut, ['price_cents' => 8000, 'duration_minutes' => 60]);

        $this->put(route('panel.services.update', $this->cut), [...$this->form, 'name' => 'Corte', 'price' => '95', 'duration_minutes' => '30'])
            ->assertSessionHasNoErrors();

        expect($this->cut->refresh()->price_cents)->toBe(9500)
            ->and($old->services()->sole()->pivot->price_cents)->toBe(8000);
        $this->get(route('appointments.show', $old))->assertSee('R$ 80')->assertDontSee('R$ 95');
    });

    it('para de oferecer o que foi desmarcado', function () {
        $this->put(route('panel.services.update', $this->cut), [...$this->form, 'name' => 'Corte', 'active' => null]);

        expect($this->cut->refresh()->active)->toBeFalse();
        $this->get('/')->assertOk()->assertSee('O salão ainda não abriu a agenda');
        $this->getJson(route('booking.slots', ['date' => '2026-12-29', 'services' => [$this->cut->id]]))->assertUnprocessable();
        $this->get(route('panel.services.index'))->assertSee('Fora da página da cliente');
    });

    it('recusa dados inválidos', function (array $change, string $field) {
        $this->post(route('panel.services.store'), [...$this->form, ...$change])->assertSessionHasErrors($field);
        expect(Service::count())->toBe(1);
    })->with([
        'sem nome' => [['name' => ' '], 'name'],
        'nome repetido' => [['name' => 'Corte'], 'name'],
        'sem duração' => [['duration_minutes' => '0'], 'duration_minutes'],
        'preço em texto' => [['price' => 'caro'], 'price'],
        'preço alto demais' => [['price' => '10.000,01'], 'price'],
        'preço em lista' => [['price' => ['80']], 'price'],
    ]);

    it('devolve o formulário como foi enviado', function () {
        $this->from(route('panel.services.edit', $this->cut))->followingRedirects()
            ->put(route('panel.services.update', $this->cut), [...$this->form, 'price' => 'caro', 'active' => null])
            ->assertSee('value="caro"', false)
            ->assertSee('Digite o preço em reais')
            ->assertDontSeeHtml('name="active" type="checkbox" value="1" checked');
    });
});

describe('equipe', function () {
    beforeEach(function () {
        $period = fn (string $start, string $end) => ['starts_at' => $start, 'ends_at' => $end];
        $this->tuesday = fn (array ...$periods) => [
            2 => ['open' => '1', 'periods' => array_map(fn (array $hours) => $period(...$hours), $periods)],
        ];
        $this->form = [
            'name' => 'Ana', 'active' => '1', 'services' => [$this->cut->id],
            'days' => ($this->tuesday)(['09:00', '12:00'], ['', '']),
        ];
        $this->slots = fn () => $this->getJson(route('booking.slots', [
            'date' => '2027-01-05', 'services' => [$this->cut->id],
        ]))->json('slots');
    });

    it('cadastra alguém com intervalo, e a cliente já vê os horários', function () {
        $this->ana->update(['active' => false]);
        $this->post(route('panel.professionals.store'), [
            ...$this->form, 'name' => 'Duda', 'days' => ($this->tuesday)(['09:00', '10:15'], ['13:00', '14:00']),
        ])->assertRedirect(route('panel.professionals.index'));

        expect(($this->slots)())->toBe(['09:00', '09:15', '13:00']);
        $this->get('/')->assertSee('Duda')->assertDontSee('Ana');
        $this->get(route('panel.professionals.index'))
            ->assertSee('Terça: 09:00 às 10:15 e 13:00 às 14:00')
            ->assertSee('Fora da equipe');
    });

    it('troca o expediente, ignorando as horas de dia desmarcado', function () {
        $this->put(route('panel.professionals.update', $this->ana), [
            ...$this->form,
            'days' => ($this->tuesday)(['10:00', '11:00'])
                + [3 => ['periods' => [['starts_at' => '09:00', 'ends_at' => '12:00']]]],
        ])->assertSessionHas('success');

        expect(($this->slots)())->toBe(['10:00'])
            ->and($this->ana->workHours()->pluck('weekday')->all())->toBe([2]);
    });

    it('avisa quem ainda não aparece para a cliente', function () {
        $this->put(route('panel.professionals.update', $this->ana), [...$this->form, 'days' => []])
            ->assertSessionHas('success');

        $this->get(route('panel.professionals.index'))->assertSee('falta marcar o expediente');
        $this->get('/')->assertDontSee('Ana');
    });

    it('não deixa sem atendimento quem já marcou', function (array $change) {
        booked($this->ana, '2027-01-05 11:00', '2027-01-05 12:00');

        $this->put(route('panel.professionals.update', $this->ana), [
            ...$this->form, ...$change, 'name' => 'Outro nome', 'services' => [],
        ])->assertSessionHas('conflicts', fn (array $conflicts) => $conflicts[0]['text'] === '05/01, 11:00: Marina com Ana');

        // Tudo ou nada: nem o nome, nem os serviços, nem as horas mudaram.
        expect($this->ana->refresh()->name)->toBe('Ana')
            ->and($this->ana->active)->toBeTrue()
            ->and($this->ana->services()->count())->toBe(1)
            ->and($this->ana->workHours()->sole()->ends_at)->toBe('12:00');
        $this->get(route('panel.professionals.edit', $this->ana))->assertSee('Marina com Ana');
    })->with([
        'sai mais cedo' => [['days' => [2 => ['open' => '1', 'periods' => [['starts_at' => '09:00', 'ends_at' => '11:30']]]]]],
        'deixa de atender no dia' => [['days' => []]],
        'sai da equipe' => [['active' => null]],
    ]);

    it('não trava por atendimento cancelado, passado ou que já estava fora do expediente', function () {
        booked($this->ana, '2027-01-05 11:00', '2027-01-05 12:00', AppointmentStatus::Cancelled);
        booked($this->ana, '2026-12-22 11:00', '2026-12-22 12:00');
        booked($this->ana, '2027-01-05 18:00', '2027-01-05 19:00');

        $this->put(route('panel.professionals.update', $this->ana), [
            ...$this->form, 'days' => ($this->tuesday)(['09:00', '10:00']),
        ])->assertSessionHas('success');
    });

    it('recusa dados inválidos', function (array $change, string $field, string $message) {
        $this->post(route('panel.professionals.store'), [...$this->form, 'name' => 'Duda', ...$change])
            ->assertSessionHasErrors([$field => $message]);
        expect(Professional::count())->toBe(1);
    })->with(function () {
        $day = fn (array ...$periods) => ['days' => [2 => ['open' => '1', 'periods' => $periods]]];
        $hours = fn (?string $start, ?string $end) => ['starts_at' => $start, 'ends_at' => $end];

        return [
            'nome repetido' => [['name' => 'Ana'], 'name', 'Já existe alguém com esse nome na equipe.'],
            'serviço que não existe' => [['services' => [999]], 'services.0', 'Um dos serviços não existe mais. Confira a lista.'],
            'dia sem horas' => [$day($hours('', '')), 'days.2.periods.0.starts_at', 'Digite o começo e o fim de cada período.'],
            'segundo período pela metade' => [$day($hours('09:00', '12:00'), $hours('13:00', '')), 'days.2.periods.1.ends_at', 'Digite o começo e o fim de cada período.'],
            'hora invertida' => [$day($hours('12:00', '09:00')), 'days.2.periods', 'O fim precisa ser depois do começo.'],
            'períodos sobrepostos' => [$day($hours('09:00', '13:00'), $hours('12:00', '18:00')), 'days.2.periods', 'O segundo período começa depois que o primeiro termina.'],
        ];
    });

    it('mostra o erro no dia certo e guarda o que foi digitado', function () {
        $this->from(route('panel.professionals.create'))->followingRedirects()
            ->post(route('panel.professionals.store'), [
                ...$this->form, 'name' => 'Duda', 'days' => ($this->tuesday)(['17:45', '09:00']),
            ])
            ->assertSee('O fim precisa ser depois do começo.')
            ->assertSee('value="Duda"', false)
            ->assertSee('17:45');
    });
});

it('resume o expediente juntando os dias iguais e seguidos', function () {
    $this->ana->workHours()->delete();
    foreach ([1, 2, 3, 5, 6] as $weekday) {
        $this->ana->workHours()->create([
            'weekday' => $weekday, 'starts_at' => '09:00:00', 'ends_at' => $weekday === 6 ? '13:00:00' : '18:00:00',
        ]);
    }

    expect(Format::weekHours($this->ana->workHours()->get()))->toBe([
        'Segunda a quarta: 09:00 às 18:00', 'Sexta: 09:00 às 18:00', 'Sábado: 09:00 às 13:00',
    ]);
});

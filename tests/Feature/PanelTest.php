<?php

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\TimeOff;
use App\Models\User;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->withoutVite();
    // Terça-feira, dia de expediente dos testes.
    $this->travelTo(CarbonImmutable::parse('2026-12-29 10:00'));
    $this->cut = service('Corte', 60, 8000);
    $this->ana = professional('Ana', [$this->cut]);
    $this->user = User::create(['name' => 'Recepção', 'email' => 'recepcao@salao.test', 'password' => 'segredo-de-teste']);
});

function change(Appointment $appointment, AppointmentStatus $to): array
{
    return [
        'from' => $appointment->status->value,
        'to' => $to->value,
        'starts_at' => $appointment->starts_at->format('Y-m-d H:i:s'),
    ];
}

describe('login', function () {
    it('fecha o painel para quem não entrou', function (string $method, string $url) {
        $this->call($method, $url)->assertRedirect(route('panel.login'));
    })->with([
        ['GET', '/painel'],
        ['GET', '/painel/folgas'],
        ['POST', '/painel/folgas'],
        ['DELETE', '/painel/folgas/1'],
        ['PATCH', '/painel/agendamentos/qualquer'],
    ]);

    it('entra e sai', function () {
        $this->post(route('panel.login.store'), ['email' => 'recepcao@salao.test', 'password' => 'segredo-de-teste'])
            ->assertRedirect(route('panel.agenda'));
        $this->assertAuthenticatedAs($this->user);

        $this->post(route('panel.logout'))->assertRedirect(route('panel.login'));
        $this->assertGuest();
    });

    it('não diz se o errado foi o e-mail ou a senha', function (string $email) {
        $this->post(route('panel.login.store'), ['email' => $email, 'password' => 'errada'])
            ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
        $this->assertGuest();
    })->with(['recepcao@salao.test', 'ninguem@salao.test']);

    it('segura quem tenta senhas em sequência', function () {
        foreach (range(1, 10) as $time) {
            $this->post(route('panel.login.store'), ['email' => 'recepcao@salao.test', 'password' => 'errada']);
        }

        $this->post(route('panel.login.store'), ['email' => 'recepcao@salao.test', 'password' => 'segredo-de-teste'])
            ->assertTooManyRequests();
    });

    it('mostra o acesso de demonstração só no modo demonstração', function (bool $demo) {
        config(['demo.enabled' => $demo]);

        $page = $this->get(route('panel.login'))->assertOk();
        $demo ? $page->assertSee(config('demo.password')) : $page->assertDontSee(config('demo.password'));
    })->with([true, false]);
});

describe('agenda', function () {
    beforeEach(fn () => $this->actingAs($this->user));

    it('mostra o dia por profissional, com os cancelados à parte', function () {
        booked($this->ana, '2026-12-29 09:00', '2026-12-29 10:00')->services()
            ->attach($this->cut, ['price_cents' => 8000, 'duration_minutes' => 60]);
        booked($this->ana, '2026-12-29 11:00', '2026-12-29 12:00', AppointmentStatus::Pending);
        booked($this->ana, '2026-12-29 11:00', '2026-12-29 12:00', AppointmentStatus::Cancelled);

        $this->get(route('panel.agenda'))
            ->assertOk()
            ->assertSee('Terça-feira, 29 de dezembro')
            ->assertSee('2 atendimentos, 1 a confirmar.')
            ->assertSee('Corte')
            ->assertSee('Cancelados no dia');
    });

    it('abre dia sem expediente, e hoje quando a data é inválida', function () {
        $this->get(route('panel.agenda', ['dia' => '2026-12-28']))->assertSee('O salão não abre neste dia');
        $this->get(route('panel.agenda', ['dia' => 'ontem']))->assertOk()->assertSee('Terça-feira, 29 de dezembro');
        $this->get('/painel?dia[]=x')->assertOk()->assertSee('Terça-feira, 29 de dezembro');
    });

    it('esconde o meio do celular na demonstração', function () {
        booked($this->ana, '2026-12-29 09:00', '2026-12-29 10:00');

        config(['demo.enabled' => true]);
        $this->get(route('panel.agenda'))->assertSee('(11) *****-0000');

        config(['demo.enabled' => false]);
        $this->get(route('panel.agenda'))->assertSee('(11) 00000-0000');
    });

    it('não faz mais consultas quando há mais atendimentos', function () {
        booked($this->ana, '2026-12-29 09:00', '2026-12-29 09:30');
        $this->get(route('panel.agenda'));
        $count = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('panel.agenda'))->assertOk();

            return count(DB::getQueryLog());
        };

        $before = $count();
        booked($this->ana, '2026-12-29 09:30', '2026-12-29 10:00');
        booked($this->ana, '2026-12-29 10:00', '2026-12-29 10:30');

        expect($count())->toBe($before);
    });

    it('muda a situação só pelos caminhos permitidos', function (
        AppointmentStatus $from,
        AppointmentStatus $to,
        string $start,
        bool $allowed,
    ) {
        $startsAt = CarbonImmutable::parse($start);
        $appointment = booked($this->ana, $start, $startsAt->addHour()->toDateTimeString(), $from);

        $this->patch(route('panel.appointments.update', $appointment), change($appointment, $to))
            ->assertRedirect(route('panel.agenda', ['dia' => '2026-12-29']).'#agendamento-'.$appointment->id)
            ->assertSessionHas($allowed ? 'success' : 'error');

        expect($appointment->refresh()->status)->toBe($allowed ? $to : $from);
    })->with([
        'confirmar' => [AppointmentStatus::Pending, AppointmentStatus::Confirmed, '2026-12-29 11:00', true],
        'cancelar' => [AppointmentStatus::Confirmed, AppointmentStatus::Cancelled, '2026-12-29 11:00', true],
        'atendido' => [AppointmentStatus::Confirmed, AppointmentStatus::Completed, '2026-12-29 09:00', true],
        'falta' => [AppointmentStatus::Confirmed, AppointmentStatus::NoShow, '2026-12-29 09:00', true],
        'corrigir falta' => [AppointmentStatus::NoShow, AppointmentStatus::Completed, '2026-12-29 09:00', true],
        'atendido antes da hora' => [AppointmentStatus::Confirmed, AppointmentStatus::Completed, '2026-12-29 11:00', false],
        'falta antes da hora' => [AppointmentStatus::Pending, AppointmentStatus::NoShow, '2026-12-29 11:00', false],
        'reabrir cancelado' => [AppointmentStatus::Cancelled, AppointmentStatus::Confirmed, '2026-12-29 11:00', false],
    ]);

    it('não confirma um horário que a cliente mudou com o painel aberto', function () {
        $appointment = booked($this->ana, '2026-12-29 11:00', '2026-12-29 12:00', AppointmentStatus::Pending);
        $screen = change($appointment, AppointmentStatus::Confirmed);
        $appointment->update(['starts_at' => '2027-01-05 09:00', 'ends_at' => '2027-01-05 10:00']);

        $this->patch(route('panel.appointments.update', $appointment), $screen)->assertSessionHas('error');

        expect($appointment->refresh()->status)->toBe(AppointmentStatus::Pending);
    });
});

describe('folgas', function () {
    beforeEach(function () {
        $this->actingAs($this->user);
        $this->bia = professional('Bia', [$this->cut]);
        $this->form = [
            'professional_id' => $this->ana->id,
            'starts_on' => '2027-01-05',
            'ends_on' => '2027-01-05',
            'all_day' => '1',
            'reason' => 'Médico',
        ];
        $this->slots = fn () => $this->getJson(route('booking.slots', [
            'date' => '2027-01-05', 'services' => [$this->cut->id], 'professional_id' => $this->ana->id,
        ]))->json('slots');
    });

    it('fecha o dia para a cliente e abre de novo ao remover', function () {
        $this->post(route('panel.time-off.store'), $this->form)->assertSessionHas('success');

        expect(($this->slots)())->toBe([]);
        $this->get(route('panel.time-off.index'))->assertSee('Médico')->assertSee('terça-feira, 5 de janeiro');
        $this->get(route('panel.agenda', ['dia' => '2027-01-05']))->assertSee('Médico');

        $this->delete(route('panel.time-off.destroy', TimeOff::sole()))->assertSessionHas('success');
        expect(($this->slots)())->not->toBe([]);
    });

    it('fecha só uma parte do dia', function () {
        $this->post(route('panel.time-off.store'), [
            ...$this->form, 'all_day' => null, 'starts_time' => '09:00', 'ends_time' => '10:45',
        ])->assertSessionHas('success');

        expect(($this->slots)())->toBe(['10:45', '11:00'])
            ->and(TimeOff::sole()->period())->toBe('terça-feira, 5 de janeiro, das 09:00 às 10:45');
    });

    it('vale para a equipe toda quando ninguém é escolhido', function () {
        $this->post(route('panel.time-off.store'), [...$this->form, 'professional_id' => '', 'ends_on' => '2027-01-08']);

        expect(TimeOff::pluck('professional_id')->all())->toBe([$this->ana->id, $this->bia->id])
            ->and(TimeOff::first()->period())->toBe('05/01 a 08/01');
    });

    it('não passa por cima de quem já marcou', function () {
        booked($this->bia, '2027-01-05 09:00', '2027-01-05 10:00');

        $this->post(route('panel.time-off.store'), [...$this->form, 'professional_id' => ''])
            ->assertSessionHas('conflicts', fn (array $conflicts) => $conflicts[0]['text'] === '05/01, 09:00: Marina com Bia');
        expect(TimeOff::count())->toBe(0);
        $this->get(route('panel.time-off.index'))->assertSee('Marina com Bia');

        // Só a Ana não tem ninguém marcado.
        $this->post(route('panel.time-off.store'), $this->form)->assertSessionHas('success');
    });

    it('recusa período inválido', function (array $change, string $field) {
        $this->post(route('panel.time-off.store'), [...$this->form, ...$change])->assertSessionHasErrors($field);
        expect(TimeOff::count())->toBe(0);
    })->with([
        'no passado' => [['starts_on' => '2026-12-01'], 'starts_on'],
        'termina antes' => [['ends_on' => '2027-01-04'], 'ends_on'],
        'sem hora' => [['all_day' => null], 'starts_time'],
        'hora invertida' => [['all_day' => null, 'starts_time' => '11:00', 'ends_time' => '10:00'], 'ends_time'],
        'profissional que não existe' => [['professional_id' => 999], 'professional_id'],
    ]);
});

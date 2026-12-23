<?php

use App\Actions\RescheduleAppointment;
use App\Enums\AppointmentStatus;
use App\Exceptions\SlotUnavailable;
use App\Models\Appointment;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo(CarbonImmutable::parse('2026-12-28 10:00'));
    $this->cut = service('Corte', 60, 8000);
    $this->ana = professional('Ana', [$this->cut], [['09:00', '12:00']]);
    $this->form = [
        'services' => [$this->cut->id],
        'professional_id' => '',
        'starts_at' => '2026-12-29 09:00',
        'client_name' => 'Marina',
        'client_phone' => '(11) 90000-0000',
    ];
});

it('mostra serviços e só os dias em que o salão abre', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Corte')
        ->assertSee('terça-feira, 29 de dezembro')
        ->assertDontSee('quarta-feira, 30 de dezembro');
});

it('devolve os horários livres do dia', function () {
    booked($this->ana, '2026-12-29 09:00', '2026-12-29 10:00');

    $this->getJson(route('booking.slots', ['date' => '2026-12-29', 'services' => [$this->cut->id]]))
        ->assertOk()
        ->assertExactJson(['slots' => ['10:00', '10:15', '10:30', '10:45', '11:00']]);
});

it('marca e leva para a página do agendamento', function () {
    $response = $this->post(route('booking.store'), $this->form);
    $appointment = Appointment::sole();

    $response->assertRedirect(route('appointments.show', $appointment));
    expect($appointment->client_phone)->toBe('11900000000');

    $this->get(route('appointments.show', $appointment))
        ->assertOk()
        ->assertSee('Terça-feira, 29 de dezembro, às 09:00')
        ->assertSee('R$ 80')
        ->assertSee('noindex');
});

it('deixa marcar depois de olhar muitos horários, mas segura envio em massa', function () {
    foreach (range(1, 15) as $time) {
        $this->getJson(route('booking.slots', ['date' => '2026-12-29', 'services' => [$this->cut->id]]))->assertOk();
    }

    $this->post(route('booking.store'), $this->form)->assertSessionHasNoErrors()->assertRedirect();

    foreach (range(1, 9) as $time) {
        $this->post(route('booking.store'), $this->form)->assertRedirect();
    }
    $this->post(route('booking.store'), $this->form)->assertTooManyRequests();
});

it('avisa quando o horário foi ocupado e guarda o que já foi preenchido', function () {
    booked($this->ana, '2026-12-29 09:00', '2026-12-29 10:00');

    $this->from('/')->post(route('booking.store'), $this->form)
        ->assertRedirect('/')
        ->assertSessionHasErrors(['starts_at' => 'Esse horário acabou de ser ocupado. Escolha outro.'])
        ->assertSessionHasInput('client_name', 'Marina');

    $this->get('/')->assertSee('Esse horário acabou de ser ocupado.');
});

it('explica em português o que falta', function (array $change, string $field, string $message) {
    $this->post(route('booking.store'), [...$this->form, ...$change])
        ->assertSessionHasErrors([$field => $message]);

    expect(Appointment::count())->toBe(0);
})->with([
    'sem serviço' => [['services' => []], 'services', 'Escolha pelo menos um serviço da lista.'],
    'serviço que não existe' => [['services' => [999]], 'services.0', 'Um dos serviços não está mais disponível. Confira a lista.'],
    'sem horário' => [['starts_at' => ''], 'starts_at', 'Escolha um dia e um horário.'],
    'data longe demais' => [['starts_at' => '2027-03-02 09:00'], 'starts_at', 'Escolha um dia e um horário.'],
    'sem nome' => [['client_name' => ''], 'client_name', 'Digite o seu nome, com 2 a 80 letras.'],
    'celular curto' => [['client_phone' => '9999'], 'client_phone', 'Digite o celular com DDD, por exemplo (11) 90000-0000.'],
]);

it('não abre agendamento pelo id nem por token errado', function () {
    $appointment = booked($this->ana, '2026-12-29 09:00', '2026-12-29 10:00');

    $this->get('/agendamento/'.$appointment->id)->assertNotFound();
    $this->get('/agendamento/'.str_repeat('x', 40))->assertNotFound();
});

it('remarca para perto do próprio horário, que conta como livre', function () {
    $appointment = booked($this->ana, '2026-12-29 09:00', '2026-12-29 10:00');

    $this->getJson(route('appointments.slots', [$appointment, 'date' => '2026-12-29']))
        ->assertJsonPath('slots.0', '09:15');

    $this->patch(route('appointments.update', $appointment), ['starts_at' => '2026-12-29 09:30'])
        ->assertRedirect(route('appointments.show', $appointment))
        ->assertSessionHas('success');

    $appointment->refresh();
    expect($appointment->starts_at->format('H:i'))->toBe('09:30')
        ->and($appointment->ends_at->format('H:i'))->toBe('10:30')
        ->and($appointment->status)->toBe(AppointmentStatus::Pending);
});

it('não remarca por cima de outra pessoa', function () {
    $appointment = booked($this->ana, '2026-12-29 09:00', '2026-12-29 10:00');
    booked($this->ana, '2026-12-29 11:00', '2026-12-29 12:00');

    expect(fn () => app(RescheduleAppointment::class)->handle($appointment, CarbonImmutable::parse('2026-12-29 10:30')))
        ->toThrow(SlotUnavailable::class);
    expect($appointment->refresh()->starts_at->format('H:i'))->toBe('09:00');
});

it('cancela e libera o horário', function () {
    $appointment = booked($this->ana, '2026-12-29 09:00', '2026-12-29 10:00');

    $this->delete(route('appointments.destroy', $appointment))->assertSessionHas('success');

    expect($appointment->refresh()->status)->toBe(AppointmentStatus::Cancelled);
    $this->get(route('appointments.show', $appointment))->assertSee('Agendamento cancelado')->assertDontSee('Remarcar');
    $this->post(route('booking.store'), $this->form)->assertSessionHasNoErrors();
});

it('não muda agendamento encerrado ou que já começou', function (AppointmentStatus $status, string $now) {
    $appointment = booked($this->ana, '2026-12-29 09:00', '2026-12-29 10:00', $status);
    $this->travelTo(CarbonImmutable::parse($now));

    $this->patch(route('appointments.update', $appointment), ['starts_at' => '2027-01-05 09:00'])->assertSessionHas('error');
    $this->delete(route('appointments.destroy', $appointment))->assertSessionHas('error');

    expect($appointment->refresh()->status)->toBe($status)
        ->and($appointment->starts_at->format('Y-m-d H:i'))->toBe('2026-12-29 09:00');
})->with([
    'cancelado' => [AppointmentStatus::Cancelled, '2026-12-28 10:00'],
    'atendido' => [AppointmentStatus::Completed, '2026-12-28 10:00'],
    'já começou' => [AppointmentStatus::Confirmed, '2026-12-29 09:10'],
]);

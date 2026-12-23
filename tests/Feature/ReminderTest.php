<?php

use App\Contracts\MessageChannel;
use App\Enums\AppointmentStatus;
use App\Jobs\SendMessage;
use App\Models\Message;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Queue;

/** Guarda o que seria enviado, ou falha, como faria um serviço fora do ar. */
class FakeChannel implements MessageChannel
{
    /** @var list<array{string, string}> */
    public array $sent = [];

    public bool $down = false;

    public function send(string $phone, string $body): void
    {
        if ($this->down) {
            throw new RuntimeException('Serviço fora do ar.');
        }

        $this->sent[] = [$phone, $body];
    }
}

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo(CarbonImmutable::parse('2026-12-28 10:00'));
    $this->channel = new FakeChannel;
    $this->app->instance(MessageChannel::class, $this->channel);

    $this->cut = service('Corte', 60, 8000);
    $this->ana = professional('Ana', [$this->cut]);
    $this->tomorrow = booked($this->ana, '2026-12-29 09:00', '2026-12-29 10:00');
    $this->tomorrow->services()->attach($this->cut, ['price_cents' => 8000, 'duration_minutes' => 60]);
});

it('avisa quem tem horário confirmado amanhã', function () {
    $this->artisan('reminders:send')->assertSuccessful();

    expect($this->channel->sent)->toBe([[
        '11000000000',
        'Oi, Marina! Lembrete do '.config('app.name').': terça-feira, 29 de dezembro, às 09:00, Corte com Ana. '
            .'Para remarcar ou cancelar: '.route('appointments.show', $this->tomorrow),
    ]])->and(Message::sole()->sent_at)->not->toBeNull();
});

it('não avisa os outros', function (string $day, AppointmentStatus $status) {
    $this->tomorrow->delete();
    booked($this->ana, "{$day} 09:00", "{$day} 10:00", $status);

    $this->artisan('reminders:send');

    expect($this->channel->sent)->toBe([]);
})->with([
    'hoje' => ['2026-12-28', AppointmentStatus::Confirmed],
    'depois de amanhã' => ['2026-12-30', AppointmentStatus::Confirmed],
    'a confirmar' => ['2026-12-29', AppointmentStatus::Pending],
    'cancelado' => ['2026-12-29', AppointmentStatus::Cancelled],
]);

it('manda uma vez só, mesmo rodando de novo', function () {
    $this->artisan('reminders:send');
    $this->artisan('reminders:send');
    // O mesmo job duas vezes na fila também não repete.
    SendMessage::dispatch(Message::sole());

    expect($this->channel->sent)->toHaveCount(1);
});

it('não manda se a cliente mudou de ideia com o lembrete na fila', function (array $change) {
    Queue::fake();
    $this->artisan('reminders:send');
    Queue::assertPushed(SendMessage::class, 1);
    $this->tomorrow->update($change);

    (new SendMessage(Message::sole()))->handle($this->channel);

    expect($this->channel->sent)->toBe([])->and(Message::count())->toBe(0);
})->with([
    'cancelou' => [['status' => AppointmentStatus::Cancelled]],
    'remarcou' => [['starts_at' => '2027-01-05 09:00', 'ends_at' => '2027-01-05 10:00']],
]);

it('avisa de novo quem remarcou, na véspera do horário novo', function () {
    $this->artisan('reminders:send');
    $this->tomorrow->update(['starts_at' => '2027-01-05 09:00', 'ends_at' => '2027-01-05 10:00']);

    $this->travelTo(CarbonImmutable::parse('2027-01-04 10:00'));
    $this->artisan('reminders:send');

    expect($this->channel->sent)->toHaveCount(2)
        ->and($this->channel->sent[1][1])->toContain('terça-feira, 5 de janeiro');
});

it('marca como não enviada quando o serviço falha, e tenta de novo depois', function () {
    $this->channel->down = true;
    expect(fn () => $this->artisan('reminders:send')->run())->toThrow(RuntimeException::class);
    expect(Message::sole()->failed_at)->not->toBeNull()
        ->and(Message::sole()->sent_at)->toBeNull();

    $this->channel->down = false;
    $this->artisan('reminders:send');

    expect(Message::sole()->sent_at)->not->toBeNull()
        ->and(Message::sole()->failed_at)->toBeNull();
});

it('mostra e dispara pelo painel', function () {
    $this->get(route('panel.messages.index'))->assertRedirect(route('panel.login'));
    $this->post(route('panel.messages.reminders'))->assertRedirect(route('panel.login'));

    $this->actingAs(User::create(['name' => 'Recepção', 'email' => 'recepcao@salao.test', 'password' => 'segredo-de-teste']));
    $this->get(route('panel.messages.index'))->assertOk()->assertSee('Nenhuma mensagem ainda.');

    $this->post(route('panel.messages.reminders'))->assertSessionHas('success', '1 lembrete na fila.');
    $this->get(route('panel.messages.index'))->assertSee('Oi, Marina!')->assertSee('Enviada');
    $this->post(route('panel.messages.reminders'))
        ->assertSessionHas('success', 'Ninguém para avisar: todos os confirmados de amanhã já receberam.');
});

it('roda todo dia às 10h', function () {
    $this->artisan('schedule:list')->expectsOutputToContain('reminders:send');
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains((string) $event->command, 'reminders:send'));

    expect($event->expression)->toBe('0 10 * * *');
});

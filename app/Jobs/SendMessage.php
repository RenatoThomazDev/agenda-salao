<?php

namespace App\Jobs;

use App\Contracts\MessageChannel;
use App\Enums\AppointmentStatus;
use App\Models\Message;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

class SendMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    /** @var list<int> segundos entre as tentativas: dá tempo de um serviço externo voltar */
    public array $backoff = [10, 60, 300];

    /** A demonstração apaga tudo de hora em hora, e pode haver job na fila de uma mensagem que não existe mais. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Message $message) {}

    /** @return list<object> */
    public function middleware(): array
    {
        // O mesmo lembrete pode entrar duas vezes na fila (o comando e o botão do painel). Um por vez, o segundo já
        // encontra sent_at preenchido.
        return [(new WithoutOverlapping((string) $this->message->id))->releaseAfter(10)->expireAfter(120)];
    }

    public function handle(MessageChannel $channel): void
    {
        // Relido aqui: entre entrar na fila e sair dela, a cliente pode ter remarcado ou cancelado.
        $message = $this->message->fresh('appointment');

        if ($message === null || $message->sent_at !== null) {
            return;
        }

        $appointment = $message->appointment;
        $stillValid = $appointment->status === AppointmentStatus::Confirmed
            && $appointment->starts_at->equalTo($message->appointment_starts_at)
            && $appointment->starts_at->isFuture();

        if (! $stillValid) {
            $message->delete();

            return;
        }

        $channel->send($appointment->client_phone, $message->body);
        $message->update(['sent_at' => now()]);
    }

    /** Depois da última tentativa: aparece como não enviada no painel. */
    public function failed(?Throwable $exception): void
    {
        $this->message->newQuery()->whereKey($this->message->id)->whereNull('sent_at')->update(['failed_at' => now()]);
    }
}

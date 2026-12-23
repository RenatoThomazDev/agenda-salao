<?php

namespace App\Console\Commands;

use App\Actions\QueueReminders;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'reminders:send';

    protected $description = 'Põe na fila o lembrete de quem tem horário confirmado amanhã';

    public function handle(QueueReminders $reminders): int
    {
        $this->info("Lembretes na fila: {$reminders->handle()}.");

        return self::SUCCESS;
    }
}

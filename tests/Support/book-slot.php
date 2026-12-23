<?php

/*
 * Uma cliente tentando marcar, num processo só dela. Usado por BookingRaceTest.
 * php tests/Support/book-slot.php <serviço> <profissional> <horário> <instante da largada>
 */

use App\Actions\BookAppointment;
use App\Exceptions\SlotUnavailable;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $serviceId, $professionalId, $startsAt, $go] = $argv;

$book = $app->make(BookAppointment::class);

// Todas esperam o mesmo instante, para as tentativas caírem juntas.
time_sleep_until((float) $go);

try {
    $book->handle([(int) $serviceId], (int) $professionalId, CarbonImmutable::parse($startsAt), 'Cliente', '11000000000');
    echo 'marcou';
} catch (SlotUnavailable) {
    echo 'ocupado';
}

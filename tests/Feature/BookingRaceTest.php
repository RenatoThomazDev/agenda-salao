<?php

use App\Models\Appointment;
use Carbon\CarbonImmutable;
use Illuminate\Process\Pool;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

/*
 * Disputa de verdade: seis processos pedem o mesmo horário no mesmo instante. Precisa de um banco em arquivo, porque
 * o SQLite em memória dos outros testes não é visto por outro processo.
 */
it('deixa só uma pessoa marcar quando várias disputam o mesmo horário', function () {
    $file = tempnam(sys_get_temp_dir(), 'agenda');
    $default = DB::getDefaultConnection();
    config(['database.connections.race' => [...config('database.connections.sqlite'), 'database' => $file]]);

    try {
        Artisan::call('migrate', ['--database' => 'race', '--force' => true]);
        DB::setDefaultConnection('race');

        $cut = service('Corte', 60);
        $ana = professional('Ana', [$cut]);
        $slot = CarbonImmutable::today()->next(CarbonImmutable::TUESDAY)->setTime(9, 0);
        $go = microtime(true) + 1.5;

        $results = Process::pool(function (Pool $pool) use ($cut, $ana, $slot, $go, $file) {
            foreach (range(1, 6) as $client) {
                $pool->path(base_path())->env(['DB_DATABASE' => $file])->command([
                    PHP_BINARY, 'tests/Support/book-slot.php', $cut->id, $ana->id, $slot->toDateTimeString(), $go,
                ]);
            }
        })->start()->wait();

        $outputs = $results->collect()->map(fn ($result) => trim($result->output()))->sort()->values()->all();

        expect($outputs)->toBe(['marcou', ...array_fill(0, 5, 'ocupado')])
            ->and(Appointment::count())->toBe(1);
    } finally {
        DB::setDefaultConnection($default);
        DB::purge('race');
        array_map('unlink', glob($file.'*'));
    }
});

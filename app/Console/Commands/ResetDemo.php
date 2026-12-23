<?php

namespace App\Console\Commands;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ResetDemo extends Command
{
    protected $signature = 'demo:reset';

    protected $description = 'Apaga tudo e recria os dados fictícios (só com DEMO_MODE=true)';

    /**
     * Das tabelas que dependem para as de que elas dependem. O usuário fica: apagá-lo derrubaria quem está no painel.
     */
    private const TABLES = [
        'messages', 'appointment_service', 'appointments', 'time_off', 'work_hours', 'professional_service',
        'professionals', 'services',
    ];

    public function handle(): int
    {
        if (! config('demo.enabled')) {
            $this->error('DEMO_MODE está desligado: nada foi apagado.');

            return self::FAILURE;
        }

        // Não usa migrate:fresh: no SQLite ele esvazia o arquivo com o site e a fila ainda conectados, e o banco
        // trava. Aqui, quem está navegando vê os dados antigos até os novos entrarem, todos de uma vez.
        DB::transaction(function () {
            foreach (self::TABLES as $table) {
                DB::table($table)->delete();
            }

            app(DatabaseSeeder::class)->run();
        });

        $this->info('Dados da demonstração recriados.');

        return self::SUCCESS;
    }
}

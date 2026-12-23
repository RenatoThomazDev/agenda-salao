<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            // Vai no link que a cliente recebe para ver, remarcar ou cancelar sem senha.
            $table->string('token', 40)->unique();
            $table->foreignId('professional_id')->constrained()->restrictOnDelete();
            $table->string('client_name');
            $table->string('client_phone', 20);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 20);
            $table->timestamps();

            $table->index(['professional_id', 'starts_at']);
        });

        // Preço e duração são copiados na marcação: mudar o serviço depois não altera o que foi combinado.
        Schema::create('appointment_service', function (Blueprint $table) {
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('price_cents');
            $table->unsignedSmallInteger('duration_minutes');
            $table->primary(['appointment_id', 'service_id']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            // O horário de que a mensagem fala. Quem remarca recebe outro lembrete, para o horário novo.
            $table->dateTime('appointment_starts_at');
            $table->text('body');
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('failed_at')->nullable();
            $table->timestamps();

            // Uma mensagem de cada tipo por horário, mesmo que o comando rode duas vezes.
            $table->unique(['appointment_id', 'type', 'appointment_starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('appointment_service');
        Schema::dropIfExists('appointments');
    }
};

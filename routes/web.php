<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\Panel\AgendaController;
use App\Http\Controllers\Panel\LoginController;
use App\Http\Controllers\Panel\MessageController;
use App\Http\Controllers\Panel\ProfessionalController;
use App\Http\Controllers\Panel\ServiceController;
use App\Http\Controllers\Panel\TimeOffController;
use Illuminate\Support\Facades\Route;

Route::controller(BookingController::class)->name('booking.')->group(function () {
    Route::get('/', 'create')->name('create');
    Route::get('/horarios', 'slots')->middleware('throttle:slots')->name('slots');
    Route::post('/agendamentos', 'store')->middleware('throttle:changes')->name('store');
});

Route::controller(AppointmentController::class)->prefix('/agendamento/{appointment}')->name('appointments.')->group(function () {
    Route::get('/', 'show')->name('show');
    Route::get('/horarios', 'slots')->middleware('throttle:slots')->name('slots');
    Route::patch('/', 'update')->middleware('throttle:changes')->name('update');
    Route::delete('/', 'destroy')->middleware('throttle:changes')->name('destroy');
});

Route::prefix('/painel')->name('panel.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/entrar', [LoginController::class, 'create'])->name('login');
        Route::post('/entrar', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
    });

    Route::middleware(['auth', 'throttle:panel'])->group(function () {
        Route::post('/sair', [LoginController::class, 'destroy'])->name('logout');
        Route::get('/', [AgendaController::class, 'show'])->name('agenda');
        Route::patch('/agendamentos/{appointment}', [AgendaController::class, 'update'])->name('appointments.update');
        Route::get('/folgas', [TimeOffController::class, 'index'])->name('time-off.index');
        Route::post('/folgas', [TimeOffController::class, 'store'])->name('time-off.store');
        Route::delete('/folgas/{timeOff}', [TimeOffController::class, 'destroy'])->name('time-off.destroy');
        Route::controller(ServiceController::class)->prefix('/servicos')->name('services.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/novo', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{service}', 'edit')->name('edit');
            Route::put('/{service}', 'update')->name('update');
        });
        Route::controller(ProfessionalController::class)->prefix('/equipe')->name('professionals.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/nova-pessoa', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{professional}', 'edit')->name('edit');
            Route::put('/{professional}', 'update')->name('update');
        });
        Route::get('/mensagens', [MessageController::class, 'index'])->name('messages.index');
        Route::post('/mensagens/lembretes', [MessageController::class, 'store'])->name('messages.reminders');
    });
});

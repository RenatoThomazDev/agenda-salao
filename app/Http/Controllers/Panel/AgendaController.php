<?php

namespace App\Http\Controllers\Panel;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeStatusRequest;
use App\Models\Appointment;
use App\Services\Agenda;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class AgendaController extends Controller
{
    public function show(Request $request, Agenda $agenda): View
    {
        // Endereço com data errada abre o dia de hoje, em vez de dar erro.
        $valid = Validator::make($request->query(), ['dia' => ['required', 'date_format:Y-m-d']])->passes();
        $day = $valid ? CarbonImmutable::parse($request->query('dia')) : CarbonImmutable::today();

        return view('panel.agenda', [
            'day' => $day,
            'week' => $agenda->week($day),
            ...$agenda->day($day),
        ]);
    }

    public function update(ChangeStatusRequest $request, Appointment $appointment): RedirectResponse
    {
        $to = $request->enum('to', AppointmentStatus::class);
        $startsAt = CarbonImmutable::parse($request->validated('starts_at'));

        $changed = $appointment->changeStatus($request->enum('from', AppointmentStatus::class), $to, $startsAt);

        // Volta para o dia que estava na tela, na altura do agendamento.
        return redirect()
            ->to(route('panel.agenda', ['dia' => $startsAt->toDateString()]).'#agendamento-'.$appointment->id)
            ->with($changed ? 'success' : 'error', $changed
                ? "{$appointment->client_name}: {$to->label()}."
                : 'Esse agendamento mudou enquanto a tela estava aberta. Confira como ele está agora.');
    }
}

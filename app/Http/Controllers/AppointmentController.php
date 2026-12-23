<?php

namespace App\Http\Controllers;

use App\Actions\RescheduleAppointment;
use App\Exceptions\SlotUnavailable;
use App\Models\Appointment;
use App\Services\Availability;
use App\Services\BookingCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** O agendamento visto pela cliente. Quem tem o link (token de 40 caracteres) pode ver, remarcar e cancelar. */
class AppointmentController extends Controller
{
    private const CLOSED = 'Este agendamento não pode mais ser alterado.';

    public function show(Appointment $appointment, BookingCalendar $calendar): View
    {
        $appointment->load('professional', 'services');

        return view('appointments.show', [
            'appointment' => $appointment,
            'days' => $appointment->canBeChanged() ? $calendar->openDays($appointment->professional) : collect(),
        ]);
    }

    public function slots(
        Request $request,
        Appointment $appointment,
        Availability $availability,
        BookingCalendar $calendar,
    ): JsonResponse {
        $data = $request->validate(['date' => [
            'required', 'date_format:Y-m-d', 'after_or_equal:today',
            'before_or_equal:'.$calendar->lastDay()->toDateString(),
        ]]);

        abort_unless($appointment->canBeChanged(), 409, self::CLOSED);

        return response()->json([
            'slots' => $availability
                ->slotsToReschedule($appointment, CarbonImmutable::parse($data['date']))
                ->map(fn (CarbonImmutable $slot) => $slot->format('H:i')),
        ]);
    }

    public function update(
        Request $request,
        Appointment $appointment,
        RescheduleAppointment $reschedule,
        BookingCalendar $calendar,
    ): RedirectResponse {
        $data = $request->validate(
            ['starts_at' => [
                'required', 'date_format:Y-m-d H:i', 'before:'.$calendar->lastDay()->addDay()->toDateString(),
            ]],
            ['starts_at.*' => 'Escolha um dia e um horário.'],
        );

        try {
            $changed = $reschedule->handle($appointment, CarbonImmutable::parse($data['starts_at']));
        } catch (SlotUnavailable $exception) {
            return back()->withInput()->withErrors(['starts_at' => $exception->getMessage()]);
        }

        return $this->backTo($appointment, $changed, 'Horário remarcado. O salão vai confirmar de novo.');
    }

    public function destroy(Appointment $appointment): RedirectResponse
    {
        return $this->backTo($appointment, $appointment->cancel(), 'Agendamento cancelado.');
    }

    private function backTo(Appointment $appointment, bool $changed, string $success): RedirectResponse
    {
        return redirect()->route('appointments.show', $appointment)
            ->with($changed ? 'success' : 'error', $changed ? $success : self::CLOSED);
    }
}

<?php

namespace App\Http\Controllers;

use App\Actions\BookAppointment;
use App\Exceptions\SlotUnavailable;
use App\Http\Requests\SlotsRequest;
use App\Http\Requests\StoreAppointmentRequest;
use App\Models\Professional;
use App\Models\Service;
use App\Services\Availability;
use App\Services\BookingCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function create(BookingCalendar $calendar): View
    {
        // Só o que dá para marcar: serviço que ninguém faz, ou pessoa sem expediente, levaria a uma lista vazia.
        $bookable = fn ($query) => $query->bookable();
        $professionals = Professional::query()->bookable()->orderBy('name')->get();
        $services = Service::query()->where('active', true)->whereHas('professionals', $bookable)
            ->with(['professionals' => $bookable])->orderBy('id')->get();

        return view('booking.create', [
            'groups' => $services->groupBy('category'),
            'professionals' => $professionals,
            'days' => $calendar->openDays(),
            // O que a tela precisa para somar a comanda e saber quem faz cada serviço.
            'catalog' => $services->map(fn (Service $service) => [
                'id' => $service->id,
                'name' => $service->name,
                'minutes' => $service->duration_minutes,
                'cents' => $service->price_cents,
                'from' => $service->price_is_minimum,
                'professionals' => $service->professionals->pluck('id'),
            ])->values(),
        ]);
    }

    public function slots(SlotsRequest $request, Availability $availability): JsonResponse
    {
        $services = Service::query()->whereKey($request->validated('services'))->get();
        $professional = Professional::query()->find($request->validated('professional_id'));

        return response()->json([
            'slots' => $availability
                ->slots($services, CarbonImmutable::parse($request->validated('date')), $professional)
                ->map(fn (CarbonImmutable $slot) => $slot->format('H:i')),
        ]);
    }

    public function store(StoreAppointmentRequest $request, BookAppointment $book): RedirectResponse
    {
        $professionalId = $request->validated('professional_id');

        try {
            $appointment = $book->handle(
                array_map(intval(...), $request->validated('services')),
                $professionalId === null ? null : (int) $professionalId,
                CarbonImmutable::parse($request->validated('starts_at')),
                $request->validated('client_name'),
                $request->validated('client_phone'),
            );
        } catch (SlotUnavailable $exception) {
            return back()->withInput()->withErrors(['starts_at' => $exception->getMessage()]);
        }

        return redirect()->route('appointments.show', $appointment)->with('success', 'Pedido enviado ao salão.');
    }
}

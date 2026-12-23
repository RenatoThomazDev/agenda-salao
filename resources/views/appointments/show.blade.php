@use('App\Enums\AppointmentStatus')
@use('App\Support\Format')

<x-layout title="Seu agendamento" private>
    <div class="mx-auto max-w-2xl">
        @if (session('success'))
            <p class="bg-ok-soft border-ok mb-6 rounded-lg border-l-4 px-4 py-3" role="status">{{ session('success') }}</p>
        @elseif (session('error'))
            <p class="bg-err-soft border-err mb-6 rounded-lg border-l-4 px-4 py-3" role="alert">{{ session('error') }}</p>
        @endif

        <h1 class="text-3xl sm:text-4xl">
            @if ($appointment->status === AppointmentStatus::Cancelled)
                Agendamento cancelado
            @else
                {{ Str::ucfirst(Format::day($appointment->starts_at)) }}, às {{ $appointment->starts_at->format('H:i') }}
            @endif
        </h1>
        <p class="text-ink-2 mt-3 text-lg">
            @switch($appointment->status)
                @case(AppointmentStatus::Pending) {{ $appointment->client_name }}, o salão ainda vai confirmar o seu horário. @break
                @case(AppointmentStatus::Confirmed) {{ $appointment->client_name }}, o seu horário está confirmado. @break
                @case(AppointmentStatus::Completed) Obrigado pela visita, {{ $appointment->client_name }}. @break
                @case(AppointmentStatus::NoShow) Sentimos a sua falta, {{ $appointment->client_name }}. @break
                @case(AppointmentStatus::Cancelled) O horário de {{ Format::day($appointment->starts_at) }} voltou a ficar livre. @break
            @endswitch
        </p>

        <section class="ticket mt-8" aria-labelledby="ticket-title">
            <h2 class="text-xl" id="ticket-title">Comanda</h2>
            <dl class="mt-4 grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 [&_dd]:text-right [&_dd]:font-semibold [&_dt]:text-ink-2">
                <dt>Situação</dt><dd>{{ $appointment->status->label() }}</dd>
                <dt>Profissional</dt><dd>{{ $appointment->professional->name }}</dd>
                <dt>Horário</dt><dd>{{ $appointment->starts_at->format('H:i') }} às {{ $appointment->ends_at->format('H:i') }}</dd>
            </dl>
            <ul class="border-line-2 mt-4 grid gap-2 border-t border-dashed pt-4">
                @foreach ($appointment->services as $service)
                    <li class="flex justify-between gap-4">
                        <span>{{ $service->name }} <small class="text-ink-2 text-sm">{{ Format::duration($service->pivot->duration_minutes) }}</small></span>
                        <span class="font-semibold whitespace-nowrap">{{ Format::money($service->pivot->price_cents) }}</span>
                    </li>
                @endforeach
            </ul>
            <p class="border-line-2 font-display mt-4 flex justify-between gap-4 border-t border-dashed pt-4 text-lg font-bold">
                <span>Total</span>
                <span>{{ $appointment->services->contains('price_is_minimum', true) ? 'a partir de ' : '' }}{{ Format::money($appointment->services->sum('pivot.price_cents')) }}</span>
            </p>
        </section>

        @if ($appointment->canBeChanged())
            <p class="text-ink-2 mt-4">Guarde o endereço desta página: é por ele que você remarca ou cancela, sem senha.</p>

            <div class="mt-6" x-data="rescheduleForm({{ Js::from([
                'days' => $days,
                'url' => route('appointments.slots', $appointment),
                'startsAt' => old('starts_at'),
                'open' => $errors->has('starts_at'),
            ]) }})">
                <div class="flex flex-wrap gap-3">
                    <button class="btn btn-primary" type="button" @click="open = !open" :aria-expanded="open" aria-controls="reschedule">Remarcar</button>
                    <button class="btn btn-danger" type="button" @click="$refs.cancel.showModal()">Cancelar agendamento</button>
                </div>

                <form class="card mt-6" id="reschedule" method="post" action="{{ route('appointments.update', $appointment) }}" x-show="open" x-cloak>
                    @csrf
                    @method('patch')
                    <h2 class="text-xl">Novo dia e horário</h2>
                    <p class="text-ink-2 mt-1 mb-4">Com {{ $appointment->professional->name }}, os mesmos serviços e o mesmo preço.</p>
                    <x-slot-picker :days="$days" />
                    @error('starts_at')
                        <p class="error" role="alert">{{ $message }}</p>
                    @enderror
                    <button class="btn btn-primary mt-5 disabled:cursor-not-allowed disabled:opacity-50" type="submit" :disabled="!startsAt">Confirmar novo horário</button>
                </form>

                <dialog class="bg-surface text-ink border-line m-auto w-[min(100%-2.5rem,28rem)] rounded-2xl border p-6 backdrop:bg-black/50" x-ref="cancel" aria-labelledby="cancel-title">
                    <h2 class="text-xl" id="cancel-title">Cancelar este agendamento?</h2>
                    <p class="text-ink-2 mt-2">O horário volta a ficar livre para outras pessoas. Para voltar atrás, será preciso marcar de novo.</p>
                    <form class="mt-5 flex flex-wrap gap-3" method="post" action="{{ route('appointments.destroy', $appointment) }}">
                        @csrf
                        @method('delete')
                        <button class="btn btn-danger" type="submit">Cancelar agendamento</button>
                        <button class="btn btn-secondary" type="button" @click="$refs.cancel.close()">Manter horário</button>
                    </form>
                </dialog>
            </div>
        @else
            <a class="btn btn-primary mt-6" href="{{ route('booking.create') }}">Marcar outro horário</a>
        @endif
    </div>
</x-layout>

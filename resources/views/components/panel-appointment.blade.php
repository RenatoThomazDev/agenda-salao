{{-- Um atendimento na agenda: o bloco na coluna e, ao tocar, os detalhes com o que dá para fazer. --}}
@use('App\Enums\AppointmentStatus')
@use('App\Support\Format')
@props(['appointment', 'from', 'to'])

@php
    $services = $appointment->services->pluck('name')->join(', ', ' e ');
    $next = $appointment->status->next($appointment->starts_at->isPast());
@endphp

<div class="agenda-item" id="agendamento-{{ $appointment->id }}" style="--from: {{ $from }}; --to: {{ $to }}" x-data="{ cancelling: false }">
    <button class="agenda-block status status-{{ $appointment->status->value }}" type="button" @click="cancelling = false; $refs.details.showModal()">
        <span class="block truncate"><b>{{ $appointment->starts_at->format('H:i') }}</b> {{ $appointment->client_name }}</span>
        <span class="block truncate">{{ $services }}</span>
        <span class="{{ $to - $from < 60 ? 'sr-only' : 'block truncate' }}">{{ $appointment->status->label() }}</span>
    </button>

    <dialog class="bg-surface text-ink border-line m-auto w-[min(100%-2.5rem,28rem)] rounded-2xl border p-6 backdrop:bg-black/50" x-ref="details" aria-labelledby="title-{{ $appointment->id }}" @click.self="$el.close()">
        <h3 class="text-xl" id="title-{{ $appointment->id }}">{{ $appointment->client_name }}</h3>
        <dl class="[&_dt]:text-ink-2 mt-4 grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 [&_dd]:text-right [&_dd]:font-semibold">
            <dt>Situação</dt><dd>{{ $appointment->status->label() }}</dd>
            <dt>Horário</dt><dd>{{ $appointment->starts_at->format('H:i') }} às {{ $appointment->ends_at->format('H:i') }}</dd>
            <dt>Profissional</dt><dd>{{ $appointment->professional->name }}</dd>
            <dt>Serviços</dt><dd>{{ $services }}</dd>
            <dt>Valor</dt><dd>{{ $appointment->services->contains('price_is_minimum', true) ? 'a partir de ' : '' }}{{ Format::money($appointment->services->sum('pivot.price_cents')) }}</dd>
            <dt>Celular</dt><dd>{{ Format::phone($appointment->client_phone) }}</dd>
        </dl>

        <form class="mt-6 flex flex-wrap gap-3" method="post" action="{{ route('panel.appointments.update', $appointment) }}">
            @csrf
            @method('patch')
            <input type="hidden" name="from" value="{{ $appointment->status->value }}">
            <input type="hidden" name="starts_at" value="{{ $appointment->starts_at->format('Y-m-d H:i:s') }}">

            <div class="flex flex-wrap gap-3" x-show="!cancelling">
                @foreach ($next as $status)
                    @if ($status === AppointmentStatus::Cancelled)
                        <button class="btn btn-danger" type="button" @click="cancelling = true">{{ $status->action() }}</button>
                    @else
                        <button class="btn {{ $loop->first ? 'btn-primary' : 'btn-secondary' }}" type="submit" name="to" value="{{ $status->value }}">{{ $status->action() }}</button>
                    @endif
                @endforeach
                @if ($appointment->canBeChanged())
                    <a class="btn btn-secondary" href="{{ route('appointments.show', $appointment) }}">Remarcar</a>
                @endif
                <button class="btn btn-secondary" type="button" @click="$refs.details.close()">Fechar</button>
            </div>

            @if (in_array(AppointmentStatus::Cancelled, $next, true))
                <div x-show="cancelling" x-cloak>
                    <p class="mb-3">Cancelar libera o horário na hora, e não dá para desfazer.</p>
                    <div class="flex flex-wrap gap-3">
                        <button class="btn btn-danger" type="submit" name="to" value="{{ AppointmentStatus::Cancelled->value }}">Cancelar agendamento</button>
                        <button class="btn btn-secondary" type="button" @click="cancelling = false">Manter horário</button>
                    </div>
                </div>
            @endif
        </form>
    </dialog>
</div>

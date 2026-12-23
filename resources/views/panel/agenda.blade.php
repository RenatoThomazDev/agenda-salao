@use('App\Enums\AppointmentStatus')
@use('App\Support\Format')

@php
    $today = today()->toImmutable();
    $minutes = fn ($time) => (int) $opensAt->diffInMinutes($time);
    $length = $minutes($closesAt);
    $active = $professionals->flatMap->appointments->whereIn('status', AppointmentStatus::blocking());
    $pending = $active->where('status', AppointmentStatus::Pending)->count();
@endphp

<x-panel-layout title="Agenda">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl sm:text-4xl">{{ Str::ucfirst(Format::day($day)) }}</h1>
            <p class="text-ink-2 mt-2">
                {{ trans_choice('{0} Nenhum atendimento|{1} 1 atendimento|[2,*] :count atendimentos', $active->count()) }}{{ $pending ? ", {$pending} a confirmar" : '' }}.
            </p>
        </div>
        <div class="flex gap-2">
            <a class="btn btn-secondary" href="{{ route('panel.agenda', ['dia' => $day->subWeek()->toDateString()]) }}">Semana anterior</a>
            <a class="btn btn-secondary" href="{{ route('panel.agenda', ['dia' => $day->addWeek()->toDateString()]) }}">Próxima semana</a>
        </div>
    </div>

    <nav class="mt-6 grid grid-cols-7 gap-1.5 sm:gap-2" aria-label="Dias da semana">
        @foreach ($week as $item)
            <a class="week-day" href="{{ route('panel.agenda', ['dia' => $item['date']->toDateString()]) }}" @if ($item['date']->isSameDay($day)) aria-current="date" @endif
                aria-label="{{ Format::day($item['date']) }}: {{ $item['total'] }} atendimentos, {{ $item['pending'] }} a confirmar">
                <span class="font-semibold">{{ $item['date']->isSameDay($today) ? 'hoje' : $item['date']->isoFormat('ddd') }}</span>
                <span class="text-sm">{{ $item['date']->format('d/m') }}</span>
                <span class="text-xs max-sm:hidden">{{ $item['total'] ? trans_choice('{1} 1 marcado|[2,*] :count marcados', $item['total']) : 'nada marcado' }}</span>
                @if ($item['pending'])
                    <span class="week-pending" title="{{ $item['pending'] }} a confirmar">{{ $item['pending'] }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    @if ($closed)
        <div class="card mt-6">
            <h2 class="text-xl">O salão não abre neste dia</h2>
            <p class="text-ink-2 mt-1">Ninguém da equipe tem expediente marcado.</p>
        </div>
    @else
        <ul class="mt-6 flex flex-wrap gap-x-5 gap-y-2 text-sm" aria-label="Legenda">
            @foreach (AppointmentStatus::blocking() as $status)
                <li class="flex items-center gap-2"><i class="status status-{{ $status->value }} size-4 rounded" aria-hidden="true"></i>{{ $status->label() }}</li>
            @endforeach
            <li class="flex items-center gap-2"><i class="time-off border-line-2 size-4 rounded border" aria-hidden="true"></i>Folga</li>
        </ul>

        <div class="mt-4" x-data="agenda('{{ $professionals->first()->id }}')">
            {{-- No celular cabe uma coluna por vez. --}}
            <div class="mb-3 flex flex-wrap gap-2 lg:hidden" role="group" aria-label="Profissional">
                @foreach ($professionals as $professional)
                    <button class="option option-chip" type="button" :aria-pressed="active === '{{ $professional->id }}'" @click="active = '{{ $professional->id }}'">{{ $professional->name }}</button>
                @endforeach
            </div>

            <div class="agenda" style="--length: {{ $length }}; --columns: {{ $professionals->count() }}">
                <div class="agenda-hours" aria-hidden="true">
                    @for ($hour = $opensAt; $hour->lessThan($closesAt); $hour = $hour->addHour())
                        <span style="--from: {{ $minutes($hour) }}">{{ $hour->format('H:i') }}</span>
                    @endfor
                </div>

                @foreach ($professionals as $professional)
                    <section class="agenda-column" data-professional="{{ $professional->id }}" :class="active !== '{{ $professional->id }}' && 'max-lg:hidden'" aria-label="{{ $professional->name }}">
                        <h2 class="text-lg max-lg:sr-only">{{ $professional->name }}</h2>
                        <div class="agenda-track">
                            @foreach ($professional->workHours as $period)
                                <div class="agenda-open" style="--from: {{ $minutes($day->setTimeFromTimeString($period->starts_at)) }}; --to: {{ $minutes($day->setTimeFromTimeString($period->ends_at)) }}"></div>
                            @endforeach

                            @foreach ($professional->timeOff as $timeOff)
                                <div class="agenda-item time-off" style="--from: {{ max(0, $minutes($timeOff->starts_at)) }}; --to: {{ min($length, $minutes($timeOff->ends_at)) }}">
                                    <span class="bg-surface rounded px-1.5 py-0.5 text-sm font-semibold">{{ $timeOff->reason ?: 'Folga' }}</span>
                                </div>
                            @endforeach

                            @if ($day->isSameDay($today) && now()->between($opensAt, $closesAt))
                                <div class="agenda-now" style="--from: {{ $minutes(now()) }}" title="Agora"></div>
                            @endif

                            @foreach ($professional->appointments->whereIn('status', AppointmentStatus::blocking()) as $appointment)
                                <x-panel-appointment :appointment="$appointment" :from="$minutes($appointment->starts_at)" :to="$minutes($appointment->ends_at)" />
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    @endif

    @if ($cancelled->isNotEmpty())
        <section class="mt-8" aria-labelledby="cancelled-title">
            <h2 class="text-xl" id="cancelled-title">Cancelados no dia</h2>
            <ul class="mt-3 grid gap-2">
                @foreach ($cancelled as $appointment)
                    <li class="text-ink-2" id="agendamento-{{ $appointment->id }}">
                        {{ $appointment->starts_at->format('H:i') }}, {{ $appointment->client_name }}: {{ $appointment->services->pluck('name')->join(', ', ' e ') }} com {{ $appointment->professional->name }}
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-panel-layout>

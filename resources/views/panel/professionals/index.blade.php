@use('App\Support\Format')

<x-panel-layout title="Equipe">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="max-w-2xl">
            <h1 class="text-3xl sm:text-4xl">Equipe</h1>
            <p class="text-ink-2 mt-2">O que cada pessoa faz e em que horas atende. É daqui que saem os horários livres da cliente.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('panel.professionals.create') }}">Nova pessoa</a>
    </div>

    <ul class="mt-8 grid gap-4 md:grid-cols-2">
        @forelse ($professionals as $professional)
            <li class="card flex min-w-0 flex-col items-start gap-3 p-5">
                <h2 class="text-xl wrap-anywhere">{{ $professional->name }}</h2>
                @if (! $professional->active)
                    <p class="text-sm font-semibold">Fora da equipe</p>
                @elseif ($professional->services->isEmpty() || $professional->workHours->isEmpty())
                    <p class="text-err text-sm font-semibold">Não aparece para a cliente: falta marcar {{ $professional->services->isEmpty() ? 'os serviços' : 'o expediente' }}</p>
                @endif
                @if ($professional->services->isNotEmpty())
                    <p class="wrap-anywhere">{{ $professional->services->pluck('name')->join(', ', ' e ') }}</p>
                @endif
                @if ($professional->workHours->isNotEmpty())
                    <ul class="text-ink-2 text-sm">
                        @foreach (Format::weekHours($professional->workHours) as $line)
                            <li>{{ $line }}</li>
                        @endforeach
                    </ul>
                @endif
                <a class="btn btn-secondary mt-auto" href="{{ route('panel.professionals.edit', $professional) }}" aria-label="Editar {{ $professional->name }}">Editar</a>
            </li>
        @empty
            <li class="text-ink-2">Ninguém na equipe ainda. Cadastre a primeira pessoa para a cliente poder marcar.</li>
        @endforelse
    </ul>
</x-panel-layout>

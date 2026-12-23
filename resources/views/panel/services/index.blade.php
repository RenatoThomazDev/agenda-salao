@use('App\Support\Format')

<x-panel-layout title="Serviços">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="max-w-2xl">
            <h1 class="text-3xl sm:text-4xl">Serviços</h1>
            <p class="text-ink-2 mt-2">Preço e duração novos valem para as próximas marcações. Quem já marcou fica com o que foi combinado.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('panel.services.create') }}">Novo serviço</a>
    </div>

    @forelse ($groups as $category => $services)
        <h2 class="mt-8 text-xl">{{ $category }}</h2>
        <ul class="mt-3 grid grid-cols-1 gap-2">
            @foreach ($services as $service)
                <li class="card flex flex-wrap items-center justify-between gap-x-6 gap-y-3 px-4 py-3">
                    <div class="min-w-0">
                        <p class="font-semibold wrap-anywhere">{{ $service->name }}</p>
                        <p class="text-ink-2 text-sm">
                            {{ Format::duration($service->duration_minutes) }}, {{ $service->price_is_minimum ? 'a partir de ' : '' }}{{ Format::money($service->price_cents) }}
                        </p>
                        @if (! $service->active)
                            <p class="mt-1 text-sm font-semibold">Fora da página da cliente</p>
                        @elseif ($service->bookable_count === 0)
                            <p class="text-err mt-1 text-sm font-semibold">Não aparece para a cliente: ninguém com expediente faz este serviço</p>
                        @endif
                    </div>
                    <a class="btn btn-secondary" href="{{ route('panel.services.edit', $service) }}" aria-label="Editar {{ $service->name }}">Editar</a>
                </li>
            @endforeach
        </ul>
    @empty
        <p class="text-ink-2 mt-8">Nenhum serviço ainda. Cadastre o primeiro para a cliente poder marcar.</p>
    @endforelse
</x-panel-layout>

@props(['title'])

<x-layout :title="$title" private>
    <x-slot:nav>
        <nav class="order-last flex w-full flex-wrap items-center gap-1 lg:order-none lg:mr-auto lg:w-auto" aria-label="Painel">
            @foreach ([
                'panel.agenda' => 'Agenda',
                'panel.time-off.index' => 'Folgas',
                'panel.services.index' => 'Serviços',
                'panel.professionals.index' => 'Equipe',
                'panel.messages.index' => 'Mensagens',
            ] as $route => $label)
                {{-- "panel.services.*": o menu continua marcado dentro do cadastro. --}}
                <a class="nav-link" href="{{ route($route) }}" @if (request()->routeIs(Str::replaceEnd('.index', '.*', $route))) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
            <form class="ml-auto lg:ml-0" method="post" action="{{ route('panel.logout') }}">
                @csrf
                <button class="nav-link cursor-pointer" type="submit">Sair</button>
            </form>
        </nav>
    </x-slot:nav>

    {{ $slot }}

    {{-- Fixo na tela: depois de uma ação, a página volta na altura do agendamento, longe do topo. --}}
    @if (session('success') || session('error'))
        <div class="toast {{ session('success') ? 'bg-ok-soft border-ok' : 'bg-err-soft border-err' }}" role="{{ session('success') ? 'status' : 'alert' }}" x-data="{ open: true }" x-show="open" @if (session('success')) x-init="setTimeout(() => open = false, 6000)" @endif>
            <span>{{ session('success') ?? session('error') }}</span>
            <button class="cursor-pointer font-semibold underline" type="button" @click="open = false">Fechar</button>
        </div>
    @endif
</x-layout>

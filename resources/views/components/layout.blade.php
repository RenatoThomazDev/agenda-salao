@props(['title', 'description' => null, 'private' => false, 'nav' => null])
<!doctype html>
<html lang="pt-BR" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    @if ($description)
        <meta name="description" content="{{ $description }}">
    @endif
    @if ($private)
        {{-- O endereço desta página dá acesso ao agendamento: fora da busca, e não vai para outros sites no referrer. --}}
        <meta name="robots" content="noindex">
        <meta name="referrer" content="same-origin">
    @endif
    {{-- Antes do CSS, para a página não piscar no tema errado. --}}
    <script>(function(){var t;try{t=localStorage.getItem('tema')}catch(e){}if(t!=='light'&&t!=='dark')t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';document.documentElement.dataset.theme=t})()</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="bg-bar text-sm text-[#f3e9ef]">
        <div class="wrap flex flex-wrap justify-between gap-x-4 py-2">
            <span>Demonstração. Salão e dados fictícios.</span>
            <a class="underline underline-offset-3" href="https://renatothomaz.dev.br">Ver o portfólio</a>
        </div>
    </div>

    <header class="wrap flex flex-wrap items-center justify-between gap-x-6 gap-y-3 py-5">
        <a class="font-display flex items-center gap-2 text-xl leading-none font-bold" href="{{ route($nav ? 'panel.agenda' : 'booking.create') }}">
            <i class="size-5 rounded-full bg-[radial-gradient(circle_at_35%_35%,var(--mark)_0_40%,var(--brand)_41%)]" aria-hidden="true"></i>
            {{ config('app.name') }}
        </a>
        {{ $nav }}
        <button class="border-line-2 bg-surface grid size-11 cursor-pointer place-items-center rounded-full border" type="button" x-data="themeToggle" @click="toggle" aria-label="Alternar tema claro e escuro">
            <svg class="size-4.5 in-data-[theme=dark]:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg>
            <svg class="hidden size-4.5 in-data-[theme=dark]:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.4 1.4M17.6 17.6L19 19M5 19l1.4-1.4M17.6 6.4L19 5"/></svg>
        </button>
    </header>

    <main class="wrap pt-6 pb-16">
        {{ $slot }}
    </main>

    <footer class="border-line text-ink-2 border-t py-8 text-sm">
        <div class="wrap flex flex-wrap justify-between gap-x-6 gap-y-2">
            <span>Studio Lume é um salão fictício. Rua das Acácias, 120, Vila Aurora (endereço fictício).</span>
            @if ($nav)
                <a class="underline underline-offset-3" href="{{ route('booking.create') }}">Ver como cliente</a>
            @else
                <a class="underline underline-offset-3" href="{{ route('panel.agenda') }}">Painel do salão</a>
            @endif
        </div>
    </footer>
</body>
</html>

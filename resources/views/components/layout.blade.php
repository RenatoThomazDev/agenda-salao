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
    {{-- Quem vem do portfólio traz no endereço o tema e a página de onde saiu (#volta=/projetos/agenda&tema=dark), porque
         um site não lê o que o outro guarda no navegador. O portfólio usa isso na animação de ida e volta. --}}
    <script>(function(){var h=new URLSearchParams(location.hash.slice(1)),v=h.get('volta'),t=h.get('tema');if(!v)return;try{if(t==='light'||t==='dark')localStorage.setItem('tema',t);else if(t==='sistema')localStorage.removeItem('tema');if(/^\/((projetos|servicos|para)\/[a-z-]+)?$/.test(v))sessionStorage.setItem('volta',v)}catch(e){}history.replaceState(null,'',location.pathname+location.search)})()</script>
    {{-- Antes do CSS, para a página não piscar no tema errado. --}}
    <script>(function(){var t;try{t=localStorage.getItem('tema')}catch(e){}if(t!=='light'&&t!=='dark')t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';document.documentElement.dataset.theme=t})()</script>
    {{-- As fontes vêm junto com o CSS, em vez de depois dele: a página já abre com a letra certa. --}}
    @foreach (['bricolage-grotesque', 'dm-sans'] as $font)
        <link rel="preload" as="font" type="font/woff2" href="{{ Vite::asset("node_modules/@fontsource-variable/{$font}/files/{$font}-latin-wght-normal.woff2") }}" crossorigin>
    @endforeach
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="bg-bar text-sm text-[#f3e9ef]">
        <div class="wrap flex flex-wrap justify-between gap-x-4 py-2">
            <span>Demonstração. Salão e dados fictícios.</span>
            <a class="underline underline-offset-3" href="{{ config('demo.portfolio') }}/#projetos" data-portfolio="{{ request()->routeIs('booking.create') ? 'inicio' : '' }}">Voltar ao portfólio</a>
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

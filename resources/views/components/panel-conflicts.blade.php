{{-- Atendimentos que impediram a gravação, cada um com o link para resolver na agenda. Veja App\Support\Conflicts. --}}
@if (session('conflicts'))
    <div {{ $attributes->class('bg-err-soft border-err rounded-lg border-l-4 px-4 py-3') }} role="alert">
        <p class="font-semibold">{{ $slot }}</p>
        <ul class="mt-2 grid gap-1">
            @foreach (array_slice(session('conflicts'), 0, 6) as $conflict)
                <li><a class="underline underline-offset-3" href="{{ $conflict['url'] }}">{{ $conflict['text'] }}</a></li>
            @endforeach
            @if (count(session('conflicts')) > 6)
                <li>e mais {{ count(session('conflicts')) - 6 }}.</li>
            @endif
        </ul>
    </div>
@endif

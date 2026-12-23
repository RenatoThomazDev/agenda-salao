@use('App\Support\Format')

<x-panel-layout title="Mensagens">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="max-w-2xl">
            <h1 class="text-3xl sm:text-4xl">Mensagens</h1>
            <p class="text-ink-2 mt-2">Todo dia às 10h, quem tem horário confirmado para amanhã recebe um lembrete. O envio aqui é simulado: nada chega ao celular de ninguém.</p>
        </div>
        <form method="post" action="{{ route('panel.messages.reminders') }}">
            @csrf
            <button class="btn btn-primary" type="submit">Enviar os de amanhã agora</button>
        </form>
    </div>

    <ul class="mt-8 grid max-w-3xl grid-cols-1 gap-3" @if ($refresh) x-data x-init="setTimeout(() => location.reload(), 3000)" @endif>
        @forelse ($messages as $message)
            <li class="card px-4 py-4 sm:px-5">
                <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                    <p><b>{{ $message->appointment->client_name }}</b> <span class="text-ink-2 text-sm whitespace-nowrap">{{ Format::phone($message->appointment->client_phone) }}</span></p>
                    <p class="text-sm">
                        @if ($message->sent_at)
                            <span class="text-ok font-semibold">Enviada</span> {{ $message->sent_at->format('d/m, H:i') }}
                        @elseif ($message->failed_at)
                            <span class="text-err font-semibold">Não foi enviada</span>
                        @else
                            <span class="font-semibold">Na fila</span>
                        @endif
                    </p>
                </div>
                <p class="mt-2 wrap-anywhere">{{ $message->body }}</p>
            </li>
        @empty
            <li class="text-ink-2">Nenhuma mensagem ainda.</li>
        @endforelse
    </ul>

    @if ($messages->hasPages())
        <nav class="mt-6 flex gap-3" aria-label="Páginas">
            @if ($messages->previousPageUrl())
                <a class="btn btn-secondary" href="{{ $messages->previousPageUrl() }}">Mais recentes</a>
            @endif
            @if ($messages->nextPageUrl())
                <a class="btn btn-secondary" href="{{ $messages->nextPageUrl() }}">Mais antigas</a>
            @endif
        </nav>
    @endif
</x-panel-layout>

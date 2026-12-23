{{-- Erros de quem navega. 403, 404, 419 e 429 têm arquivo próprio só para vir para cá: sem ele, o Laravel mostra a
     página dele, em inglês. --}}
@php
    [$title, $text] = match ($exception->getStatusCode()) {
        404 => ['Página não encontrada', config('demo.enabled')
            ? 'O endereço pode estar errado. Nesta demonstração, os agendamentos também são apagados pelo menos uma vez por hora.'
            : 'Confira o endereço. Se era um link de agendamento, fale com o salão.'],
        403 => ['Isso não dá para fazer aqui', config('demo.enabled')
            ? 'Na demonstração, cadastros com nomes novos ficam desligados.'
            : 'O seu acesso não permite esta ação.'],
        419 => ['A página ficou aberta por muito tempo', 'Volte, atualize a página e envie de novo.'],
        429 => ['Muitos pedidos seguidos', 'Espere um minuto e tente de novo.'],
        default => ['Não foi possível abrir esta página', 'Volte e tente de novo.'],
    };
@endphp

<x-layout :title="$title" private>
    <h1 class="text-3xl sm:text-4xl">{{ $title }}</h1>
    <p class="text-ink-2 mt-3 max-w-xl text-lg">{{ $text }}</p>
    <a class="btn btn-primary mt-6" href="{{ route('booking.create') }}">Ir para o início</a>
</x-layout>

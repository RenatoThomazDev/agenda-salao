{{-- Aviso nos cadastros da demonstração: o que é público não recebe texto de visitante. --}}
@props(['creating'])

<p class="bg-mark-soft border-mark rounded-lg border-l-4 px-4 py-3">
    @if ($creating)
        Na demonstração, este formulário é só para ver: cadastrar nomes novos fica desligado. Para testar, edite um que já existe.
    @else
        Na demonstração, {{ $slot }}
    @endif
</p>

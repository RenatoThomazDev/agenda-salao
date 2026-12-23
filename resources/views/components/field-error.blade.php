{{-- Erro do campo: o do servidor, até a pessoa tentar de novo, e o da conferência feita na própria tela. --}}
@props(['name', 'also' => []])

@php($message = collect([$name, ...$also])->map(fn ($key) => $errors->first($key))->first(fn ($text) => $text !== ''))

<p class="error" role="alert" x-text="errors.{{ $name }} ?? {{ Js::from($message) }}" x-show="errors.{{ $name }} ?? {{ Js::from((bool) $message) }}" @if (! $message) x-cloak @endif>{{ $message }}</p>

@php
    $title = $service->exists ? "Editar {$service->name}" : 'Novo serviço';
    $price = $service->exists ? number_format($service->price_cents / 100, 2, ',', '.') : '';
    // Depois de um erro, vale o que veio no envio: caixa desmarcada não vem, e não pode voltar marcada.
    $locked = config('demo.enabled');
    $checked = fn(string $field) => old() ? (bool) old($field) : (bool) $service->$field;
@endphp

<x-panel-layout :title="$title">
    <h1 class="text-3xl wrap-anywhere sm:text-4xl">{{ $title }}</h1>

    <form class="ticket mt-8 grid max-w-xl gap-5 [&_.field]:max-w-none" method="post" action="{{ $service->exists ? route('panel.services.update', $service) : route('panel.services.store') }}">
        @csrf
        @if ($service->exists)
            @method('put')
        @endif
        @if ($locked)
            <x-demo-lock :creating="! $service->exists">o nome e a categoria não mudam. Preço, duração e o resto, sim.</x-demo-lock>
        @endif

        <div>
            <label class="mb-1.5 block font-semibold" for="name">Nome</label>
            <input class="field" id="name" name="name" value="{{ old('name', $service->name) }}" maxlength="60" required @readonly($locked)@error('name') aria-invalid="true" @enderror>
            @error('name') <p class="error" role="alert">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="mb-1.5 block font-semibold" for="category">Categoria</label>
            <input class="field" id="category" name="category" value="{{ old('category', $service->category) }}" list="categories" maxlength="40" required @readonly($locked) aria-describedby="category-hint" @error('category') aria-invalid="true" @enderror>
            <datalist id="categories">
                @foreach ($categories as $category)
                    <option value="{{ $category }}"></option>
                @endforeach
            </datalist>
            <p class="text-ink-2 mt-1.5 text-sm" id="category-hint">Junta os serviços na página da cliente. Escolha uma que já existe ou digite outra.</p>
            @error('category') <p class="error" role="alert">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label class="mb-1.5 block font-semibold" for="duration_minutes">Duração em minutos</label>
                <input class="field" id="duration_minutes" name="duration_minutes" type="number" inputmode="numeric" min="5" max="480" value="{{ old('duration_minutes', $service->duration_minutes) }}" required @error('duration_minutes') aria-invalid="true" @enderror>
                @error('duration_minutes') <p class="error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-1.5 block font-semibold" for="price">Preço em reais</label>
                <input class="field" id="price" name="price" inputmode="decimal" value="{{ old('price', $price) }}" placeholder="80,00" maxlength="12" required @error('price') aria-invalid="true" @enderror>
                @error('price') <p class="error" role="alert">{{ $message }}</p> @enderror
            </div>
        </div>

        <label class="flex min-h-11 cursor-pointer items-center gap-3">
            <input class="accent-brand size-5 shrink-0" name="price_is_minimum" type="checkbox" value="1" @checked($checked('price_is_minimum'))>
            <span><b class="font-semibold">Mostrar como "a partir de"</b><span class="text-ink-2 block text-sm">Para preço que depende do atendimento, como o comprimento do cabelo.</span></span>
        </label>

        <label class="flex min-h-11 cursor-pointer items-center gap-3">
            <input class="accent-brand size-5 shrink-0" name="active" type="checkbox" value="1" @checked($checked('active'))>
            <span><b class="font-semibold">Aparece para a cliente</b><span class="text-ink-2 block text-sm">Desmarque para parar de oferecer. Quem já marcou não perde o horário.</span></span>
        </label>

        <div class="flex flex-wrap gap-3">
            <button class="btn btn-primary" type="submit" @disabled($locked && ! $service->exists)>{{ $service->exists ? 'Salvar alterações' : 'Cadastrar serviço' }}</button>
            <a class="btn btn-secondary" href="{{ route('panel.services.index') }}">Voltar sem salvar</a>
        </div>
    </form>
</x-panel-layout>

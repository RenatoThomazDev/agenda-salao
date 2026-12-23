@use('App\Support\Format')

@php
    $title = $professional->exists ? "Editar {$professional->name}" : 'Nova pessoa na equipe';
    $locked = config('demo.enabled');
    $active = old() ? (bool) old('active') : $professional->active;
@endphp

<x-panel-layout :title="$title">
    <h1 class="text-3xl wrap-anywhere sm:text-4xl">{{ $title }}</h1>

    <form class="ticket mt-8 grid max-w-3xl grid-cols-1 gap-8" method="post" action="{{ $professional->exists ? route('panel.professionals.update', $professional) : route('panel.professionals.store') }}" x-data="weekHours({{ Js::from($days) }})">
        @csrf
        @if ($professional->exists)
            @method('put')
        @endif
        @if ($locked)
            <x-demo-lock :creating="! $professional->exists">o nome não muda. Serviços e expediente, sim.</x-demo-lock>
        @endif

        <x-panel-conflicts>Nada foi salvo: já tem gente marcada que ficaria sem atendimento. Resolva antes com a cliente:</x-panel-conflicts>

        <div class="grid gap-4">
            <div>
                <label class="mb-1.5 block font-semibold" for="name">Nome</label>
                <input class="field" id="name" name="name" value="{{ old('name', $professional->name) }}" maxlength="40" required @readonly($locked) @error('name') aria-invalid="true" @enderror>
                @error('name') <p class="error" role="alert">{{ $message }}</p> @enderror
            </div>
            <label class="flex min-h-11 cursor-pointer items-center gap-3">
                <input class="accent-brand size-5 shrink-0" name="active" type="checkbox" value="1" @checked($active)>
                <span><b class="font-semibold">Está na equipe</b><span class="text-ink-2 block text-sm">Desmarque quando a pessoa sair do salão. O histórico dela continua na agenda.</span></span>
            </label>
        </div>

        <fieldset class="min-w-0">
            <legend class="text-xl">Serviços que faz</legend>
            @forelse ($groups as $category => $services)
                <h3 class="text-ink-2 mt-3 font-sans text-base font-semibold tracking-normal">{{ $category }}</h3>
                <div class="grid sm:grid-cols-2">
                    @foreach ($services as $service)
                        <label class="flex min-h-11 cursor-pointer items-center gap-3">
                            <input class="accent-brand size-5 shrink-0" name="services[]" type="checkbox" value="{{ $service->id }}" @checked(in_array($service->id, $chosen))>
                            <span class="min-w-0 wrap-anywhere">{{ $service->name }}{{ $service->active ? '' : ' (fora da página)' }}</span>
                        </label>
                    @endforeach
                </div>
            @empty
                <p class="text-ink-2 mt-2">Nenhum serviço cadastrado ainda.</p>
            @endforelse
            @foreach (['services', 'services.*'] as $key)
                @error($key) <p class="error" role="alert">{{ $message }}</p> @enderror
            @endforeach
        </fieldset>

        <fieldset class="min-w-0">
            <legend class="text-xl">Expediente</legend>
            <p class="text-ink-2 mt-1">Marque os dias em que atende. O segundo período é opcional: o intervalo é o espaço entre os dois.</p>
            @unless ($professional->exists && $professional->active)
                <p class="text-ink-2 mt-1">Feriados já cadastrados para a equipe não valem para quem entra agora. Cadastre em <a class="underline underline-offset-3" href="{{ route('panel.time-off.index') }}">Folgas</a>.</p>
            @endunless

            <div class="divide-line mt-3 divide-y">
                @foreach (Format::WEEKDAYS as $day => $name)
                    <div class="grid gap-x-6 gap-y-2 py-3 sm:grid-cols-[8rem_1fr]" role="group" aria-label="{{ Str::ucfirst($name) }}">
                        <label class="flex min-h-11 cursor-pointer items-center gap-3 self-start font-semibold">
                            <input class="accent-brand size-5 shrink-0" name="days[{{ $day }}][open]" type="checkbox" value="1" x-model="days[{{ $day }}].open">
                            {{ Str::ucfirst($name) }}
                        </label>
                        <p class="text-ink-2 self-center max-sm:hidden" x-show="!days[{{ $day }}].open">Não atende</p>
                        <div class="grid gap-3" x-show="days[{{ $day }}].open" x-cloak>
                            <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                                @foreach (['primeiro período', 'segundo período'] as $index => $period)
                                    <div class="flex items-center gap-2">
                                        @foreach (['starts_at' => 'começo', 'ends_at' => 'fim'] as $side => $label)
                                            @if ($side === 'ends_at')
                                                <span class="text-ink-2">às</span>
                                            @endif
                                            <input class="field w-auto px-2.5" name="days[{{ $day }}][periods][{{ $index }}][{{ $side }}]" type="time" aria-label="{{ Str::ucfirst($name) }}, {{ $label }} do {{ $period }}" x-model="days[{{ $day }}].periods[{{ $index }}].{{ $side }}" :disabled="!days[{{ $day }}].open" @required($index === 0)>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                            <button class="text-brand min-h-11 cursor-pointer justify-self-start text-left font-semibold underline underline-offset-3" type="button" x-show="canCopy({{ $day }})" @click="copy({{ $day }})">Repetir estas horas nos outros dias marcados</button>
                        </div>
                        @if ($errors->has("days.{$day}.*"))
                            <p class="error sm:col-start-2" role="alert">{{ $errors->first("days.{$day}.*") }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </fieldset>

        <div class="flex flex-wrap gap-3">
            <button class="btn btn-primary" type="submit" @disabled($locked && ! $professional->exists)>{{ $professional->exists ? 'Salvar alterações' : 'Cadastrar' }}</button>
            <a class="btn btn-secondary" href="{{ route('panel.professionals.index') }}">Voltar sem salvar</a>
        </div>
    </form>
</x-panel-layout>

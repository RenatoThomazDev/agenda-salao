<x-panel-layout title="Folgas">
    <h1 class="text-3xl sm:text-4xl">Folgas</h1>
    <p class="text-ink-2 mt-2 max-w-2xl">Férias, feriados ou uma tarde fora. No período da folga, a cliente não vê horário livre.</p>

    <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_1.2fr] lg:items-start">
        <form class="ticket grid gap-4 [&_.field]:max-w-none" method="post" action="{{ route('panel.time-off.store') }}" x-data="{ allDay: {{ Js::from((bool) old('all_day', ! old())) }} }">
            @csrf
            <h2 class="text-xl">Nova folga</h2>

            <x-panel-conflicts>Já tem gente marcada nesse período. Remarque ou cancele antes:</x-panel-conflicts>

            <div>
                <label class="mb-1.5 block font-semibold" for="professional_id">Quem</label>
                <select class="field" id="professional_id" name="professional_id">
                    <option value="">Toda a equipe</option>
                    @foreach ($professionals as $professional)
                        <option value="{{ $professional->id }}" @selected(old('professional_id') == $professional->id)>{{ $professional->name }}</option>
                    @endforeach
                </select>
                @error('professional_id') <p class="error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                @foreach (['starts' => 'Primeiro dia', 'ends' => 'Último dia'] as $side => $label)
                    <div>
                        <label class="mb-1.5 block font-semibold" for="{{ $side }}_on">{{ $label }}</label>
                        <input class="field" id="{{ $side }}_on" name="{{ $side }}_on" type="date" value="{{ old("{$side}_on") }}" min="{{ today()->toDateString() }}" required @error("{$side}_on") aria-invalid="true" @enderror>
                        @error("{$side}_on") <p class="error" role="alert">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>

            <label class="flex min-h-11 cursor-pointer items-center gap-3 font-semibold">
                <input class="accent-brand size-5" name="all_day" type="checkbox" value="1" x-model="allDay">
                Dia inteiro
            </label>

            <div class="grid grid-cols-2 gap-4" x-show="!allDay" x-cloak>
                @foreach (['starts' => 'Das', 'ends' => 'Até'] as $side => $label)
                    <div>
                        <label class="mb-1.5 block font-semibold" for="{{ $side }}_time">{{ $label }}</label>
                        <input class="field" id="{{ $side }}_time" name="{{ $side }}_time" type="time" value="{{ old("{$side}_time") }}" :disabled="allDay" required @error("{$side}_time") aria-invalid="true" @enderror>
                        @error("{$side}_time") <p class="error" role="alert">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>

            <div>
                <label class="mb-1.5 block font-semibold" for="reason">Motivo (opcional)</label>
                <input class="field" id="reason" name="reason" value="{{ old('reason') }}" maxlength="80">
                @error('reason') <p class="error" role="alert">{{ $message }}</p> @enderror
            </div>

            <button class="btn btn-primary mt-2" type="submit">Cadastrar folga</button>
        </form>

        <section aria-labelledby="list-title">
            <h2 class="text-xl" id="list-title">Próximas folgas</h2>
            <ul class="mt-3 grid gap-2">
                @forelse ($items as $item)
                    <li class="card flex flex-wrap items-center justify-between gap-3 px-4 py-3" x-data>
                        <div>
                            <p class="font-semibold">{{ $item->professional->name }}{{ $item->reason ? ": {$item->reason}" : '' }}</p>
                            <p class="text-ink-2 text-sm">{{ $item->period() }}</p>
                        </div>
                        <button class="btn btn-secondary" type="button" @click="$refs.remove.showModal()" aria-label="Remover folga de {{ $item->professional->name }}, {{ $item->period() }}">Remover</button>

                        <dialog class="bg-surface text-ink border-line m-auto w-[min(100%-2.5rem,28rem)] rounded-2xl border p-6 backdrop:bg-black/50" x-ref="remove" aria-label="Remover folga">
                            <h3 class="text-xl">Remover esta folga?</h3>
                            <p class="text-ink-2 mt-2">{{ $item->professional->name }}, {{ $item->period() }}. As clientes voltam a poder marcar nesse período.</p>
                            <form class="mt-5 flex flex-wrap gap-3" method="post" action="{{ route('panel.time-off.destroy', $item) }}">
                                @csrf
                                @method('delete')
                                <button class="btn btn-danger" type="submit">Remover folga</button>
                                <button class="btn btn-secondary" type="button" @click="$refs.remove.close()">Manter folga</button>
                            </form>
                        </dialog>
                    </li>
                @empty
                    <li class="text-ink-2">Nenhuma folga daqui para a frente.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-panel-layout>

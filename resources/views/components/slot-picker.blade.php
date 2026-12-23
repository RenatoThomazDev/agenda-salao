{{-- Dias e horários. Fica dentro de um componente Alpine que usa resources/js/slot-picker.js. --}}
@props(['days', 'hint' => 'Escolha um dia para ver os horários livres.'])

<input type="hidden" name="starts_at" :value="startsAt">

<div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Dia">
    @foreach ($days as $day)
        <label class="option option-chip">
            <input type="radio" value="{{ $day['date'] }}" x-model="date" aria-label="{{ $day['label'] }}">
            <span aria-hidden="true">{{ $day['weekday'] }}</span>
            <small class="text-xs font-normal opacity-80" aria-hidden="true">{{ $day['short'] }}</small>
        </label>
    @endforeach
</div>

<div class="my-4" aria-live="polite">
    <p class="text-ink-2" x-show="status === 'idle'">{{ $hint }}</p>
    <p class="text-ink-2" x-show="status === 'loading' && !slots.length" x-cloak>Buscando horários...</p>
    <p class="text-ink-2" x-show="status === 'ready' && !slots.length" x-cloak>Nenhum horário livre nesse dia. Tente outro.</p>
    <p class="text-err" x-show="status === 'failed'" x-cloak>
        Não deu para buscar os horários.
        <button class="cursor-pointer font-semibold underline" type="button" @click="loadSlots">Tentar de novo</button>
    </p>
</div>

<div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Horário" :class="status === 'loading' && 'opacity-50'" x-show="slots.length" x-cloak>
    <template x-for="slot in slots" :key="slot">
        <label class="option option-chip">
            <input type="radio" :value="slot" x-model="time">
            <span x-text="slot"></span>
        </label>
    </template>
</div>

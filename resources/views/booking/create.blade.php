@use('App\Support\Format')

<x-layout title="Marcar horário" description="Escolha os serviços, a profissional e um horário livre no Studio Lume, salão fictício de demonstração.">
    <div class="max-w-2xl">
        <h1 class="text-4xl sm:text-5xl">Marque o seu horário</h1>
        <p class="text-ink-2 mt-4 text-lg">Os horários que aparecem estão livres agora.</p>
    </div>

    <form class="mt-10 grid gap-8 lg:grid-cols-[1.5fr_1fr] lg:items-start" method="post" action="{{ route('booking.store') }}" novalidate
        x-data="bookingForm({{ Js::from([
            'catalog' => $catalog,
            'days' => $days,
            'url' => route('booking.slots'),
            'old' => (object) old(),
        ]) }})" @submit="submit">
        @csrf

        <div class="grid min-w-0 gap-10">
            <fieldset class="min-w-0" data-field="services">
                <legend class="text-2xl">Serviços</legend>
                <p class="text-ink-2 mt-1">Pode marcar mais de um. Quando o preço é "a partir de", o valor final é confirmado no atendimento.</p>

                @if ($groups->isEmpty())
                    <p class="mt-4 font-semibold">O salão ainda não abriu a agenda. Volte daqui a pouco.</p>
                @endif

                @foreach ($groups as $category => $services)
                    <h3 class="text-ink-2 mt-5 mb-2 font-sans text-base font-semibold tracking-normal">{{ $category }}</h3>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($services as $service)
                            <label class="option option-service justify-between gap-3 px-4 py-3.5">
                                <input type="checkbox" name="services[]" value="{{ $service->id }}" x-model="services">
                                <span>
                                    <span class="font-semibold">{{ $service->name }}</span>
                                    <small class="text-ink-2 block text-sm">{{ Format::duration($service->duration_minutes) }}</small>
                                </span>
                                <span class="text-right font-semibold">
                                    @if ($service->price_is_minimum)
                                        <small class="text-ink-2 block text-xs font-normal">a partir de</small>
                                    @endif
                                    {{ Format::money($service->price_cents) }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endforeach
                <x-field-error name="services" :also="['services.*']" />
            </fieldset>

            <fieldset class="min-w-0" data-field="professional_id">
                <legend class="text-2xl">Profissional</legend>
                <div class="mt-3 flex flex-wrap gap-2">
                    <label class="option option-chip">
                        <input type="radio" name="professional_id" value="" data-name="Quem estiver livre" x-model="professional">
                        <span>Quem estiver livre</span>
                    </label>
                    @foreach ($professionals as $professional)
                        <label class="option option-chip">
                            <input type="radio" name="professional_id" value="{{ $professional->id }}" data-name="{{ $professional->name }}" x-model="professional" :disabled="!canDoAll({{ $professional->id }})">
                            <span>{{ $professional->name }}</span>
                        </label>
                    @endforeach
                </div>
                <p class="text-ink-2 mt-2 text-sm" x-show="someoneCan && services.length">Só dá para escolher quem faz todos os serviços marcados.</p>
                <p class="error" x-show="!someoneCan" x-cloak>Ninguém da equipe faz todos esses serviços. Marque em dois agendamentos.</p>
                <x-field-error name="professional_id" />
            </fieldset>

            <fieldset class="min-w-0" data-field="starts_at">
                <legend class="mb-3 text-2xl">Dia e horário</legend>
                <x-slot-picker :days="$days" hint="Escolha os serviços e um dia para ver os horários livres." />
                <x-field-error name="starts_at" />
            </fieldset>

            <fieldset class="min-w-0">
                <legend class="text-2xl">Seus dados</legend>
                <p class="text-ink-2 mt-1">Esta é uma demonstração: use nome e número inventados.</p>
                <div class="mt-4 grid gap-4">
                    <div data-field="client_name">
                        <label class="mb-1.5 block font-semibold" for="client_name">Nome</label>
                        <input class="field" id="client_name" name="client_name" value="{{ old('client_name') }}" autocomplete="name" maxlength="80" @input="clearError('client_name')" :aria-invalid="!!(errors.client_name ?? {{ Js::from($errors->has('client_name')) }})">
                        <x-field-error name="client_name" />
                    </div>
                    <div data-field="client_phone">
                        <label class="mb-1.5 block font-semibold" for="client_phone">Celular com DDD</label>
                        <input class="field" id="client_phone" name="client_phone" value="{{ old('client_phone') }}" type="tel" autocomplete="tel-national" placeholder="(11) 90000-0000" maxlength="20" @input="clearError('client_phone')" :aria-invalid="!!(errors.client_phone ?? {{ Js::from($errors->has('client_phone')) }})">
                        <x-field-error name="client_phone" />
                    </div>
                </div>
            </fieldset>
        </div>

        <aside class="ticket lg:sticky lg:top-6" aria-labelledby="ticket-title">
            <h2 class="text-xl" id="ticket-title">Sua comanda</h2>
            <dl class="mt-4 grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 [&_dd]:text-right [&_dd]:font-semibold [&_dt]:text-ink-2">
                <dt>Serviços</dt><dd x-text="names">Nenhum ainda</dd>
                <dt>Profissional</dt><dd x-text="professionalName">Quem estiver livre</dd>
                <dt>Quando</dt><dd x-text="when">A escolher</dd>
                <dt>Duração</dt><dd x-text="duration">-</dd>
            </dl>
            <p class="border-line-2 font-display mt-4 flex justify-between gap-4 border-t border-dashed pt-4 text-lg font-bold">
                <span>Total</span><span class="text-right" x-text="total">R$ 0</span>
            </p>
            <button class="btn btn-primary mt-5 w-full" type="submit">Marcar horário</button>
            <p class="text-ink-2 mt-3 text-sm">Você recebe um link para remarcar ou cancelar quando quiser.</p>
        </aside>
    </form>
</x-layout>

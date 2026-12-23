<x-layout title="Entrar no painel" private>
    <div class="mx-auto max-w-md">
        <h1 class="text-3xl sm:text-4xl">Painel do salão</h1>
        <p class="text-ink-2 mt-3">Para a equipe acompanhar a agenda e confirmar os horários.</p>

        <form class="ticket mt-8 grid gap-4 [&_.field]:max-w-none" method="post" action="{{ route('panel.login.store') }}">
            @csrf
            @if (config('demo.enabled'))
                <p>Na demonstração, o acesso já vem preenchido. É só entrar.</p>
            @endif

            <div>
                <label class="mb-1.5 block font-semibold" for="email">E-mail</label>
                <input class="field" id="email" name="email" type="email" value="{{ old('email', config('demo.enabled') ? config('demo.email') : '') }}" autocomplete="username" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email')
                    <p class="error" id="email-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="mb-1.5 block font-semibold" for="password">Senha</label>
                <input class="field" id="password" name="password" type="password" value="{{ config('demo.enabled') ? config('demo.password') : '' }}" autocomplete="current-password" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                @error('password')
                    <p class="error" id="password-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <button class="btn btn-primary mt-2" type="submit">Entrar</button>
        </form>
    </div>
</x-layout>

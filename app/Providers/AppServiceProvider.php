<?php

namespace App\Providers;

use App\Contracts\MessageChannel;
use App\Services\SimulatedChannel;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [MessageChannel::class => SimulatedChannel::class];

    public function boot(): void
    {
        // Limites com nome têm contagem própria. Com "throttle:10,1" direto na rota, o Laravel soma tudo do mesmo IP,
        // e quem olhasse 10 horários ficaria sem poder marcar.
        RateLimiter::for('slots', fn (Request $request) => Limit::perMinute(120)->by($this->visitor($request)));
        RateLimiter::for('changes', fn (Request $request) => Limit::perMinute(10)->by($this->visitor($request)));
        RateLimiter::for('panel', fn (Request $request) => Limit::perMinute(120)->by($this->visitor($request)));
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(10)->by($this->visitor($request)));
    }

    /** Atrás de mais de um servidor, ip() pode ser o de um deles, igual para todo mundo: veja config/trustedproxy.php. */
    private function visitor(Request $request): ?string
    {
        $header = config('trustedproxy.ip_header');

        return ($header ? $request->header($header) : null) ?? $request->ip();
    }
}

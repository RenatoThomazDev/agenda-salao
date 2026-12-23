<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Appointment extends Model
{
    protected $fillable = ['professional_id', 'client_name', 'client_phone', 'starts_at', 'ends_at', 'status'];

    protected static function booted(): void
    {
        static::creating(function (Appointment $appointment): void {
            $appointment->token ??= Str::random(40);
        });
    }

    /** Nas rotas, o agendamento é achado pelo token, nunca pelo id: ids em sequência dariam para adivinhar. */
    public function getRouteKeyName(): string
    {
        return 'token';
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'status' => AppointmentStatus::class,
        ];
    }

    public function durationInMinutes(): int
    {
        return (int) $this->starts_at->diffInMinutes($this->ends_at);
    }

    /** A cliente pode remarcar ou cancelar até a hora marcada, enquanto o atendimento não foi encerrado. */
    public function canBeChanged(): bool
    {
        return $this->starts_at->isFuture() && in_array($this->status, AppointmentStatus::open(), true);
    }

    /**
     * Cancela num comando só, com a condição junto: se o salão mudar a situação no mesmo instante, nada é sobrescrito.
     */
    public function cancel(): bool
    {
        $changed = static::query()->whereKey($this->getKey())
            ->whereIn('status', AppointmentStatus::open())
            ->where('starts_at', '>', now())
            ->update(['status' => AppointmentStatus::Cancelled]);

        $this->refresh();

        return $changed === 1;
    }

    /**
     * Mudança feita pelo salão. Recebe o que estava na tela ($from e $startsAt) e só grava se ainda for assim: a
     * cliente pode ter remarcado enquanto o painel estava aberto, e ninguém confirma um horário que não viu.
     */
    public function changeStatus(AppointmentStatus $from, AppointmentStatus $to, CarbonImmutable $startsAt): bool
    {
        if (! in_array($to, $from->next($startsAt->isPast()), true)) {
            return false;
        }

        $changed = static::query()->whereKey($this->getKey())
            ->where('status', $from)
            ->where('starts_at', $startsAt)
            ->update(['status' => $to]);

        $this->refresh();

        return $changed === 1;
    }

    /** @return BelongsTo<Professional, $this> */
    public function professional(): BelongsTo
    {
        return $this->belongsTo(Professional::class);
    }

    /** @return BelongsToMany<Service, $this> */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class)->withPivot(['price_cents', 'duration_minutes']);
    }

    /** @return HasMany<Message, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }
}

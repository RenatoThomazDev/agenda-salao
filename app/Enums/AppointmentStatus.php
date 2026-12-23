<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case NoShow = 'no_show';
    case Cancelled = 'cancelled';

    /**
     * Situações que ocupam a agenda: todas, menos o cancelamento.
     *
     * @return list<self>
     */
    public static function blocking(): array
    {
        return array_values(array_filter(self::cases(), fn (self $status) => $status !== self::Cancelled));
    }

    /**
     * Situações de um atendimento que ainda vai acontecer.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Pending, self::Confirmed];
    }

    /**
     * Para onde o salão pode levar o agendamento. Atendido e falta só existem depois da hora marcada, e um pode
     * corrigir o outro. Cancelado não volta: o horário pode já ser de outra pessoa.
     *
     * @return list<self>
     */
    public function next(bool $started): array
    {
        return match ($this) {
            self::Pending => $started ? [self::Completed, self::NoShow] : [self::Confirmed, self::Cancelled],
            self::Confirmed => $started ? [self::Completed, self::NoShow] : [self::Cancelled],
            self::Completed => [self::NoShow],
            self::NoShow => [self::Completed],
            self::Cancelled => [],
        };
    }

    /** O texto do botão que leva a esta situação. */
    public function action(): string
    {
        return match ($this) {
            self::Pending => 'Voltar para a confirmar',
            self::Confirmed => 'Confirmar',
            self::Completed => 'Marcar como atendido',
            self::NoShow => 'Marcar falta',
            self::Cancelled => 'Cancelar agendamento',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'A confirmar',
            self::Confirmed => 'Confirmado',
            self::Completed => 'Atendido',
            self::NoShow => 'Faltou',
            self::Cancelled => 'Cancelado',
        };
    }
}

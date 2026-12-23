<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    public const REMINDER = 'reminder';

    protected $fillable = ['appointment_id', 'type', 'appointment_starts_at', 'body', 'sent_at', 'failed_at'];

    protected function casts(): array
    {
        return [
            'appointment_starts_at' => 'immutable_datetime',
            'sent_at' => 'immutable_datetime',
            'failed_at' => 'immutable_datetime',
        ];
    }

    public function isWaiting(): bool
    {
        return $this->sent_at === null && $this->failed_at === null;
    }

    /** @return BelongsTo<Appointment, $this> */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }
}

<?php

namespace App\Models;

use App\Support\Format;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimeOff extends Model
{
    protected $table = 'time_off';

    protected $fillable = ['professional_id', 'starts_at', 'ends_at', 'reason'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
        ];
    }

    /** "sexta-feira, 25 de dezembro", "24/12 a 02/01" ou "terça-feira, 29 de dezembro, das 14:00 às 16:00". */
    public function period(): string
    {
        $wholeDays = $this->starts_at->isStartOfDay() && $this->ends_at->isStartOfDay();
        $lastDay = $wholeDays ? $this->ends_at->subDay() : $this->ends_at;
        $sameDay = $this->starts_at->isSameDay($lastDay);

        return match (true) {
            $wholeDays && $sameDay => Format::day($this->starts_at),
            $wholeDays => $this->starts_at->format('d/m').' a '.$lastDay->format('d/m'),
            $sameDay => Format::day($this->starts_at)
                .", das {$this->starts_at->format('H:i')} às {$this->ends_at->format('H:i')}",
            default => "{$this->starts_at->format('d/m H:i')} a {$this->ends_at->format('d/m H:i')}",
        };
    }

    /** @return BelongsTo<Professional, $this> */
    public function professional(): BelongsTo
    {
        return $this->belongsTo(Professional::class);
    }
}

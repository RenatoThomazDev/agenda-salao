<?php

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Professional;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

function service(string $name, int $minutes, int $cents = 5000): Service
{
    return Service::create([
        'name' => $name,
        'category' => 'Cabelo',
        'duration_minutes' => $minutes,
        'price_cents' => $cents,
    ]);
}

/**
 * @param  list<Service>  $services
 * @param  list<array{string, string}>  $periods  expediente de terça-feira
 */
function professional(string $name, array $services, array $periods = [['09:00', '12:00']]): Professional
{
    $professional = Professional::create(['name' => $name]);
    $professional->services()->attach(collect($services)->pluck('id'));

    foreach ($periods as [$start, $end]) {
        $professional->workHours()->create(['weekday' => 2, 'starts_at' => $start, 'ends_at' => $end]);
    }

    return $professional;
}

function booked(
    Professional $professional,
    string $start,
    string $end,
    AppointmentStatus $status = AppointmentStatus::Confirmed,
): Appointment {
    return $professional->appointments()->create([
        'client_name' => 'Marina',
        'client_phone' => '11000000000',
        'starts_at' => CarbonImmutable::parse($start),
        'ends_at' => CarbonImmutable::parse($end),
        'status' => $status,
    ]);
}

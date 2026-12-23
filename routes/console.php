<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('demo:reset')->dailyAt('04:00')->when(fn () => config('demo.enabled'));

// Às 10h: cedo o bastante para dar tempo de remarcar, sem acordar ninguém.
Schedule::command('reminders:send')->dailyAt('10:00');

<?php

use Illuminate\Support\Facades\Schedule;

// De hora em hora: o que um visitante bagunçar dura pouco. Aos 30 minutos, para não coincidir com os lembretes.
Schedule::command('demo:reset')->hourlyAt(30)->when(fn () => config('demo.enabled'));

// Às 10h: cedo o bastante para dar tempo de remarcar, sem acordar ninguém.
Schedule::command('reminders:send')->dailyAt('10:00');

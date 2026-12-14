<?php

use Illuminate\Support\Facades\Schedule;

// Автоматическое закрытие регистрации — каждую минуту
Schedule::command('events:close-registrations')->everyMinute()->withoutOverlapping();

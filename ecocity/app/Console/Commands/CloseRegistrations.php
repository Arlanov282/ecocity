<?php

namespace App\Console\Commands;

use App\Services\EventStatusService;
use Illuminate\Console\Command;

class CloseRegistrations extends Command
{
    protected $signature = 'events:close-registrations';

    protected $description = 'Закрывает регистрацию на мероприятия, у которых закончился период регистрации';

    public function handle(EventStatusService $service): int
    {
        $count = $service->closeExpiredRegistrations();
        $this->info("Обработано мероприятий: {$count}");

        return self::SUCCESS;
    }
}

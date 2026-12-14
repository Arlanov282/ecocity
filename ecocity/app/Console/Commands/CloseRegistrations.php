<?php

namespace App\Console\Commands;

use App\Services\EventStatusService;
use Illuminate\Console\Command;

class CloseRegistrations extends Command
{
    protected $signature = 'events:close-registrations';

    protected $description = 'Закрывает регистрацию на мероприятия с истёкшим периодом регистрации (идемпотентно)';

    public function handle(EventStatusService $service): int
    {
        $count = $service->closeDueRegistrations();
        $this->info("Обработано мероприятий: {$count}");

        return self::SUCCESS;
    }
}

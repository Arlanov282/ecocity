<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Демонстрационные данные строго по Приложению А.
     * LoadTestSeeder по умолчанию не вызывается: php artisan db:seed --class=LoadTestSeeder
     */
    public function run(): void
    {
        $this->call([
            DirectionSeeder::class,
            DemoSeeder::class,
        ]);
    }
}

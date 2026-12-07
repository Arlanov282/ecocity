<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Демонстрационные данные строго по Приложению А. */
    public function run(): void
    {
        SeedClock::reset();

        $this->call([
            DirectionSeeder::class,
            UserSeeder::class,
            TeamSeeder::class,
            EventSeeder::class,
            VolunteerApplicationSeeder::class,
            NotificationSeeder::class,
        ]);
    }
}

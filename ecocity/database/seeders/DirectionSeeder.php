<?php

namespace Database\Seeders;

use App\Models\Direction;
use Illuminate\Database\Seeder;

class DirectionSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['parks', 'Уборка парков и скверов', 'Очищаем зелёные зоны от мусора, листвы и сухих веток.', 'event-park.jpg'],
            ['water', 'Очистка берегов водоёмов', 'Собираем пластик и бытовые отходы на берегах рек и озёр.', 'event-river.jpg'],
            ['streets', 'Уборка городских улиц', 'Приводим в порядок дворы, улицы и общественные пространства.', 'event-street.jpg'],
            ['greening', 'Озеленение территорий', 'Высаживаем деревья, кустарники и цветы и ухаживаем за посадками.', 'event-greening.jpg'],
        ];
        foreach ($rows as $i => [$slug, $name, $description, $image]) {
            Direction::create(['slug' => $slug, 'name' => $name, 'description' => $description, 'placeholder' => $image, 'sort' => $i + 1]);
        }
    }
}

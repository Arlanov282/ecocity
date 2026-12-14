<?php

namespace Database\Seeders;

use App\Models\Direction;
use Illuminate\Database\Seeder;

class DirectionSeeder extends Seeder
{
    public function run(): void
    {
        $directions = [
            ['parks', 'Уборка парков и скверов', 'Очищаем зелёные зоны от мусора, листвы и сухих веток.', 'tree', 'parks.jpg'],
            ['water', 'Очистка берегов водоёмов', 'Собираем пластик и бытовые отходы на берегах рек и озёр.', 'water', 'water.jpg'],
            ['streets', 'Уборка городских улиц', 'Приводим в порядок дворы, улицы и общественные пространства.', 'broom', 'streets.jpg'],
            ['greening', 'Озеленение территорий', 'Высаживаем деревья, кустарники и цветы и ухаживаем за посадками.', 'sprout', 'greening.jpg'],
        ];

        foreach ($directions as $i => [$slug, $name, $description, $icon, $placeholder]) {
            Direction::updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'description' => $description,
                'icon' => $icon,
                'placeholder' => $placeholder,
                'sort' => $i + 1,
            ]);
        }
    }
}

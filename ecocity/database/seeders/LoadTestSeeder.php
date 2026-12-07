<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Нагрузочные данные (не вызывается по умолчанию):
 * php artisan db:seed --class=LoadTestSeeder
 * 2000 пользователей, 300 команд, 200 мероприятий с регистрациями.
 */
class LoadTestSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $hash = Hash::make('loadpass1');
        $directions = DB::table('directions')->pluck('id')->all();
        $adminId = DB::table('users')->where('role', 'admin')->value('id');

        // Пользователи.
        $firstUserId = (int) DB::table('users')->max('id') + 1;
        foreach (array_chunk(range(1, 2000), 500) as $chunk) {
            DB::table('users')->insert(array_map(fn ($i) => [
                'name' => "Волонтёр Нагрузочный {$i}",
                'email' => "load{$i}@ecocity.test",
                'phone' => sprintf('+7777%07d', $i),
                'password' => $hash,
                'role' => 'user',
                'created_at' => $now->copy()->subMinutes($i),
                'updated_at' => $now,
            ], $chunk));
        }
        $userIds = DB::table('users')->where('id', '>=', $firstUserId)->orderBy('id')->pluck('id')->all();

        // 300 команд по 5 участников (первые 1500 пользователей).
        $teamRows = [];
        for ($t = 1; $t <= 300; $t++) {
            $name = "Нагрузочная команда {$t}";
            $teamRows[] = ['name' => $name, 'name_key' => mb_strtolower($name), 'description' => 'Тестовая команда', 'created_by' => $userIds[($t - 1) * 5], 'created_at' => $now, 'updated_at' => $now];
        }
        DB::table('teams')->insert($teamRows);
        $teamIds = DB::table('teams')->where('name', 'like', 'Нагрузочная команда %')->orderBy('id')->pluck('id')->all();

        $members = [];
        foreach ($teamIds as $idx => $teamId) {
            for ($k = 0; $k < 5; $k++) {
                $members[] = ['team_id' => $teamId, 'user_id' => $userIds[$idx * 5 + $k], 'is_captain' => $k === 0, 'joined_at' => $now->copy()->subDays(60), 'created_at' => $now, 'updated_at' => $now];
            }
        }
        foreach (array_chunk($members, 500) as $chunk) {
            DB::table('team_members')->insert($chunk);
        }

        // 200 мероприятий; у каждого — 4 команды. Команды не пересекаются по времени: мероприятия в разные дни.
        $statuses = ['open', 'closed', 'completed'];
        for ($e = 1; $e <= 200; $e++) {
            $status = $statuses[$e % 3];
            $offset = $status === 'completed' ? -$e : $e + 3;
            $start = $now->copy()->addDays($offset)->setTime(5, 0);
            $eventId = DB::table('events')->insertGetId([
                'title' => "Нагрузочное мероприятие {$e}",
                'direction_id' => $directions[$e % count($directions)],
                'description' => str_repeat('Описание нагрузочного мероприятия. ', 3),
                'starts_at' => $start,
                'ends_at' => $start->copy()->addHours(3),
                'address' => 'г. Астана, тестовый адрес '.$e,
                'capacity' => 40,
                'registration_starts_at' => $start->copy()->subDays(10),
                'registration_ends_at' => $status === 'open' ? $start->copy()->subDay() : $start->copy()->subDays(2),
                'status' => $status,
                'version' => 1,
                'created_by' => $adminId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $regMembers = [];
            for ($k = 0; $k < 4; $k++) {
                $teamIndex = ($e * 4 + $k) % 300;
                $regId = DB::table('event_registrations')->insertGetId([
                    'event_id' => $eventId, 'team_id' => $teamIds[$teamIndex], 'status' => 'confirmed',
                    'team_size' => 5, 'confirmed_at' => $now, 'created_at' => $now, 'updated_at' => $now,
                ]);
                for ($m = 0; $m < 5; $m++) {
                    $regMembers[] = [
                        'event_registration_id' => $regId,
                        'user_id' => $userIds[$teamIndex * 5 + $m],
                        'attended' => $status === 'completed' ? (($m + $e) % 4 !== 0) : null,
                        'created_at' => $now, 'updated_at' => $now,
                    ];
                }
            }
            DB::table('registration_members')->insert($regMembers);
        }
    }
}

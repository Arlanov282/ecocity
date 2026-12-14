<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Нагрузочные данные: 2000 пользователей, 300 команд, 200 мероприятий с регистрациями.
 * Не вызывается по умолчанию: php artisan db:seed --class=LoadTestSeeder
 * (выполнять после migrate:fresh --seed). Вставка пакетами — без моделей и событий.
 */
class LoadTestSeeder extends Seeder
{
    public function run(): void
    {
        $now = CarbonImmutable::now();
        $password = Hash::make('loadpass1');
        $directions = DB::table('directions')->pluck('id')->all();
        $adminId = DB::table('users')->where('role', 'admin')->value('id');

        // --- Пользователи ---
        $startUser = (int) DB::table('users')->max('id');
        $rows = [];
        for ($i = 1; $i <= 2000; $i++) {
            $created = $now->subMinutes(2000 * 60 - $i * 30);
            $rows[] = [
                'name' => 'Нагрузочный пользователь '.$i,
                'email' => sprintf('load%04d@ecocity.test', $i),
                'phone' => sprintf('+7779%07d', $i),
                'password' => $password,
                'role' => 'user',
                'is_blocked' => $i % 97 === 0,
                'must_change_password' => false,
                'created_at' => $created,
                'updated_at' => $created,
            ];
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('users')->insert($chunk);
        }
        $userIds = DB::table('users')->where('id', '>', $startUser)->orderBy('id')->pluck('id')->all();

        // --- Команды: 300 команд по 2–6 участников ---
        $startTeam = (int) DB::table('teams')->max('id');
        $rows = [];
        for ($t = 1; $t <= 300; $t++) {
            $rows[] = ['name' => 'Нагрузка '.$t, 'description' => 'Команда для нагрузочного тестирования №'.$t, 'created_at' => $now->subDays(100), 'updated_at' => $now->subDays(100)];
        }
        DB::table('teams')->insert($rows);
        $teamIds = DB::table('teams')->where('id', '>', $startTeam)->orderBy('id')->pluck('id')->all();

        $memberships = [];
        $teamMembers = [];
        $cursor = 0;
        foreach ($teamIds as $k => $teamId) {
            $size = 2 + ($k % 5);
            for ($j = 0; $j < $size; $j++) {
                $uid = $userIds[$cursor++];
                $teamMembers[$teamId][] = $uid;
                $memberships[] = ['team_id' => $teamId, 'user_id' => $uid, 'is_captain' => $j === 0, 'joined_at' => $now->subDays(90)];
            }
        }
        foreach (array_chunk($memberships, 500) as $chunk) {
            DB::table('team_memberships')->insert($chunk);
        }

        // --- Мероприятия: 200 штук, половина в прошлом ---
        $startEvent = (int) DB::table('events')->max('id');
        $rows = [];
        for ($e = 1; $e <= 200; $e++) {
            $offset = $e - 100; // дни относительно сегодня
            $start = $now->addDays($offset)->setTime(10, 0);
            $status = match (true) {
                $offset < -1 => EventStatus::Completed,
                $offset < 3 => EventStatus::Closed,
                $e % 23 === 0 => EventStatus::Cancelled,
                default => EventStatus::Open,
            };
            $rows[] = [
                'title' => 'Нагрузочное мероприятие №'.$e,
                'direction_id' => $directions[$e % count($directions)],
                'description' => str_repeat('Описание нагрузочного мероприятия для проверки производительности списков. ', 2),
                'starts_at' => $start,
                'ends_at' => $start->addHours(3),
                'address' => 'Астана, тестовый адрес '.$e,
                'capacity' => 60,
                'registration_starts_at' => $start->subDays(20),
                'registration_ends_at' => $start->subDays(1),
                'status' => $status->value,
                'version' => 1,
                'created_by' => $adminId,
                'created_at' => $start->subDays(25),
                'updated_at' => $start->subDays(25),
            ];
        }
        DB::table('events')->insert($rows);
        $events = DB::table('events')->where('id', '>', $startEvent)->orderBy('id')->get(['id', 'status', 'starts_at']);

        // --- Регистрации: по 8 команд на мероприятие (без пересечений — у каждой команды своё время) ---
        foreach ($events as $idx => $event) {
            $registrations = [];
            for ($r = 0; $r < 8; $r++) {
                $teamId = $teamIds[($idx * 8 + $r) % count($teamIds)];
                $status = match ($event->status) {
                    'cancelled' => RegistrationStatus::CancelledByEvent,
                    default => $r < 6 ? RegistrationStatus::Confirmed : ($event->status === 'open' ? RegistrationStatus::Waitlist : RegistrationStatus::WaitlistExpired),
                };
                $registrations[] = [
                    'event_id' => $event->id, 'team_id' => $teamId, 'status' => $status->value,
                    'team_size' => count($teamMembers[$teamId]),
                    'waitlisted_at' => $status === RegistrationStatus::Confirmed ? null : $now->subDays(5)->addMinutes($r),
                    'confirmed_at' => $status === RegistrationStatus::Confirmed ? $now->subDays(5) : null,
                    'created_at' => $now->subDays(5), 'updated_at' => $now->subDays(5),
                ];
            }
            DB::table('registrations')->insertOrIgnore($registrations);
        }

        $confirmed = DB::table('registrations')->whereIn('event_id', $events->pluck('id'))->where('status', 'confirmed')->get(['id', 'team_id', 'event_id']);
        $completed = $events->where('status', 'completed')->pluck('id')->flip();
        $members = [];
        foreach ($confirmed as $reg) {
            foreach ($teamMembers[$reg->team_id] as $n => $uid) {
                $members[] = [
                    'registration_id' => $reg->id, 'user_id' => $uid,
                    'attended' => isset($completed[$reg->event_id]) ? ($n % 4 !== 0) : null,
                ];
            }
        }
        foreach (array_chunk($members, 1000) as $chunk) {
            DB::table('registration_members')->insertOrIgnore($chunk);
        }

        $this->command?->info('LoadTestSeeder: 2000 пользователей, 300 команд, 200 мероприятий, '.count($members).' участий.');
    }
}

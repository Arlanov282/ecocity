<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Direction;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventStatusHistory;
use App\Models\RegistrationMember;
use App\Models\Team;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = UserSeeder::admin()->id;
        $dir = Direction::pluck('id', 'slug');

        $events = [
            1 => ['Субботник в Центральном парке', 'parks', EventStatus::Open, [7, '10:00'], [7, '14:00'], -5, 5, 20,
                'г. Астана, Центральный парк, главный вход', ['draft' => -8, 'open' => -5]],
            2 => ['Очистка берега реки Есиль', 'water', EventStatus::Open, [7, '13:00'], [7, '17:00'], -5, 6, 15,
                'г. Астана, набережная реки Есиль, у моста Атырау', ['draft' => -8, 'open' => -5]],
            3 => ['Чистые улицы Старого города', 'streets', EventStatus::Open, [12, '09:00'], [12, '12:00'], -3, 10, 10,
                'г. Астана, ул. Бейбитшилик, от пл. Жастар', ['draft' => -6, 'open' => -3]],
            4 => ['Высадка деревьев в сквере Победы', 'greening', EventStatus::Closed, [2, '10:00'], [2, '15:00'], -10, -1, 30,
                'г. Астана, сквер Победы', ['draft' => -15, 'open' => -10, 'closed' => -1]],
            5 => ['Весенняя уборка набережной', 'water', EventStatus::Completed, [-20, '10:00'], [-20, '13:00'], -35, -22, 25,
                'г. Астана, набережная Есиля, Водно-зелёный бульвар', ['draft' => -40, 'open' => -35, 'closed' => -22, 'completed' => -19]],
            6 => ['Эко-марафон', 'streets', EventStatus::Cancelled, [15, '08:00'], [15, '12:00'], -10, 10, 50,
                'г. Астана, проспект Мангилик Ел', ['draft' => -12, 'open' => -10, 'cancelled' => -1]],
            7 => ['Озеленение школьного двора', 'greening', EventStatus::Draft, [30, '10:00'], [30, '13:00'], 5, 25, 20,
                'г. Астана, школа-лицей № 15, ул. Сарайшык, 9', ['draft' => -2]],
            8 => ['Уборка лесопарка', 'parks', EventStatus::Open, [25, '10:00'], [25, '14:00'], 2, 20, 40,
                'г. Астана, Лесопарк «Жасыл ел», северный вход', ['draft' => -4, 'open' => -3]],
        ];

        $cancelReason = 'Неблагоприятный прогноз погоды: штормовое предупреждение';
        $models = [];

        foreach ($events as $n => [$title, $slug, $status, $start, $end, $regFrom, $regTo, $cap, $address, $history]) {
            $event = new Event([
                'title' => $title,
                'direction_id' => $dir[$slug],
                'description' => $this->description($title),
                'starts_at' => SeedClock::at($start[0], $start[1]),
                'ends_at' => SeedClock::at($end[0], $end[1]),
                'address' => $address,
                'capacity' => $cap,
                'registration_starts_at' => SeedClock::days($regFrom),
                'registration_ends_at' => SeedClock::days($regTo),
            ]);
            $created = SeedClock::days($history['draft']);
            $event->forceFill([
                'status' => $status,
                'cancel_reason' => $status === EventStatus::Cancelled ? $cancelReason : null,
                'version' => count($history),
                'created_by' => $adminId,
                'created_at' => $created,
                'updated_at' => SeedClock::days(max($history)),
            ])->save();

            // Полная цепочка переходов с исполнителем admin@ecocity.wsk.
            $prev = null;
            foreach ($history as $to => $days) {
                EventStatusHistory::create([
                    'event_id' => $event->id,
                    'from_status' => $prev,
                    'to_status' => $to,
                    'user_id' => $adminId,
                    'comment' => match ($to) {
                        'draft' => 'Создание мероприятия',
                        'cancelled' => $cancelReason,
                        default => null,
                    },
                ])->forceFill(['created_at' => SeedClock::days($days)])->save();
                $prev = $to;
            }
            $models[$n] = $event;
        }

        $team = Team::pluck('id', 'name');
        $users = fn (array $range) => array_map(fn ($n) => UserSeeder::id($n), $range);

        // №1: «Зелёный патруль» (5) и «Чистый берег» (7) — подтверждены (занято 12 из 20).
        $this->reg($models[1], $team['Зелёный патруль'], RegistrationStatus::Confirmed, $users(range(1, 5)), -4);
        $this->reg($models[1], $team['Чистый берег'], RegistrationStatus::Confirmed, $users(range(6, 12)), -4);
        // №2: «Эко-десант» (8).
        $this->reg($models[2], $team['Эко-десант'], RegistrationStatus::Confirmed, $users(range(13, 20)), -4);
        // №3: «Эко-десант» (8) подтверждена, «Зелёный патруль» (5) — лист ожидания.
        $this->reg($models[3], $team['Эко-десант'], RegistrationStatus::Confirmed, $users(range(13, 20)), -3);
        $this->reg($models[3], $team['Зелёный патруль'], RegistrationStatus::Waitlist, [], -2, size: 5);
        // №4: «Листопад» (3), «Городские садовники» (2).
        $this->reg($models[4], $team['Листопад'], RegistrationStatus::Confirmed, $users(range(21, 23)), -8);
        $this->reg($models[4], $team['Городские садовники'], RegistrationStatus::Confirmed, $users([24, 25]), -8);
        // №5: снимок «Зелёного патруля» — user01–user04 (user05 вступил позже), «Эко-десант» (8).
        $r = $this->reg($models[5], $team['Зелёный патруль'], RegistrationStatus::Confirmed, $users(range(1, 4)), -30);
        RegistrationMember::where('event_registration_id', $r->id)->update(['attended' => true]);
        $r = $this->reg($models[5], $team['Эко-десант'], RegistrationStatus::Confirmed, $users(range(13, 20)), -30);
        RegistrationMember::where('event_registration_id', $r->id)->update(['attended' => true]);
        RegistrationMember::where('event_registration_id', $r->id)->whereIn('user_id', $users([19, 20]))->update(['attended' => false]);
        // №6: «Чистый берег» — «Отменена в связи с отменой мероприятия».
        $r = $this->reg($models[6], $team['Чистый берег'], RegistrationStatus::CancelledByEvent, $users(range(6, 12)), -9);
        $r->forceFill(['cancelled_at' => SeedClock::days(-1), 'reason' => $cancelReason])->save();
    }

    private function reg(Event $event, int $teamId, RegistrationStatus $status, array $userIds, int $days, ?int $size = null): EventRegistration
    {
        $at = SeedClock::days($days);
        $r = new EventRegistration(['event_id' => $event->id, 'team_id' => $teamId, 'team_size' => $size ?? count($userIds), 'created_by' => null]);
        $r->forceFill([
            'status' => $status,
            'confirmed_at' => $status === RegistrationStatus::Waitlist ? null : $at,
            'waitlisted_at' => $status === RegistrationStatus::Waitlist ? $at : null,
            'created_at' => $at,
            'updated_at' => $at,
        ])->save();
        foreach ($userIds as $id) {
            RegistrationMember::create(['event_registration_id' => $r->id, 'user_id' => $id]);
        }

        return $r;
    }

    private function description(string $title): string
    {
        return "Приглашаем команды волонтёров на мероприятие «{$title}».\n"
            ."Соберёмся у точки сбора за 15 минут до начала, пройдём инструктаж по технике безопасности и получим инвентарь: перчатки, мешки и грабли.\n"
            .'Собранные отходы будут рассортированы и переданы на переработку. Возьмите с собой воду и удобную одежду по погоде.';
    }
}

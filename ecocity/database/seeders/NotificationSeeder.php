<?php

namespace Database\Seeders;

use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotificationSeeder extends Seeder
{
    /** У user01: 2 непрочитанных и 1 прочитанное уведомление. */
    public function run(): void
    {
        $user = User::where('email', 'user01@ecocity.wsk')->firstOrFail();
        $items = [
            ['join_request', 'Новая заявка на вступление в команду «Зелёный патруль» от пользователя '.User::where('email', 'user28@ecocity.wsk')->value('name').'.', -2, null],
            ['registration_confirmed', 'Регистрация команды «Зелёный патруль» на мероприятие «Субботник в Центральном парке» подтверждена.', -4, null],
            ['registration_confirmed', 'Регистрация команды «Зелёный патруль» на мероприятие «Весенняя уборка набережной» подтверждена.', -30, -29],
        ];
        foreach ($items as [$kind, $text, $days, $readDays]) {
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => SystemNotification::class,
                'notifiable_type' => $user->getMorphClass(),
                'notifiable_id' => $user->id,
                'data' => json_encode(['kind' => $kind, 'text' => $text, 'url' => null], JSON_UNESCAPED_UNICODE),
                'read_at' => $readDays !== null ? SeedClock::days($readDays) : null,
                'created_at' => SeedClock::days($days),
                'updated_at' => SeedClock::days($days),
            ]);
        }
    }
}

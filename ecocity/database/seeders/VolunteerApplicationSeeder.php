<?php

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Models\Direction;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VolunteerApplicationSeeder extends Seeder
{
    public function run(): void
    {
        $dir = Direction::pluck('id', 'slug');
        $admin = UserSeeder::admin();
        $user29 = User::where('email', 'user29@ecocity.wsk')->firstOrFail();

        $rows = [
            ['Айгерим Садыкова', 'aigerim.sadykova@example.com', '+77051112233', 'individual', null, 'parks', ['weekend'], ApplicationStatus::Pending, -3],
            ['Данияр Ахметов', 'daniyar.akhmetov@example.com', '+77052223344', 'team', 'Листопад', 'greening', ['weekday_evening', 'weekend'], ApplicationStatus::Pending, -2],
            ['Мария Иванова', 'maria.ivanova@example.com', '+77053334455', 'team', 'Новые лица', 'water', ['weekday_morning'], ApplicationStatus::Pending, -1],
            [$user29->name, $user29->email, $user29->phone, 'individual', null, 'streets', ['weekend'], ApplicationStatus::Approved, -50],
            ['Пётр Сидоров', 'petr.sidorov@example.com', '+77054445566', 'individual', null, 'parks', ['weekday_morning'], ApplicationStatus::Rejected, -6],
        ];

        foreach ($rows as [$name, $email, $phone, $format, $teamName, $slug, $slots, $status, $days]) {
            $app = new VolunteerApplication([
                'full_name' => $name, 'email' => $email, 'phone' => $phone, 'format' => $format,
                'team_name' => $teamName, 'direction_id' => $dir[$slug],
                'comment' => $status === ApplicationStatus::Pending ? 'Хочу участвовать в субботниках.' : null,
                'ip_address' => '127.0.0.1',
            ]);
            $app->forceFill([
                'status' => $status,
                'created_at' => SeedClock::days($days),
                'updated_at' => SeedClock::days($days),
            ]);
            if ($status !== ApplicationStatus::Pending) {
                $app->forceFill(['reviewed_by' => $admin->id, 'reviewed_at' => SeedClock::days($days + 1)]);
            }
            if ($status === ApplicationStatus::Approved) {
                $app->user_id = $user29->id;
            }
            if ($status === ApplicationStatus::Rejected) {
                $app->reject_reason = 'Указаны недостоверные контактные данные.';
            }
            $app->save();

            DB::table('volunteer_application_slots')->insert(array_map(
                fn ($s) => ['volunteer_application_id' => $app->id, 'slot' => $s], $slots));
        }
    }
}

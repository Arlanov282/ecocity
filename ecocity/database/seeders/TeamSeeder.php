<?php

namespace Database\Seeders;

use App\Enums\JoinRequestStatus;
use App\Enums\LeaveReason;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\TeamJoinRequest;
use App\Models\TeamMember;
use Illuminate\Database\Seeder;

class TeamSeeder extends Seeder
{
    public function run(): void
    {
        $teams = [
            // название, капитан, участники, описание
            ['Зелёный патруль', 1, range(1, 5), 'Следим за чистотой парков и скверов левобережья.'],
            ['Чистый берег', 6, range(6, 12), 'Убираем берега Есиля и городских водоёмов.'],
            ['Эко-десант', 13, range(13, 20), 'Быстро выезжаем туда, где нужна помощь.'],
            ['Листопад', 21, range(21, 23), 'Осенние и весенние субботники в скверах.'],
            ['Городские садовники', 24, [24, 25], 'Сажаем деревья и ухаживаем за клумбами.'],
            ['Одиночка', 26, [26], 'Пока в команде один участник — присоединяйтесь!'],
        ];

        foreach ($teams as [$name, $captain, $members, $description]) {
            $team = $this->team($name, $description, $captain, SeedClock::days(-45));
            foreach ($members as $n) {
                // user05 вступил в «Зелёный патруль» в D−10, остальные — в D−40.
                $joined = ($n === 5) ? SeedClock::days(-10) : SeedClock::days(-40);
                $this->member($team, $n, $n === $captain, $joined);
            }
        }

        // «Старая гвардия» — расформирована в D−30, в ней состоял user27.
        $old = $this->team('Старая гвардия', 'Команда ветеранов городских субботников.', 27, SeedClock::days(-60));
        $m = $this->member($old, 27, true, SeedClock::days(-60));
        $m->forceFill(['left_at' => SeedClock::days(-30), 'leave_reason' => LeaveReason::Disbanded])->save();
        $old->forceFill(['disbanded_at' => SeedClock::days(-30)])->save();

        // Заявки на вступление.
        $this->request(27, 'Листопад', JoinRequestStatus::Pending, SeedClock::days(-1));
        $this->request(28, 'Зелёный патруль', JoinRequestStatus::Pending, SeedClock::days(-2));
        $this->request(28, 'Эко-десант', JoinRequestStatus::Pending, SeedClock::days(-2));
        $rejected = $this->request(29, 'Чистый берег', JoinRequestStatus::Rejected, SeedClock::days(-1));
        $rejected->forceFill([
            'decided_at' => SeedClock::hours(-2),
            'decided_by' => UserSeeder::id(6),
            'captain_comment' => 'Команда пока не набирает участников.',
        ])->save();

        // Приглашения «Чистого берега»: активное и просроченное.
        $shore = Team::where('name', 'Чистый берег')->firstOrFail();
        $this->invite($shore, 'TESTINVITE0000000000000000000000000000001', SeedClock::d(), SeedClock::hours((int) config('ecocity.invite_ttl_hours')));
        $this->invite($shore, 'TESTINVITE0000000000000000000000000000002', SeedClock::days(-5), SeedClock::days(-2));
    }

    private function team(string $name, string $description, int $creator, $created): Team
    {
        $team = new Team(['name' => $name, 'description' => $description]);
        $team->forceFill(['created_by' => UserSeeder::id($creator), 'created_at' => $created, 'updated_at' => $created])->save();

        return $team;
    }

    private function member(Team $team, int $n, bool $captain, $joined): TeamMember
    {
        $m = new TeamMember(['team_id' => $team->id, 'user_id' => UserSeeder::id($n), 'joined_at' => $joined]);
        $m->forceFill(['is_captain' => $captain, 'created_at' => $joined, 'updated_at' => $joined])->save();

        return $m;
    }

    private function request(int $n, string $team, JoinRequestStatus $status, $created): TeamJoinRequest
    {
        $r = new TeamJoinRequest(['team_id' => Team::where('name', $team)->value('id'), 'user_id' => UserSeeder::id($n)]);
        $r->forceFill(['status' => $status, 'created_at' => $created, 'updated_at' => $created])->save();

        return $r;
    }

    private function invite(Team $team, string $token, $created, $expires): void
    {
        $invite = new TeamInvite([
            'team_id' => $team->id,
            'created_by' => UserSeeder::id(6),
            'token_hash' => TeamInvite::hashToken($token),
            'expires_at' => $expires,
            'max_uses' => (int) config('ecocity.invite_max_uses'),
        ]);
        $invite->forceFill(['uses' => 0, 'created_at' => $created, 'updated_at' => $created])->save();
    }
}

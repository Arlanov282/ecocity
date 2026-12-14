<?php

namespace Tests\Feature;

use App\Enums\JoinRequestStatus;
use App\Enums\RegistrationStatus;
use App\Models\JoinRequest;
use App\Models\Registration;
use App\Models\RegistrationMember;
use App\Models\Team;
use App\Models\TeamMembership;
use Tests\TestCase;

class MembershipTest extends TestCase
{
    private function pendingRequest(int $user, string $team): JoinRequest
    {
        return JoinRequest::where('user_id', $this->user($user)->id)->where('team_id', $this->team($team)->id)
            ->where('status', JoinRequestStatus::Pending->value)->firstOrFail();
    }

    /** Сценарий 5 + тест 16: одобрение заявки обновляет регистрации и аннулирует остальные заявки. */
    public function test_joining_team_updates_registrations_and_annuls_other_requests(): void
    {
        $request = $this->pendingRequest(28, 'Зелёный патруль');
        $other = $this->pendingRequest(28, 'Эко-десант');

        $this->actingAs($this->user(1))->post('/requests/'.$request->id.'/approve')->assertSessionHas('success');

        $team = $this->team('Зелёный патруль');
        $this->assertSame(6, $team->activeMemberships()->count());
        $this->assertSame(13, $this->event(1)->occupiedSeats());
        $waitlist = Registration::where('event_id', $this->event(3)->id)->where('team_id', $team->id)->first();
        $this->assertSame(RegistrationStatus::Waitlist, $waitlist->status);
        $this->assertSame(6, $waitlist->team_size);
        $this->assertSame(JoinRequestStatus::Annulled, $other->fresh()->status);
        $this->assertSame(JoinRequestStatus::Approved, $request->fresh()->status);
        // Снимок завершённого мероприятия №5 не изменился
        $this->assertSame(4, RegistrationMember::whereHas('registration', fn ($q) => $q->where('event_id', $this->event(5)->id)->where('team_id', $team->id))->count());
    }

    /** 12. Одобрение заявки, превышающее лимит мероприятия, блокируется, и ничего не изменяется. */
    public function test_approval_exceeding_event_limit_is_blocked_and_rolled_back(): void
    {
        $event = $this->event(1);
        $event->forceFill(['capacity' => 12])->save(); // занято 12 из 12
        $request = $this->pendingRequest(28, 'Зелёный патруль');
        $other = $this->pendingRequest(28, 'Эко-десант');
        $notificationsBefore = \DB::table('notifications')->count();

        $this->actingAs($this->user(1))->post('/requests/'.$request->id.'/approve')
            ->assertSessionHas('error', __('messages.roster_no_seats', ['event' => $event->title, 'available' => 0, 'required' => 1]));

        $this->assertSame(5, $this->team('Зелёный патруль')->activeMemberships()->count());
        $this->assertSame(JoinRequestStatus::Pending, $request->fresh()->status);
        $this->assertSame(JoinRequestStatus::Pending, $other->fresh()->status);
        $this->assertSame(12, $event->fresh()->occupiedSeats());
        $this->assertSame(5, Registration::where('event_id', $this->event(3)->id)->where('team_id', $this->team('Зелёный патруль')->id)->first()->team_size);
        $this->assertSame($notificationsBefore, \DB::table('notifications')->count());
    }

    /** Сценарий 6: одобрение в команду, зарегистрированную на мероприятие с закрытой регистрацией. */
    public function test_approval_blocked_by_closed_registration(): void
    {
        $request = $this->pendingRequest(27, 'Листопад');
        $this->actingAs($this->user(21))->post('/requests/'.$request->id.'/approve')
            ->assertSessionHas('error', __('messages.roster_closed', ['event' => 'Высадка деревьев в сквере Победы']));
        $this->assertSame(3, $this->team('Листопад')->activeMemberships()->count());
        $this->assertSame(JoinRequestStatus::Pending, $request->fresh()->status);
    }

    /** 13. Выход участника из команды, зарегистрированной на мероприятие с закрытой регистрацией, блокируется. */
    public function test_leaving_team_registered_on_closed_event_is_blocked(): void
    {
        $team = $this->team('Листопад');
        $this->actingAs($this->user(22))->post('/teams/'.$team->id.'/leave')
            ->assertSessionHas('error', __('messages.roster_closed', ['event' => 'Высадка деревьев в сквере Победы']));
        $this->assertTrue($this->user(22)->isMemberOf($team));
    }

    /** 14. Капитан не может покинуть команду с другими участниками; единственный участник расформировывает команду. */
    public function test_captain_cannot_leave_but_single_member_disbands(): void
    {
        $team = $this->team('Зелёный патруль');
        $this->actingAs($this->user(1))->post('/teams/'.$team->id.'/leave')
            ->assertSessionHas('error', __('messages.captain_cannot_leave'));
        $this->assertTrue($this->user(1)->isCaptainOf($team));

        $single = $this->team('Одиночка');
        $this->actingAs($this->user(26))->post('/teams/'.$single->id.'/leave')->assertSessionHas('success');
        $this->assertNotNull($single->fresh()->disbanded_at);
        $this->assertNull($this->user(26)->fresh()->activeMembership);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $single->id, 'user_id' => $this->user(26)->id, 'end_reason' => 'disbanded']);
    }

    public function test_member_leave_updates_registration_and_waitlist(): void
    {
        $team = $this->team('Чистый берег'); // 7 человек, подтверждена на №1
        $this->actingAs($this->user(12))->post('/teams/'.$team->id.'/leave')->assertSessionHas('success');
        $this->assertSame(11, $this->event(1)->occupiedSeats());
        $this->assertDatabaseHas('team_memberships', ['user_id' => $this->user(12)->id, 'end_reason' => 'left']);
    }

    /** 16. Вступление в команду аннулирует остальные заявки пользователя (через приглашение). */
    public function test_joining_by_invite_annuls_other_requests(): void
    {
        $this->actingAs($this->user(28))->post('/invite/TESTINVITE0000000000000000000000000000001')->assertSessionHas('success');

        $this->assertTrue($this->user(28)->isMemberOf($this->team('Чистый берег')));
        $this->assertSame(0, JoinRequest::where('user_id', $this->user(28)->id)->where('status', 'pending')->count());
        $this->assertSame(2, JoinRequest::where('user_id', $this->user(28)->id)->where('status', 'annulled')->count());
    }

    public function test_reapply_after_rejection_waits_for_cooldown(): void
    {
        $team = $this->team('Чистый берег');
        $response = $this->actingAs($this->user(29))->post('/teams/'.$team->id.'/requests');
        $this->assertStringStartsWith('Повторно подать заявку в команду «Чистый берег» можно после', session('error'));

        config(['ecocity.reapply_cooldown_hours' => 1]);
        $this->actingAs($this->user(29))->post('/teams/'.$team->id.'/requests')->assertSessionHas('success');
    }

    public function test_team_name_is_unique_case_and_space_insensitive(): void
    {
        $this->actingAs($this->user(27))->post('/teams', ['name' => '  зелёный   ПАТРУЛЬ '])
            ->assertSessionHasErrors(['name' => __('messages.team_name_taken')]);
        // Название расформированной команды можно использовать снова
        $this->actingAs($this->user(27))->post('/teams', ['name' => 'старая  гвардия'])->assertSessionHasNoErrors();
        $this->assertSame(2, Team::where('name', 'like', '%гвардия%')->count());
    }

    public function test_user_in_team_cannot_create_team_and_admin_gets_403(): void
    {
        $this->actingAs($this->user(2))->post('/teams', ['name' => 'Новая команда'])
            ->assertSessionHas('error', __('messages.already_in_team', ['team' => 'Зелёный патруль']));
        $this->actingAs($this->admin())->get('/teams/new')->assertForbidden();
    }

    public function test_transfer_captain_requires_password(): void
    {
        $team = $this->team('Зелёный патруль');
        $this->actingAs($this->user(1))->put('/teams/'.$team->id.'/captain', ['user_id' => $this->user(2)->id, 'current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($this->user(1))->put('/teams/'.$team->id.'/captain', ['user_id' => $this->user(2)->id, 'current_password' => 'userpass1'])
            ->assertSessionHas('success');
        $this->assertTrue($this->user(2)->fresh()->isCaptainOf($team));
        $this->assertSame(1, TeamMembership::where('team_id', $team->id)->whereNull('left_at')->where('is_captain', true)->count());
    }

    public function test_blocking_captain_with_members_is_refused(): void
    {
        $this->actingAs($this->admin())->post('/users/'.$this->user(1)->id.'/block', ['reason' => 'Проверка блокировки'])
            ->assertSessionHas('error', __('messages.captain_block_transfer', ['team' => 'Зелёный патруль']));
        $this->assertFalse($this->user(1)->fresh()->is_blocked);

        $this->actingAs($this->admin())->post('/users/'.$this->user(26)->id.'/block', ['reason' => 'Проверка блокировки'])->assertSessionHas('success');
        $this->assertNotNull($this->team('Одиночка')->fresh()->disbanded_at);
    }
}

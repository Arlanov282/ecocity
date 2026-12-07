<?php

namespace Tests\Feature;

use App\Enums\JoinRequestStatus;
use App\Models\EventRegistration;
use App\Models\RegistrationMember;
use App\Models\TeamJoinRequest;
use App\Models\TeamMember;
use App\Services\EventRegistrationService;

class TeamTest extends EcoTestCase
{
    private function pendingRequest(int $user, string $team): TeamJoinRequest
    {
        return TeamJoinRequest::where('user_id', $this->u($user)->id)
            ->where('team_id', $this->team($team)->id)->where('status', 'pending')->firstOrFail();
    }

    /** 12. Одобрение заявки, превышающее лимит мероприятия, блокируется, и ничего не меняется. */
    public function test_approval_exceeding_event_limit_is_rolled_back(): void
    {
        $event = $this->event(1);
        $event->forceFill(['capacity' => 12])->save(); // занято 12 → свободных мест нет
        $request = $this->pendingRequest(28, 'Зелёный патруль');
        $other = $this->pendingRequest(28, 'Эко-десант');
        $membersBefore = RegistrationMember::count();

        $this->actingAs($this->u(1))->post("/requests/{$request->id}/approve")
            ->assertSessionHas('error', __('messages.composition_limit', ['event' => self::EVENTS[1], 'available' => 0, 'required' => 1]));

        $this->assertNull(TeamMember::where('user_id', $this->u(28)->id)->whereNull('left_at')->first());
        $this->assertSame(JoinRequestStatus::Pending, $request->fresh()->status);
        $this->assertSame(JoinRequestStatus::Pending, $other->fresh()->status);
        $this->assertSame($membersBefore, RegistrationMember::count());
        $this->assertSame(5, $this->team('Зелёный патруль')->activeMembers()->count());
    }

    /** 13. Выход из команды, зарегистрированной на мероприятие с закрытой регистрацией, блокируется. */
    public function test_leave_team_registered_on_closed_event_is_blocked(): void
    {
        $team = $this->team('Листопад');
        $this->actingAs($this->u(22))->post("/teams/{$team->id}/leave")
            ->assertSessionHas('error', __('messages.composition_closed', ['event' => self::EVENTS[4]]));
        $this->assertTrue($this->u(22)->activeMembership()->exists());
    }

    public function test_captain_approval_blocked_by_closed_event(): void
    {
        $request = $this->pendingRequest(27, 'Листопад');
        $this->actingAs($this->u(21))->post("/requests/{$request->id}/approve")
            ->assertSessionHas('error', __('messages.composition_closed', ['event' => self::EVENTS[4]]));
        $this->assertSame(3, $this->team('Листопад')->activeMembers()->count());
    }

    /** 14. Капитан не может покинуть команду с участниками; единственный участник расформировывает команду. */
    public function test_captain_leave_rules(): void
    {
        $green = $this->team('Зелёный патруль');
        $this->actingAs($this->u(1))->post("/teams/{$green->id}/leave")
            ->assertSessionHas('error', __('messages.captain_cannot_leave'));
        $this->assertTrue($this->u(1)->activeMembership()->exists());

        $solo = $this->team('Одиночка');
        $this->actingAs($this->u(26))->post("/teams/{$solo->id}/leave")->assertSessionHas('success');
        $this->assertNotNull($solo->fresh()->disbanded_at);
        $this->assertFalse($this->u(26)->activeMembership()->exists());
    }

    /** 16. Вступление в команду аннулирует остальные заявки пользователя. */
    public function test_joining_team_annuls_other_requests(): void
    {
        $request = $this->pendingRequest(28, 'Зелёный патруль');
        $other = $this->pendingRequest(28, 'Эко-десант');

        $this->actingAs($this->u(1))->post("/requests/{$request->id}/approve")->assertSessionHas('success');

        $this->assertSame(JoinRequestStatus::Approved, $request->fresh()->status);
        $this->assertSame(JoinRequestStatus::Annulled, $other->fresh()->status);
        $this->assertSame(6, $this->team('Зелёный патруль')->activeMembers()->count());
        // Сценарий 5: занято 13 на №1, размер в листе ожидания №3 — 6.
        $this->assertSame(13, app(EventRegistrationService::class)->occupiedSeats($this->event(1)->id));
        $this->assertSame(6, EventRegistration::where('event_id', $this->event(3)->id)
            ->where('team_id', $this->team('Зелёный патруль')->id)->value('team_size'));
    }

    public function test_reapply_cooldown(): void
    {
        $team = $this->team('Чистый берег');
        $this->actingAs($this->u(29))->post("/teams/{$team->id}/requests")
            ->assertSessionHas('error');
        $this->assertSame(0, TeamJoinRequest::where('user_id', $this->u(29)->id)->where('status', 'pending')->count());
    }
}

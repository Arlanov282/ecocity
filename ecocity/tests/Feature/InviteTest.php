<?php

namespace Tests\Feature;

use App\Models\Invite;
use Tests\TestCase;

class InviteTest extends TestCase
{
    private const ACTIVE = 'TESTINVITE0000000000000000000000000000001';

    private const EXPIRED = 'TESTINVITE0000000000000000000000000000002';

    /** 15. Просроченное и исчерпанное приглашения не работают. */
    public function test_expired_and_exhausted_invites_do_not_work(): void
    {
        $this->get('/invite/'.self::EXPIRED)->assertNotFound()->assertSee(__('messages.invite_invalid'));
        $this->actingAs($this->user(28))->post('/invite/'.self::EXPIRED)->assertNotFound();

        Invite::where('token_hash', Invite::hashToken(self::ACTIVE))->update(['uses' => 5]);
        $this->get('/invite/'.self::ACTIVE)->assertNotFound()->assertSee(__('messages.invite_invalid'));
        $this->actingAs($this->user(28))->post('/invite/'.self::ACTIVE)->assertNotFound();
        $this->assertNull($this->user(28)->fresh()->activeMembership);

        $this->get('/invite/unknown-token-unknown-token-unknown-token-123')->assertNotFound();
    }

    /** 15. После регистрации по приглашению пользователь возвращается на страницу приглашения. */
    public function test_after_registration_user_returns_to_invite_page(): void
    {
        $this->get('/invite/'.self::ACTIVE)->assertOk()->assertSee('Чистый берег')->assertSee('Войти');

        $this->post('/register', [
            'name' => 'Новый Волонтёр',
            'phone' => '87075554433',
            'email' => 'new.volunteer@example.kz',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/invite/'.self::ACTIVE);

        $this->post('/invite/'.self::ACTIVE)->assertRedirect();
        $invite = Invite::where('token_hash', Invite::hashToken(self::ACTIVE))->first();
        $this->assertSame(1, $invite->uses);
        $this->assertTrue(auth()->user()->fresh()->isMemberOf($this->team('Чистый берег')));
    }

    public function test_only_hash_is_stored_and_admin_gets_403(): void
    {
        $this->assertDatabaseMissing('invites', ['token_hash' => self::ACTIVE]);
        $this->assertDatabaseHas('invites', ['token_hash' => hash('sha256', self::ACTIVE)]);
        $this->actingAs($this->admin())->get('/invite/'.self::ACTIVE)->assertForbidden();
    }

    public function test_captain_creates_invite_and_sees_link_once(): void
    {
        $team = $this->team('Чистый берег');
        $response = $this->actingAs($this->user(6))->post('/teams/'.$team->id.'/invites');
        $token = session('invite_token');
        $this->assertGreaterThanOrEqual(40, strlen($token));
        $this->get('/teams/'.$team->id)->assertSee('/invite/'.$token);
        $this->get('/teams/'.$team->id)->assertDontSee('/invite/'.$token);
    }
}

<?php

namespace Tests\Feature;

use App\Models\TeamInvite;

class InviteTest extends EcoTestCase
{
    /** 15. Просроченное и исчерпанное приглашения не работают; после регистрации — возврат на приглашение. */
    public function test_invites(): void
    {
        $this->get('/invite/TESTINVITE0000000000000000000000000000002')
            ->assertNotFound()->assertSee(__('messages.invite_invalid'));

        $invite = TeamInvite::where('token_hash', TeamInvite::hashToken('TESTINVITE0000000000000000000000000000001'))->firstOrFail();
        $invite->forceFill(['uses' => $invite->max_uses])->save();
        $this->get('/invite/TESTINVITE0000000000000000000000000000001')->assertNotFound();
        $invite->forceFill(['uses' => 0])->save();

        $url = route('invites.show', 'TESTINVITE0000000000000000000000000000001');
        $this->get($url)->assertOk()->assertSee('Чистый берег');
        $this->post('/register', [
            'name' => 'Гость Приглашённый',
            'phone' => '+7 (705) 111-22-33',
            'email' => 'invited@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect($url);

        // Чистый берег зарегистрирован на №1 (свободно 8) — вступление проходит.
        $this->post($url)->assertSessionHas('success');
        $this->assertSame(8, $this->team('Чистый берег')->activeMembers()->count());
        $this->assertSame(1, $invite->fresh()->uses);
    }
}

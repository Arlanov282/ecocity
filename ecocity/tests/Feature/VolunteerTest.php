<?php

namespace Tests\Feature;

use App\Mail\TemporaryPasswordMail;
use App\Models\TeamJoinRequest;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Support\Facades\Mail;

class VolunteerTest extends EcoTestCase
{
    /** 17. Одобрение заявки волонтёра создаёт пользователя, отправляет письмо и заявку в существующую команду. */
    public function test_approve_application_creates_user_mail_and_join_request(): void
    {
        Mail::fake();
        $application = VolunteerApplication::where('team_name', 'Листопад')->where('status', 'pending')->firstOrFail();

        $this->actingAs($this->admin())->post("/applications/{$application->id}/approve")->assertSessionHas('success');

        $user = User::where('email', $application->email)->firstOrFail();
        $this->assertTrue($user->must_change_password);
        $this->assertSame('approved', $application->fresh()->status->value);
        Mail::assertSent(TemporaryPasswordMail::class, fn ($mail) => $mail->hasTo($application->email) && strlen($mail->password) === 12);
        $this->assertTrue(TeamJoinRequest::where('user_id', $user->id)
            ->where('team_id', $this->team('Листопад')->id)->where('status', 'pending')->exists());
    }

    public function test_application_cannot_be_reviewed_twice(): void
    {
        Mail::fake();
        $application = VolunteerApplication::where('status', 'pending')->firstOrFail();
        $admin = $this->admin();
        $this->actingAs($admin)->post("/applications/{$application->id}/reject", ['reason' => 'Недостаточно информации в заявке'])->assertSessionHas('success');
        $this->actingAs($admin)->post("/applications/{$application->id}/approve")
            ->assertSessionHas('error', __('messages.application_reviewed', ['id' => $application->id]));
    }

    public function test_volunteer_form_creates_application(): void
    {
        $this->post('/volunteer', [
            'full_name' => 'Асхат Нурпеисов',
            'email' => 'askhat@example.com',
            'phone' => '8 701 222 33 44',
            'format' => 'individual',
            'team_name' => 'Игнорируется',
            'direction_id' => 1,
            'slots' => ['weekend'],
            'consent' => '1',
        ])->assertRedirect('/volunteer/thanks');

        $this->assertDatabaseHas('volunteer_applications', ['email' => 'askhat@example.com', 'phone' => '+77012223344', 'team_name' => null]);
    }
}

<?php

namespace Tests\Feature;

use App\Enums\JoinRequestStatus;
use App\Mail\TemporaryPasswordMail;
use App\Mail\VolunteerRejectedMail;
use App\Models\JoinRequest;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class VolunteerApplicationTest extends TestCase
{
    private function payload(array $override = []): array
    {
        return array_merge([
            'full_name' => 'Арман Сериков',
            'email' => 'arman.serikov@example.kz',
            'phone' => '8 (705) 777-88-99',
            'format' => 'team',
            'team_name' => 'Листопад',
            'direction_id' => 1,
            'time_slots' => ['weekend'],
            'consent' => '1',
        ], $override);
    }

    /** 17. Одобрение заявки волонтёра создаёт пользователя, отправляет письмо и создаёт заявку в существующую команду. */
    public function test_approval_creates_user_sends_mail_and_creates_team_request(): void
    {
        Mail::fake();
        $application = VolunteerApplication::where('team_name', 'Листопад')->firstOrFail();

        $this->actingAs($this->admin())->post('/applications/'.$application->id.'/approve')
            ->assertRedirect('/applications/'.$application->id)
            ->assertSessionHas('success');

        $user = User::where('email', $application->email)->firstOrFail();
        $this->assertTrue($user->must_change_password);
        $this->assertSame('approved', $application->fresh()->status->value);
        Mail::assertSent(TemporaryPasswordMail::class, fn ($mail) => $mail->hasTo($user->email) && strlen($mail->temporaryPassword) === 12);
        $this->assertTrue(JoinRequest::where('user_id', $user->id)->where('team_id', $this->team('Листопад')->id)
            ->where('status', JoinRequestStatus::Pending->value)->exists());
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $this->user(21)->id]); // капитан «Листопада»
    }

    public function test_approval_warns_when_team_not_found_and_cannot_be_repeated(): void
    {
        Mail::fake();
        $application = VolunteerApplication::where('team_name', 'Новые лица')->firstOrFail();
        $this->actingAs($this->admin())->post('/applications/'.$application->id.'/approve')
            ->assertSessionHas('warnings');
        $this->actingAs($this->admin())->post('/applications/'.$application->id.'/approve')
            ->assertSessionHas('error', __('messages.application_already_reviewed', ['id' => $application->id]));
    }

    public function test_reject_requires_reason_and_sends_mail(): void
    {
        Mail::fake();
        $application = VolunteerApplication::where('status', 'pending')->firstOrFail();
        $this->actingAs($this->admin())->post('/applications/'.$application->id.'/reject', ['reason' => 'мало'])->assertSessionHasErrors('reason');
        $this->actingAs($this->admin())->post('/applications/'.$application->id.'/reject', ['reason' => 'Набор волонтёров временно закрыт'])->assertSessionHas('success');
        Mail::assertSent(VolunteerRejectedMail::class);
    }

    public function test_guest_submits_application(): void
    {
        $this->post('/volunteer', $this->payload())->assertRedirect('/volunteer/thanks');
        $this->assertDatabaseHas('volunteer_applications', ['email' => 'arman.serikov@example.kz', 'phone' => '+77057778899', 'team_name' => 'Листопад', 'status' => 'pending']);
        $this->get('/volunteer/thanks')->assertSee('Номер вашей заявки');
    }

    public function test_individual_format_ignores_team_name_and_validation_keeps_values(): void
    {
        $this->post('/volunteer', $this->payload(['format' => 'individual', 'email' => 'solo@example.kz']))->assertRedirect('/volunteer/thanks');
        $this->assertDatabaseHas('volunteer_applications', ['email' => 'solo@example.kz', 'team_name' => null]);

        $this->from('/volunteer')->post('/volunteer', $this->payload(['full_name' => 'Арман', 'time_slots' => [], 'email' => 'x@example.kz']))
            ->assertRedirect('/volunteer')->assertSessionHasErrors(['full_name', 'time_slots']);
        $html = $this->get('/volunteer')->assertSee('value="x@example.kz"', false)->assertSee('id="full_name-error"', false)->getContent();
        // Сообщение об ошибке связано с полем через aria-describedby
        $this->assertMatchesRegularExpression('/aria-describedby="full_name-hint\s+full_name-error\s*"/', $html);
    }

    public function test_existing_user_email_and_pending_application_are_rejected(): void
    {
        $this->post('/volunteer', $this->payload(['email' => 'USER05@ecocity.wsk']))
            ->assertSessionHasErrors(['email' => __('messages.volunteer_email_registered')]);
        $this->post('/volunteer', $this->payload(['email' => 'aizhan.t@example.kz']))
            ->assertSessionHasErrors(['email' => __('messages.volunteer_application_pending')]);
    }

    public function test_honeypot_pretends_success_but_saves_nothing(): void
    {
        $before = VolunteerApplication::count();
        $this->post('/volunteer', $this->payload(['website' => 'http://spam.example']))->assertRedirect('/volunteer/thanks');
        $this->assertSame($before, VolunteerApplication::count());
    }

    public function test_rate_limit_returns_429(): void
    {
        config(['ecocity.volunteer_form_rate_limit' => 2]);
        for ($i = 1; $i <= 2; $i++) {
            $this->post('/volunteer', $this->payload(['email' => "rate{$i}@example.kz"]))->assertRedirect('/volunteer/thanks');
        }
        $this->post('/volunteer', $this->payload(['email' => 'rate3@example.kz']))->assertStatus(429);
    }
}

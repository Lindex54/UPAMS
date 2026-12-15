<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_form_can_be_opened_from_the_login_page(): void
    {
        $this->get(route('login'))
            ->assertSee(route('password.request'), escape: false);

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Reset your password')
            ->assertSee('Account email address');
    }

    public function test_reset_link_is_sent_to_the_accounts_email_address(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'staff@busitema.ac.ug']);

        $this->post(route('password.email'), [
            'email' => ' STAFF@BUSITEMA.AC.UG ',
        ])->assertSessionHas('status', 'If an account matches that email address, a password reset link has been sent.');

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_unknown_email_receives_the_same_recovery_response(): void
    {
        Notification::fake();

        $this->post(route('password.email'), [
            'email' => 'unknown@busitema.ac.ug',
        ])->assertSessionHas('status', 'If an account matches that email address, a password reset link has been sent.');

        Notification::assertNothingSent();
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        Notification::fake();
        $user = User::factory()->pendingPasswordSetup()->create([
            'email' => 'staff@busitema.ac.ug',
            'password' => 'OldValid26!',
            'remember_token' => 'old-token',
        ]);

        $this->post(route('password.email'), ['email' => $user->email]);

        $token = null;
        Notification::assertSentTo(
            $user,
            ResetPasswordNotification::class,
            function (ResetPasswordNotification $notification) use (&$token): bool {
                $token = $notification->token;

                return true;
            },
        );

        $this->assertIsString($token);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewValid26!',
            'password_confirmation' => 'NewValid26!',
        ]);

        $response
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', __('passwords.reset'));

        $user->refresh();

        $this->assertTrue(Hash::check('NewValid26!', $user->password));
        $this->assertNotSame('old-token', $user->remember_token);
        $this->assertNotNull($user->password_set_at);
    }

    public function test_invalid_reset_token_does_not_change_the_password(): void
    {
        $user = User::factory()->create([
            'email' => 'staff@busitema.ac.ug',
            'password' => 'OldValid26!',
        ]);

        $response = $this->post(route('password.update'), [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'NewValid26!',
            'password_confirmation' => 'NewValid26!',
        ]);

        $response->assertSessionHasErrors('email', __('passwords.token'));

        $this->assertTrue(Hash::check('OldValid26!', $user->fresh()->password));
    }
}

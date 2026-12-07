<?php

use App\Models\Tenant;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('sends an enumeration-safe reset email to an existing account', function () {
    Notification::fake();

    $user = User::factory()->create([
        'email' => 'owner@example.test',
        'name' => '<script>alert("xss")</script>',
    ]);

    $this->postJson('/api/forgot-password', [
        'email' => $user->email,
    ])->assertOk()
        ->assertJsonPath('data', null)
        ->assertJsonPath(
            'message',
            'If an account with that email exists, a password reset link has been sent.',
        );

    Notification::assertSentTo(
        $user,
        ResetPasswordNotification::class,
        function (ResetPasswordNotification $notification, array $channels) use ($user): bool {
            $mail = $notification->toMail($user);
            parse_str((string) parse_url($mail->actionUrl, PHP_URL_QUERY), $query);
            $html = $mail->render();
            $plainText = view($mail->view[1], $mail->data())->render();

            return $channels === ['mail']
                && parse_url($mail->actionUrl, PHP_URL_PATH) === '/reset-password'
                && $query['email'] === $user->email
                && $query['token'] === $notification->token
                && $mail->view === ['emails.password-reset', 'emails.password-reset-text']
                && str_contains($html, 'Hello &lt;script&gt;')
                && ! str_contains($html, '<script>alert')
                && str_contains($plainText, 'Hello &lt;script&gt;');
        },
    );
});

it('returns the same response and sends no email for an unknown account', function () {
    Notification::fake();

    $this->postJson('/api/forgot-password', [
        'email' => 'unknown@example.test',
    ])->assertOk()
        ->assertJsonPath('data', null)
        ->assertJsonPath(
            'message',
            'If an account with that email exists, a password reset link has been sent.',
        );

    Notification::assertNothingSent();
});

it('resets the password in the central and linked tenant user tables', function () {
    Notification::fake();

    $tenant = Tenant::create(['name' => 'Password Reset Restaurant']);

    try {
        $user = User::factory()->create([
            'email' => 'owner@example.test',
            'password' => 'old-password',
        ]);
        $tenant->users()->attach($user);

        $tenant->run(function () use ($tenant, $user): void {
            DB::connection('tenant')->table('users')->insert([
                'id' => $user->id,
                'business_name' => $tenant->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at,
                'password' => $user->password,
                'remember_token' => $user->remember_token,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
            ]);
        });

        $this->postJson('/api/forgot-password', [
            'email' => $user->email,
        ])->assertOk();

        $token = '';

        Notification::assertSentTo(
            $user,
            ResetPasswordNotification::class,
            function (ResetPasswordNotification $notification) use (&$token): bool {
                $token = $notification->token;

                return true;
            },
        );

        $newPassword = 'new-secure-password';

        $this->postJson('/api/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertOk()
            ->assertJsonPath('message', 'Password has been reset successfully.');

        $user->refresh();
        $tenantCredentials = $tenant->run(fn () => DB::connection('tenant')
            ->table('users')
            ->where('id', $user->id)
            ->first(['password', 'remember_token']));

        expect(Hash::check($newPassword, $user->password))->toBeTrue()
            ->and(Hash::check($newPassword, $tenantCredentials->password))->toBeTrue()
            ->and($user->password)->toBe($tenantCredentials->password)
            ->and($user->remember_token)->toBe($tenantCredentials->remember_token);

        $this->postJson('/api/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertUnprocessable();
    } finally {
        $tenant->delete();
    }
});

it('rejects reset requests with invalid password fields', function () {
    $this->postJson('/api/reset-password', [
        'email' => 'owner@example.test',
        'token' => 'invalid-token',
        'password' => 'short',
        'password_confirmation' => 'different',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['password']);
});

it('renders the reset form with the token and email from the link', function () {
    $this->get('/reset-password?token=sample-token&email=owner%40example.test')
        ->assertOk()
        ->assertViewIs('auth.reset-password')
        ->assertSee('sample-token')
        ->assertSee('owner@example.test')
        ->assertSee('/api/reset-password');
});

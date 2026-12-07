<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\Auth;

class SessionAuthenticationService
{
    public function isMasterAdmin(): bool
    {
        return Auth::user()?->is_master_admin ?? false;
    }

    public function authenticate(string $email, string $password, bool $remember): SessionAuthenticationResult
    {
        if (! Auth::attempt([
            'email' => $email,
            'password' => $password,
        ], $remember)) {
            return SessionAuthenticationResult::InvalidCredentials;
        }

        if (! $this->isMasterAdmin()) {
            Auth::logout();

            return SessionAuthenticationResult::NotMasterAdmin;
        }

        return SessionAuthenticationResult::Authenticated;
    }

    public function logout(): void
    {
        Auth::logout();
    }
}

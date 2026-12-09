<?php

namespace App\Services\Api\Auth;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class TokenAuthenticationService
{
    public function issue(string $email, string $password): TokenAuthenticationResult
    {
        $user = User::query()->where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new TokenAuthenticationException(TokenAuthenticationException::INVALID_CREDENTIALS);
        }

        $tenant = $this->resolveTenant($user);

        $user->tokens()->delete();
        $accessToken = $user->createToken('api-token', [
            '*',
            'tenant:'.$tenant->getTenantKey(),
        ]);

        return new TokenAuthenticationResult($user, $tenant, $accessToken);
    }

    public function revoke(PersonalAccessToken $accessToken): void
    {
        $accessToken->delete();
    }

    private function resolveTenant(User $user): Tenant
    {
        if ($user->tenant_id !== null) {
            $tenant = $user->tenants()->whereKey($user->tenant_id)->first();

            if (! $tenant) {
                throw new TokenAuthenticationException(TokenAuthenticationException::RESTAURANT_NOT_FOUND);
            }

            if (! $tenant->is_active) {
                throw new TokenAuthenticationException(TokenAuthenticationException::RESTAURANT_INACTIVE);
            }

            return $tenant;
        }

        $tenants = $user->tenants()->limit(2)->get();

        if ($tenants->isEmpty()) {
            throw new TokenAuthenticationException(TokenAuthenticationException::RESTAURANT_NOT_FOUND);
        }

        if ($tenants->count() > 1) {
            throw new TokenAuthenticationException(TokenAuthenticationException::MULTIPLE_RESTAURANTS);
        }

        $tenant = $tenants->sole();
        if (! $tenant->is_active) {
            throw new TokenAuthenticationException(TokenAuthenticationException::RESTAURANT_INACTIVE);
        }

        return $tenant;
    }
}

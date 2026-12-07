<?php

namespace App\Services\Api\Auth;

use App\Models\Tenant;
use App\Models\User;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class TokenAuthenticationService
{
    public function __construct(private SubscriptionService $subscriptions) {}

    public function issue(string $email, string $password): TokenAuthenticationResult
    {
        $user = User::query()->where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new TokenAuthenticationException(TokenAuthenticationException::INVALID_CREDENTIALS);
        }

        $tenant = $this->resolveTenant($user);

        $subscription = $this->subscriptions->activeSubscriptionFor((string) $tenant->getTenantKey());

        if (! $subscription) {
            throw new TokenAuthenticationException(TokenAuthenticationException::SUBSCRIPTION_INACTIVE);
        }

        if (
            (string) $user->tenant_id !== (string) $tenant->getTenantKey()
            && ! $this->subscriptions->allowsFeatureUsage(
                $subscription,
                'users.multiple_login',
                $tenant->users()->count(),
                0,
                1,
            )
        ) {
            throw new TokenAuthenticationException(TokenAuthenticationException::MULTIPLE_USERS_NOT_ALLOWED);
        }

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

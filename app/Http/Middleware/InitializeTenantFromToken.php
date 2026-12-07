<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Subscription\SubscriptionService;
use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Stancl\Tenancy\Tenancy;
use Symfony\Component\HttpFoundation\Response;

class InitializeTenantFromToken
{
    use ApiResponse;

    public function __construct(private SubscriptionService $subscriptions) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $this->errorResponse('Unauthenticated.', Response::HTTP_UNAUTHORIZED);
        }

        $accessToken = $user->currentAccessToken();

        if (! $accessToken instanceof PersonalAccessToken || ! is_array($accessToken->abilities)) {
            return $this->errorResponse(
                'A restaurant-scoped bearer token is required.',
                Response::HTTP_FORBIDDEN,
            );
        }

        $tenantAbilities = array_values(array_filter(
            $accessToken->abilities,
            static fn ($ability): bool => is_string($ability) && str_starts_with($ability, 'tenant:')
        ));

        if (count($tenantAbilities) !== 1) {
            return $this->errorResponse(
                'A restaurant-scoped bearer token is required.',
                Response::HTTP_FORBIDDEN,
            );
        }

        $tenantId = substr($tenantAbilities[0], strlen('tenant:'));

        if ($tenantId === '') {
            return $this->errorResponse(
                'A restaurant-scoped bearer token is required.',
                Response::HTTP_FORBIDDEN,
            );
        }

        $tenant = $user->tenants()->whereKey($tenantId)->first();

        if (! $tenant) {
            return $this->errorResponse('Restaurant not found.', Response::HTTP_NOT_FOUND);
        }

        if (! $tenant->is_active) {
            return $this->errorResponse('This restaurant is inactive.', Response::HTTP_FORBIDDEN);
        }

        $subscription = $this->subscriptions->activeSubscriptionFor((string) $tenant->getTenantKey());

        if (! $subscription) {
            return $this->errorResponse(
                'This restaurant does not have an active subscription.',
                Response::HTTP_FORBIDDEN,
            );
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
            return $this->errorResponse(
                'The active subscription does not include multiple user logins.',
                Response::HTTP_FORBIDDEN,
            );
        }

        $tenancy = app(Tenancy::class);
        $previousTenant = $tenancy->tenant;

        try {
            $tenancy->initialize($tenant);
            $request->attributes->set('tenant_subscription', $subscription);
            $request->attributes->set('tenant_id', (string) $tenant->getTenantKey());

            return $next($request);
        } finally {
            if ($previousTenant) {
                $tenancy->initialize($previousTenant);
            } else {
                $tenancy->end();
            }
        }
    }
}

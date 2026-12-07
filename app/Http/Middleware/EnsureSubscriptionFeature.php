<?php

namespace App\Http\Middleware;

use App\Services\Subscription\SubscriptionService;
use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSubscriptionFeature
{
    use ApiResponse;

    public function __construct(private SubscriptionService $subscriptions) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $subscription = $request->attributes->get('tenant_subscription');

        if (! is_object($subscription) || ! $this->subscriptions->hasFeature($subscription, $feature)) {
            return $this->errorResponse(
                'The active subscription does not include this feature.',
                Response::HTTP_FORBIDDEN,
                ['feature' => [$feature]],
            );
        }

        return $next($request);
    }
}

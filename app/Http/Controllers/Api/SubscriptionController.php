<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Subscription\SubscriptionService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    use ApiResponse;

    public function show(Request $request, SubscriptionService $subscriptions): JsonResponse
    {
        $subscription = $request->attributes->get('tenant_subscription');

        if (! is_object($subscription)) {
            return $this->errorResponse('An active subscription is required.', 403);
        }

        return $this->successResponse($subscriptions->subscriptionDetails($subscription));
    }
}

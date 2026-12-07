<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Auth\StoreTokenRequest;
use App\Http\Resources\Api\Auth\TokenResource;
use App\Models\User;
use App\Services\Api\Auth\TokenAuthenticationException;
use App\Services\Api\Auth\TokenAuthenticationService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Laravel\Sanctum\PersonalAccessToken;

class TokenController extends Controller
{
    use ApiResponse;

    public function store(StoreTokenRequest $request, TokenAuthenticationService $tokens): JsonResponse
    {
        try {
            $result = $tokens->issue(
                $request->validated('email'),
                $request->validated('password'),
            );
        } catch (TokenAuthenticationException $exception) {
            return match ($exception->reason) {
                TokenAuthenticationException::INVALID_CREDENTIALS => $this->errorResponse(
                    'The provided credentials are incorrect.',
                    Response::HTTP_UNAUTHORIZED,
                ),
                TokenAuthenticationException::RESTAURANT_NOT_FOUND => $this->errorResponse(
                    'Restaurant not found.',
                    Response::HTTP_NOT_FOUND,
                ),
                TokenAuthenticationException::MULTIPLE_RESTAURANTS => $this->errorResponse(
                    'Multiple restaurants are associated with this account.',
                    Response::HTTP_CONFLICT,
                ),
                TokenAuthenticationException::RESTAURANT_INACTIVE => $this->errorResponse(
                    'This restaurant is inactive.',
                    Response::HTTP_FORBIDDEN,
                ),
                TokenAuthenticationException::SUBSCRIPTION_INACTIVE => $this->errorResponse(
                    'This restaurant does not have an active subscription.',
                    Response::HTTP_FORBIDDEN,
                ),
                TokenAuthenticationException::MULTIPLE_USERS_NOT_ALLOWED => $this->errorResponse(
                    'The active subscription does not include multiple user logins.',
                    Response::HTTP_FORBIDDEN,
                ),
                default => throw $exception,
            };
        }

        $data = (new TokenResource($result))->resolve($request);

        return $this->successResponse($data, Response::HTTP_CREATED);
    }

    public function destroy(Request $request, TokenAuthenticationService $tokens): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        $accessToken = $user->currentAccessToken();

        if (! $accessToken instanceof PersonalAccessToken) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        $tokens->revoke($accessToken);

        return $this->successResponse(null, Response::HTTP_OK, 'Token revoked successfully.');
    }
}

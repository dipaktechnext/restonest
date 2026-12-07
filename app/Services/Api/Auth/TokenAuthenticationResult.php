<?php

namespace App\Services\Api\Auth;

use App\Models\Tenant;
use App\Models\User;
use Laravel\Sanctum\NewAccessToken;

final readonly class TokenAuthenticationResult
{
    public function __construct(
        public User $user,
        public Tenant $tenant,
        public NewAccessToken $accessToken,
    ) {}
}

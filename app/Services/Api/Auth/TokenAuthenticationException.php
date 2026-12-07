<?php

namespace App\Services\Api\Auth;

use RuntimeException;

class TokenAuthenticationException extends RuntimeException
{
    public const INVALID_CREDENTIALS = 'invalid_credentials';

    public const RESTAURANT_NOT_FOUND = 'restaurant_not_found';

    public const MULTIPLE_RESTAURANTS = 'multiple_restaurants';

    public const RESTAURANT_INACTIVE = 'restaurant_inactive';

    public const SUBSCRIPTION_INACTIVE = 'subscription_inactive';

    public const MULTIPLE_USERS_NOT_ALLOWED = 'multiple_users_not_allowed';

    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}

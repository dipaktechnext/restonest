<?php

namespace App\Services\Restaurant;

enum RestaurantOtpVerificationResult
{
    case InvalidCode;
    case Expired;
    case AttemptsExceeded;
    case Queued;
}

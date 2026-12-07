<?php

namespace App\Services\Auth;

enum SessionAuthenticationResult
{
    case Authenticated;

    case InvalidCredentials;

    case NotMasterAdmin;
}

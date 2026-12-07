<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Api\Auth\PasswordResetService;
use App\Traits\ApiResponse;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;

class PasswordResetController extends Controller
{
    use ApiResponse;

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        if( !User::where('email', $validated['email'])->exists()) {
            return $this->successResponse(
                null,
                Response::HTTP_OK,
                'No account found with that email address.',
            );
        }

        Password::sendResetLink($validated);

        return $this->successResponse(
            null,
            Response::HTTP_OK,
            'If an account with that email exists, a password reset link has been sent.',
        );
    }

    public function update(Request $request, PasswordResetService $passwords): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(12)],
        ]);

        $status = Password::reset(
            $validated,
            function (User $user, string $password) use ($passwords): void {
                $passwords->reset($user, $password);

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PasswordReset) {
            return $this->errorResponse(
                'The password reset token is invalid or has expired.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                ['token' => ['The password reset token is invalid or has expired.']],
            );
        }

        return $this->successResponse(null, Response::HTTP_OK, 'Password has been reset successfully.');
    }
}

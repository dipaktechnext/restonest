<?php

namespace App\Services\Api\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class PasswordResetService
{
    public function reset(User $user, string $password): void
    {
        $attributes = [
            'password' => Hash::make($password),
            'remember_token' => Str::random(60),
            'updated_at' => now(),
        ];

        foreach ($user->tenants()->get() as $tenant) {
            $tenant->run(function () use ($attributes, $user): void {
                $updatedUsers = DB::connection('tenant')
                    ->table('users')
                    ->where('id', $user->getKey())
                    ->where('email', $user->email)
                    ->update($attributes);

                if ($updatedUsers !== 1) {
                    throw new RuntimeException('The tenant account could not be updated during password reset.');
                }
            });
        }

        $user->forceFill([
            'password' => $attributes['password'],
            'remember_token' => $attributes['remember_token'],
        ])->save();
    }
}

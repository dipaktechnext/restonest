<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateMasterAdmin extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:create-master-admin';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create or promote a central master admin account';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = trim((string) $this->ask('Email address'));
        $emailValidator = Validator::make(
            ['email' => $email],
            ['email' => ['required', 'email', 'max:255']],
        );

        if ($emailValidator->fails()) {
            $this->error($emailValidator->errors()->first('email'));

            return self::FAILURE;
        }

        $existingUser = User::query()->where('email', $email)->first();

        if ($existingUser) {
            if (! $existingUser->is_master_admin) {
                if (! $this->confirm('Promote this existing user to master admin?')) {
                    return self::FAILURE;
                }

                $existingUser->forceFill(['is_master_admin' => true])->save();
            }

            $this->info('Master admin access is enabled for '.$email.'.');

            return self::SUCCESS;
        }

        $name = trim((string) $this->ask('Name'));
        $password = $this->secret('Password');
        $passwordConfirmation = $this->secret('Confirm password');
        $userValidator = Validator::make([
            'name' => $name,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        if ($userValidator->fails()) {
            $this->error($userValidator->errors()->first());

            return self::FAILURE;
        }

        $user = new User;
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'is_master_admin' => true,
        ])->save();

        $this->info('Master admin account created for '.$email.'.');

        return self::SUCCESS;
    }
}

<?php

namespace App\Jobs;

use App\Mail\RestaurantOwnerDetails;
use App\Models\Tenant;
use App\Services\Restaurant\RestaurantService;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use RuntimeException;
use Throwable;

class CreateRestaurant implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public int $uniqueFor = 3600;

    public array $backoff = [30, 120];

    public function __construct(
        public string $verificationId,
        public int $adminUserId,
        public string $encryptedPayload,
    ) {
        $this->onConnection('database');
    }

    public function uniqueId(): string
    {
        return $this->verificationId;
    }

    public function handle(
        RestaurantService $restaurants,
        SubscriptionService $subscriptions,
    ): void {
        $attributes = Crypt::decrypt($this->encryptedPayload);

        if (! is_array($attributes)) {
            throw new RuntimeException('The pending restaurant details could not be decrypted.');
        }

        foreach (['name', 'owner_name', 'owner_email', 'owner_password'] as $requiredAttribute) {
            if (! is_string($attributes[$requiredAttribute] ?? null)) {
                throw new RuntimeException('The pending restaurant details are incomplete.');
            }
        }

        if (! is_numeric($attributes['plan_price_id'] ?? null) || (int) $attributes['plan_price_id'] < 1) {
            throw new RuntimeException('The pending subscription selection is incomplete.');
        }

        $priceId = (int) $attributes['plan_price_id'];

        if (! $subscriptions->isSelectablePrice($priceId)) {
            throw new RuntimeException('The selected subscription plan is no longer available.');
        }

        $tenantId = $this->verificationId;
        $tenant = Tenant::query()->find($tenantId);
        $tenantWasCreated = $tenant === null;

        if ($tenantWasCreated) {
            $attributes['tenant_id'] = $tenantId;
            $tenant = $restaurants->create($attributes);
        }

        $owner = $tenant->users()
            ->where('users.email', $attributes['owner_email'])
            ->first();

        if (! $owner) {
            throw new RuntimeException('The restaurant owner account could not be found after provisioning.');
        }

        try {
            if (! $subscriptions->hasAssignedSubscription($tenantId)) {
                $subscriptions->assignInitialPlan($tenant, $priceId, $this->adminUserId);
            }
        } catch (Throwable $exception) {
            if ($tenantWasCreated) {
                $tenant->delete();
            }

            throw $exception;
        }

        $resetToken = Password::broker()->createToken($owner);

        Mail::to($owner->email)->send(new RestaurantOwnerDetails(
            restaurantName: $tenant->name,
            ownerName: $owner->name,
            ownerEmail: $owner->email,
            loginUrl: route('login'),
            resetUrl: route('password.reset', [
                'email' => $owner->getEmailForPasswordReset(),
                'token' => $resetToken,
            ]),
            resetExpiresIn: (int) config(
                'auth.passwords.'.config('auth.defaults.passwords').'.expire',
            ),
        ));
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Queued restaurant creation failed after retries.', [
            'verification_id' => $this->verificationId,
            'admin_user_id' => $this->adminUserId,
            'exception_class' => $exception ? $exception::class : null,
        ]);
    }
}

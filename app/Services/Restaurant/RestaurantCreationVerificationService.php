<?php

namespace App\Services\Restaurant;

use App\Jobs\CreateRestaurant;
use App\Mail\RestaurantCreationOtp;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class RestaurantCreationVerificationService
{
    public const OTP_EXPIRY_MINUTES = 10;

    public const OTP_MAX_ATTEMPTS = 5;

    public function __construct(private SubscriptionService $subscriptions) {}

    /**
     * @param  array{name: string, owner_name: string, owner_email: string, owner_password: string, plan_price_id: int|string}  $attributes
     */
    public function start(array $attributes, int $adminUserId): string
    {
        $price = $this->subscriptions->selectablePrice((int) $attributes['plan_price_id']);

        if (! $price) {
            throw ValidationException::withMessages([
                'plan_price_id' => 'The selected subscription plan is no longer available.',
            ]);
        }

        $recipient = config('services.platform_owner.email');
        if (! is_string($recipient) || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('PLATFORM_OWNER_EMAIL must contain a valid email address.');
        }

        $appKey = config('app.key');
        if (! is_string($appKey) || $appKey === '') {
            throw new RuntimeException('APP_KEY must be configured before sending verification codes.');
        }

        $otp = sprintf('%06d', random_int(0, 999999));
        $verificationId = (string) Str::uuid();
        $now = now();

        DB::transaction(function () use ($adminUserId, $attributes, $now, $otp, $price, $recipient, $verificationId): void {
            DB::table('restaurant_creation_verifications')
                ->where('admin_user_id', $adminUserId)
                ->where('expires_at', '<=', $now)
                ->delete();

            DB::table('restaurant_creation_verifications')->insert([
                'id' => $verificationId,
                'admin_user_id' => $adminUserId,
                'encrypted_payload' => Crypt::encrypt($attributes),
                'otp_hash' => $this->otpHash($otp),
                'attempts' => 0,
                'expires_at' => $now->copy()->addMinutes(self::OTP_EXPIRY_MINUTES),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            Mail::to($recipient)->send(new RestaurantCreationOtp(
                restaurantName: $attributes['name'],
                ownerEmail: $attributes['owner_email'],
                planName: $price->plan_name,
                billingCycle: $price->billing_cycle,
                amountPaise: (int) $price->amount_paise,
                currency: $price->currency,
                otp: $otp,
                expiresIn: self::OTP_EXPIRY_MINUTES,
            ));
        });

        return $verificationId;
    }

    public function restaurantNameFor(string $verificationId, int $adminUserId): ?string
    {
        $verification = DB::table('restaurant_creation_verifications')
            ->where('id', $verificationId)
            ->where('admin_user_id', $adminUserId)
            ->first();

        if (! $verification) {
            return null;
        }

        if (Carbon::parse($verification->expires_at)->isPast()) {
            DB::table('restaurant_creation_verifications')
                ->where('id', $verificationId)
                ->where('admin_user_id', $adminUserId)
                ->delete();

            return null;
        }

        $attributes = Crypt::decrypt($verification->encrypted_payload);

        return is_array($attributes) && is_string($attributes['name'] ?? null)
            ? $attributes['name']
            : null;
    }

    public function verifyAndQueue(
        string $verificationId,
        int $adminUserId,
        string $otp,
    ): RestaurantOtpVerificationResult {
        return DB::transaction(function () use ($adminUserId, $otp, $verificationId): RestaurantOtpVerificationResult {
            $verification = DB::table('restaurant_creation_verifications')
                ->where('id', $verificationId)
                ->where('admin_user_id', $adminUserId)
                ->lockForUpdate()
                ->first();

            if (! $verification || Carbon::parse($verification->expires_at)->isPast()) {
                DB::table('restaurant_creation_verifications')
                    ->where('id', $verificationId)
                    ->where('admin_user_id', $adminUserId)
                    ->delete();

                return RestaurantOtpVerificationResult::Expired;
            }

            if ((int) $verification->attempts >= self::OTP_MAX_ATTEMPTS) {
                DB::table('restaurant_creation_verifications')
                    ->where('id', $verificationId)
                    ->where('admin_user_id', $adminUserId)
                    ->delete();

                return RestaurantOtpVerificationResult::AttemptsExceeded;
            }

            if (! hash_equals($verification->otp_hash, $this->otpHash($otp))) {
                $attempts = (int) $verification->attempts + 1;
                if ($attempts >= self::OTP_MAX_ATTEMPTS) {
                    DB::table('restaurant_creation_verifications')
                        ->where('id', $verificationId)
                        ->where('admin_user_id', $adminUserId)
                        ->delete();

                    return RestaurantOtpVerificationResult::AttemptsExceeded;
                }

                DB::table('restaurant_creation_verifications')
                    ->where('id', $verificationId)
                    ->where('admin_user_id', $adminUserId)
                    ->update([
                        'attempts' => $attempts,
                        'updated_at' => now(),
                    ]);

                return RestaurantOtpVerificationResult::InvalidCode;
            }

            $attributes = Crypt::decrypt($verification->encrypted_payload);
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

            if (! $this->subscriptions->isSelectablePrice($priceId)) {
                throw ValidationException::withMessages([
                    'plan_price_id' => 'The selected subscription plan is no longer available. Submit the restaurant details again.',
                ]);
            }

            CreateRestaurant::dispatch(
                $verificationId,
                $adminUserId,
                $verification->encrypted_payload,
            );

            DB::table('restaurant_creation_verifications')
                ->where('id', $verificationId)
                ->where('admin_user_id', $adminUserId)
                ->delete();

            return RestaurantOtpVerificationResult::Queued;
        });
    }

    private function otpHash(string $otp): string
    {
        return hash_hmac('sha256', $otp, (string) config('app.key'));
    }
}

<?php

namespace App\Services\Subscription;

use App\Models\Tenant;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class SubscriptionService
{
    public function selectablePrices(): Collection
    {
        $prices = $this->centralConnection()
            ->table('subscription_plan_prices as prices')
            ->join('subscription_plan_versions as versions', 'versions.id', '=', 'prices.subscription_plan_version_id')
            ->join('subscription_plans as plans', 'plans.id', '=', 'versions.subscription_plan_id')
            ->where('prices.is_active', true)
            ->whereIn('prices.billing_cycle', ['monthly', 'yearly'])
            ->where('versions.is_current', true)
            ->where('versions.is_active', true)
            ->where('plans.is_active', true)
            ->where('plans.is_selectable', true)
            ->orderBy('plans.display_order')
            ->orderByRaw("CASE prices.billing_cycle WHEN 'monthly' THEN 0 ELSE 1 END")
            ->get([
                'prices.id',
                'plans.code as plan_code',
                'plans.name as plan_name',
                'prices.billing_cycle',
                'prices.amount_paise',
                'prices.currency',
                'prices.tax_mode',
            ]);

        if ($prices->isEmpty()) {
            return $prices;
        }

        $entitlements = $this->centralConnection()
            ->table('subscription_plan_entitlements as entitlements')
            ->join('subscription_features as features', 'features.id', '=', 'entitlements.subscription_feature_id')
            ->whereIn('entitlements.subscription_plan_price_id', $prices->pluck('id'))
            ->where('features.is_active', true)
            ->get([
                'entitlements.subscription_plan_price_id',
                'entitlements.value_json',
                'features.name',
                'features.entitlement_type',
            ])
            ->filter(fn (object $entitlement): bool => $this->isEnabledEntitlement(
                $this->decodeJson($entitlement->value_json),
            ) || (
                $entitlement->entitlement_type === 'limit'
                && $this->decodeJson($entitlement->value_json) === false
            ))
            ->groupBy('subscription_plan_price_id');

        return $prices->each(function (object $price) use ($entitlements): void {
            $price->features = $entitlements
                ->get($price->id, collect())
                ->pluck('name')
                ->values()
                ->all();
        });
    }

    public function isSelectablePrice(int $priceId): bool
    {
        return $this->selectablePrice($priceId) !== null;
    }

    public function selectablePrice(int $priceId): ?object
    {
        return $this->selectablePriceQuery($this->centralConnection(), $priceId)->first();
    }

    public function assignInitialPlan(Tenant $tenant, int $priceId, ?int $adminUserId): void
    {
        $connection = $this->centralConnection();

        $connection->transaction(function () use ($adminUserId, $connection, $priceId, $tenant): void {
            if ($connection->table('tenant_subscriptions')
                ->where('tenant_id', $tenant->getTenantKey())
                ->lockForUpdate()
                ->exists()) {
                throw new LogicException('A subscription is already assigned to this restaurant.');
            }

            $price = $this->selectablePriceQuery($connection, $priceId)
                ->lockForUpdate()
                ->first();

            if (! $price) {
                throw ValidationException::withMessages([
                    'plan_price_id' => 'The selected subscription plan is no longer available.',
                ]);
            }

            $startsAt = now();
            $endsAt = match ($price->billing_cycle) {
                'monthly' => $startsAt->copy()->addMonthNoOverflow(),
                'yearly' => $startsAt->copy()->addYearNoOverflow(),
                default => throw new LogicException('The selected billing cycle is not supported.'),
            };

            $subscriptionId = $connection->table('tenant_subscriptions')->insertGetId([
                'tenant_id' => $tenant->getTenantKey(),
                'subscription_plan_price_id' => $price->id,
                'status' => 'active',
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'plan_name_snapshot' => $price->plan_name,
                'billing_cycle_snapshot' => $price->billing_cycle,
                'amount_paise_snapshot' => $price->amount_paise,
                'currency' => $price->currency,
                'tax_mode_snapshot' => $price->tax_mode,
                'assigned_by' => $adminUserId,
                'created_at' => $startsAt,
                'updated_at' => $startsAt,
            ]);

            $connection->table('subscription_events')->insert([
                'tenant_subscription_id' => $subscriptionId,
                'event_type' => 'activated',
                'actor_id' => $adminUserId,
                'previous_state' => null,
                'new_state' => json_encode([
                    'plan_price_id' => $price->id,
                    'plan_name' => $price->plan_name,
                    'billing_cycle' => $price->billing_cycle,
                    'status' => 'active',
                    'starts_at' => $startsAt->toDateTimeString(),
                    'ends_at' => $endsAt->toDateTimeString(),
                ], JSON_THROW_ON_ERROR),
                'created_at' => $startsAt,
            ]);
        });
    }

    public function activeSubscriptionFor(string $tenantId): ?object
    {
        $now = now();

        return $this->centralConnection()
            ->table('tenant_subscriptions')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->where('starts_at', '<=', $now)
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>', $now);
            })
            ->first();
    }

    public function hasAssignedSubscription(string $tenantId): bool
    {
        return $this->centralConnection()
            ->table('tenant_subscriptions')
            ->where('tenant_id', $tenantId)
            ->exists();
    }

    public function hasFeature(object $subscription, string $featureCode): bool
    {
        $value = $this->featureValue($subscription, $featureCode);

        return $value === true || (is_int($value) && $value > 0);
    }

    public function tenantHasFeature(string $tenantId, string $featureCode): bool
    {
        $subscription = $this->activeSubscriptionFor($tenantId);

        return $subscription !== null && $this->hasFeature($subscription, $featureCode);
    }

    public function tenantAllowsFeatureUsage(
        string $tenantId,
        string $featureCode,
        int $currentUsage,
        int $requestedUsage = 1,
        int $defaultLimit = 0,
    ): bool {
        $subscription = $this->activeSubscriptionFor($tenantId);

        return $subscription !== null
            && $this->allowsFeatureUsage(
                $subscription,
                $featureCode,
                $currentUsage,
                $requestedUsage,
                $defaultLimit,
            );
    }

    public function allowsFeatureUsage(
        object $subscription,
        string $featureCode,
        int $currentUsage,
        int $requestedUsage = 1,
        int $defaultLimit = 0,
    ): bool {
        if ($currentUsage < 0 || $requestedUsage < 0 || $defaultLimit < 0) {
            return false;
        }

        $value = $this->featureValue($subscription, $featureCode);

        if ($value === true) {
            return true;
        }

        $limit = is_int($value)
            ? $value
            : ($value === false ? $defaultLimit : -1);

        return $limit >= 0 && $currentUsage + $requestedUsage <= $limit;
    }

    public function featureValue(object $subscription, string $featureCode): mixed
    {
        $database = $this->centralConnection();
        $now = now();

        $override = $database->table('tenant_feature_overrides as overrides')
            ->join('subscription_features as features', 'features.id', '=', 'overrides.subscription_feature_id')
            ->where('overrides.tenant_id', $subscription->tenant_id)
            ->where('features.code', $featureCode)
            ->where('features.is_active', true)
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('overrides.starts_at')->orWhere('overrides.starts_at', '<=', $now);
            })
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('overrides.ends_at')->orWhere('overrides.ends_at', '>', $now);
            })
            ->value('overrides.value_json');

        if ($override !== null) {
            return $this->decodeJson($override);
        }

        $value = $database->table('subscription_plan_entitlements as entitlements')
            ->join('subscription_features as features', 'features.id', '=', 'entitlements.subscription_feature_id')
            ->where('entitlements.subscription_plan_price_id', $subscription->subscription_plan_price_id)
            ->where('features.code', $featureCode)
            ->where('features.is_active', true)
            ->value('entitlements.value_json');

        return $value === null ? false : $this->decodeJson($value);
    }

    /**
     * @return array<string, mixed>
     */
    public function featureMap(object $subscription): array
    {
        $database = $this->centralConnection();
        $features = $database->table('subscription_features')
            ->where('is_active', true)
            ->pluck('code')
            ->mapWithKeys(fn (string $code): array => [$code => false])
            ->all();

        $entitlements = $database->table('subscription_plan_entitlements as entitlements')
            ->join('subscription_features as features', 'features.id', '=', 'entitlements.subscription_feature_id')
            ->where('entitlements.subscription_plan_price_id', $subscription->subscription_plan_price_id)
            ->where('features.is_active', true)
            ->get(['features.code', 'entitlements.value_json']);

        foreach ($entitlements as $entitlement) {
            $features[$entitlement->code] = $this->decodeJson($entitlement->value_json);
        }

        $now = now();
        $overrides = $database->table('tenant_feature_overrides as overrides')
            ->join('subscription_features as features', 'features.id', '=', 'overrides.subscription_feature_id')
            ->where('overrides.tenant_id', $subscription->tenant_id)
            ->where('features.is_active', true)
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('overrides.starts_at')->orWhere('overrides.starts_at', '<=', $now);
            })
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('overrides.ends_at')->orWhere('overrides.ends_at', '>', $now);
            })
            ->get(['features.code', 'overrides.value_json']);

        foreach ($overrides as $override) {
            $features[$override->code] = $this->decodeJson($override->value_json);
        }

        return $features;
    }

    /**
     * @return array<string, mixed>
     */
    public function subscriptionDetails(object $subscription): array
    {
        return [
            'plan' => $subscription->plan_name_snapshot,
            'billing_cycle' => $subscription->billing_cycle_snapshot,
            'status' => $subscription->status,
            'starts_at' => $subscription->starts_at,
            'ends_at' => $subscription->ends_at,
            'amount_paise' => $subscription->amount_paise_snapshot,
            'currency' => $subscription->currency,
            'tax_mode' => $subscription->tax_mode_snapshot,
            'features' => $this->featureMap($subscription),
        ];
    }

    /**
     * @param  list<string>  $tenantIds
     * @return Collection<string, object>
     */
    public function summariesForTenants(array $tenantIds): Collection
    {
        if ($tenantIds === []) {
            return collect();
        }

        return $this->centralConnection()
            ->table('tenant_subscriptions as subscriptions')
            ->join('subscription_plan_prices as prices', 'prices.id', '=', 'subscriptions.subscription_plan_price_id')
            ->join('subscription_plan_versions as versions', 'versions.id', '=', 'prices.subscription_plan_version_id')
            ->join('subscription_plans as plans', 'plans.id', '=', 'versions.subscription_plan_id')
            ->whereIn('subscriptions.tenant_id', $tenantIds)
            ->get([
                'subscriptions.tenant_id',
                'subscriptions.status',
                'subscriptions.ends_at',
                'subscriptions.billing_cycle_snapshot',
                'subscriptions.plan_name_snapshot',
            ])
            ->keyBy('tenant_id');
    }

    private function selectablePriceQuery(Connection $connection, int $priceId): Builder
    {
        return $connection->table('subscription_plan_prices as prices')
            ->join('subscription_plan_versions as versions', 'versions.id', '=', 'prices.subscription_plan_version_id')
            ->join('subscription_plans as plans', 'plans.id', '=', 'versions.subscription_plan_id')
            ->where('prices.id', $priceId)
            ->where('prices.is_active', true)
            ->whereIn('prices.billing_cycle', ['monthly', 'yearly'])
            ->where('versions.is_current', true)
            ->where('versions.is_active', true)
            ->where('plans.is_active', true)
            ->where('plans.is_selectable', true)
            ->select([
                'prices.id',
                'prices.billing_cycle',
                'prices.amount_paise',
                'prices.currency',
                'prices.tax_mode',
                'plans.name as plan_name',
            ]);
    }

    private function centralConnection(): Connection
    {
        return DB::connection(config('tenancy.database.central_connection'));
    }

    private function decodeJson(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return json_decode($value, true, flags: JSON_THROW_ON_ERROR);
    }

    private function isEnabledEntitlement(mixed $value): bool
    {
        return $value === true || (is_int($value) && $value > 0);
    }
}

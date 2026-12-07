<?php

namespace App\Services\Admin;

use App\Models\Tenant;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AdminDashboardService
{
    /**
     * @return array{
     *     stats: array{restaurants: int, active_restaurants: int, linked_users: int, active_subscriptions: int, total_subscriptions: int},
     *     recent_restaurants: Collection<int, Tenant>,
     *     plan_breakdown: Collection<int, object>,
     *     recent_subscriptions: Collection<int, object>
     * }
     */
    public function dashboard(): array
    {
        $database = $this->centralConnection();
        $now = now();
        $activeSubscriptions = $database->table('tenant_subscriptions')
            ->where('status', 'active')
            ->where('starts_at', '<=', $now)
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>', $now);
            });

        return [
            'stats' => [
                'restaurants' => Tenant::query()->count(),
                'active_restaurants' => Tenant::query()->where('is_active', true)->count(),
                'linked_users' => $database->table('tenant_user')->count(),
                'active_subscriptions' => (clone $activeSubscriptions)->count(),
                'total_subscriptions' => $database->table('tenant_subscriptions')->count(),
            ],
            'recent_restaurants' => Tenant::query()
                ->with(['users:id,name,email,is_master_admin'])
                ->withCount('users')
                ->orderByDesc('created_at')
                ->limit(6)
                ->get(),
            'plan_breakdown' => $database->table('tenant_subscriptions as subscriptions')
                ->join('subscription_plan_prices as prices', 'prices.id', '=', 'subscriptions.subscription_plan_price_id')
                ->join('subscription_plan_versions as versions', 'versions.id', '=', 'prices.subscription_plan_version_id')
                ->join('subscription_plans as plans', 'plans.id', '=', 'versions.subscription_plan_id')
                ->select('plans.code', 'plans.name', 'plans.display_order')
                ->selectRaw('COUNT(subscriptions.id) as subscriptions_count')
                ->groupBy('plans.code', 'plans.name', 'plans.display_order')
                ->orderBy('plans.display_order')
                ->get(),
            'recent_subscriptions' => $database->table('tenant_subscriptions as subscriptions')
                ->join('tenants', 'tenants.id', '=', 'subscriptions.tenant_id')
                ->select([
                    'subscriptions.id',
                    'subscriptions.tenant_id',
                    'subscriptions.status',
                    'subscriptions.starts_at',
                    'subscriptions.ends_at',
                    'subscriptions.plan_name_snapshot',
                    'subscriptions.billing_cycle_snapshot',
                    'tenants.name as restaurant_name',
                ])
                ->orderByDesc('subscriptions.created_at')
                ->limit(5)
                ->get()
                ->each(function (object $subscription): void {
                    $subscription->display_status = $this->displayStatus($subscription);
                }),
        ];
    }

    /**
     * @return array{plans: Collection<int, object>, features: Collection<int, object>}
     */
    public function plans(): array
    {
        $database = $this->centralConnection();
        $plans = $database->table('subscription_plans')
            ->orderBy('display_order')
            ->get();
        $versions = $database->table('subscription_plan_versions')
            ->orderByDesc('version')
            ->get()
            ->groupBy('subscription_plan_id');
        $prices = $database->table('subscription_plan_prices')
            ->orderBy('billing_cycle')
            ->get()
            ->groupBy('subscription_plan_version_id');
        $entitlements = $database->table('subscription_plan_entitlements as entitlements')
            ->join('subscription_features as features', 'features.id', '=', 'entitlements.subscription_feature_id')
            ->orderBy('features.category')
            ->orderBy('features.name')
            ->get([
                'entitlements.subscription_plan_price_id',
                'entitlements.value_json',
                'features.code',
                'features.name',
                'features.category',
                'features.entitlement_type',
                'features.is_active as feature_is_active',
            ])
            ->map(function (object $entitlement): object {
                $entitlement->value = $this->decodeJson($entitlement->value_json);

                return $entitlement;
            })
            ->groupBy('subscription_plan_price_id');

        foreach ($plans as $plan) {
            $plan->versions = $versions->get($plan->id, collect());

            foreach ($plan->versions as $version) {
                $version->prices = $prices->get($version->id, collect());

                foreach ($version->prices as $price) {
                    $price->entitlements = $entitlements->get($price->id, collect());
                    $price->enabled_features_count = $price->entitlements
                        ->filter(fn (object $entitlement): bool => (
                            $this->isEnabledEntitlement($entitlement->value)
                            || ($entitlement->entitlement_type === 'limit' && $entitlement->value === false)
                        ) && (bool) $entitlement->feature_is_active)
                        ->count();
                }
            }

            $plan->current_version = $plan->versions->firstWhere('is_current', true);
        }

        $features = $database->table('subscription_features')
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        return [
            'plans' => $plans,
            'features' => $features,
            'activeFeatures' => $features->where('is_active', true)->values(),
        ];
    }

    /**
     * @return array{
     *     subscriptions: Collection<int, object>,
     *     stats: array{total: int, active: int, overrides: int},
     *     unassigned_restaurants: Collection<int, Tenant>
     * }
     */
    public function subscriptions(): array
    {
        $database = $this->centralConnection();
        $subscriptions = $database->table('tenant_subscriptions as subscriptions')
            ->join('tenants', 'tenants.id', '=', 'subscriptions.tenant_id')
            ->join('subscription_plan_prices as prices', 'prices.id', '=', 'subscriptions.subscription_plan_price_id')
            ->join('subscription_plan_versions as versions', 'versions.id', '=', 'prices.subscription_plan_version_id')
            ->join('subscription_plans as plans', 'plans.id', '=', 'versions.subscription_plan_id')
            ->leftJoin('users as assigned_by_user', 'assigned_by_user.id', '=', 'subscriptions.assigned_by')
            ->select([
                'subscriptions.id',
                'subscriptions.tenant_id',
                'subscriptions.status',
                'subscriptions.starts_at',
                'subscriptions.ends_at',
                'subscriptions.plan_name_snapshot',
                'subscriptions.billing_cycle_snapshot',
                'subscriptions.amount_paise_snapshot',
                'subscriptions.currency',
                'subscriptions.tax_mode_snapshot',
                'subscriptions.created_at',
                'tenants.name as restaurant_name',
                'plans.code as plan_code',
                'versions.version as plan_version',
                'plans.is_active as plan_is_active',
                'versions.is_active as plan_version_is_active',
                'prices.is_active as price_is_active',
                'assigned_by_user.name as assigned_by_name',
            ])
            ->orderByDesc('subscriptions.created_at')
            ->get();

        $usersByTenant = $database->table('tenant_user as links')
            ->join('users', 'users.id', '=', 'links.user_id')
            ->orderBy('users.name')
            ->get([
                'links.tenant_id',
                'users.id',
                'users.name',
                'users.email',
                'users.is_master_admin',
                'users.email_verified_at',
                'links.created_at as linked_at',
            ])
            ->groupBy('tenant_id');

        $overridesByTenant = $database->table('tenant_feature_overrides as overrides')
            ->join('subscription_features as features', 'features.id', '=', 'overrides.subscription_feature_id')
            ->leftJoin('users as granted_by_user', 'granted_by_user.id', '=', 'overrides.granted_by')
            ->orderBy('features.category')
            ->orderBy('features.name')
            ->get([
                'overrides.tenant_id',
                'overrides.value_json',
                'overrides.starts_at',
                'overrides.ends_at',
                'overrides.reason',
                'granted_by_user.name as granted_by_name',
                'features.code',
                'features.name',
                'features.category',
            ])
            ->map(function (object $override): object {
                $override->value = $this->decodeJson($override->value_json);

                return $override;
            })
            ->groupBy('tenant_id');

        $eventSummaries = $database->table('subscription_events')
            ->select('tenant_subscription_id')
            ->selectRaw('COUNT(*) as event_count')
            ->selectRaw('MAX(created_at) as last_event_at')
            ->groupBy('tenant_subscription_id')
            ->get()
            ->keyBy('tenant_subscription_id');
        $subscribedTenantIds = $subscriptions->pluck('tenant_id')->unique()->all();
        $now = now();

        foreach ($subscriptions as $subscription) {
            $subscription->users = $usersByTenant->get($subscription->tenant_id, collect());
            $subscription->overrides = $overridesByTenant->get($subscription->tenant_id, collect());
            $subscription->event_summary = $eventSummaries->get($subscription->id);
            $subscription->display_status = $this->displayStatus($subscription);
        }

        return [
            'subscriptions' => $subscriptions,
            'stats' => [
                'total' => $subscriptions->count(),
                'active' => $database->table('tenant_subscriptions')
                    ->where('status', 'active')
                    ->where('starts_at', '<=', $now)
                    ->where(function (Builder $query) use ($now): void {
                        $query->whereNull('ends_at')->orWhere('ends_at', '>', $now);
                    })
                    ->count(),
                'overrides' => $database->table('tenant_feature_overrides')->count(),
            ],
            'unassigned_restaurants' => Tenant::query()
                ->whereNotIn('id', $subscribedTenantIds)
                ->with(['users:id,name,email,is_master_admin,email_verified_at'])
                ->orderBy('name')
                ->get(),
        ];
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

    private function displayStatus(object $subscription): string
    {
        if ($subscription->status !== 'active') {
            return $subscription->status;
        }

        $now = now();
        if ($subscription->starts_at && Carbon::parse($subscription->starts_at)->isAfter($now)) {
            return 'scheduled';
        }

        if ($subscription->ends_at && ! Carbon::parse($subscription->ends_at)->isAfter($now)) {
            return 'expired';
        }

        return 'active';
    }
}

<?php

namespace App\Services\Admin;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlanCatalogManagementService
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createPlan(array $attributes): void
    {
        $database = $this->centralConnection();

        $database->transaction(function () use ($attributes, $database): void {
            $entitlements = $this->normalizeEntitlements($database, $attributes['entitlements'] ?? []);

            $now = now();
            $planId = $database->table('subscription_plans')->insertGetId([
                'code' => $attributes['code'],
                'name' => $attributes['name'],
                'is_selectable' => (bool) ($attributes['is_selectable'] ?? false),
                'is_active' => (bool) ($attributes['is_active'] ?? false),
                'display_order' => (int) ($attributes['display_order'] ?? 0),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $versionId = $database->table('subscription_plan_versions')->insertGetId([
                'subscription_plan_id' => $planId,
                'version' => 1,
                'is_current' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->createPricesAndEntitlements(
                $database,
                $versionId,
                $attributes['prices'],
                $entitlements,
                $now,
            );
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updatePlan(int $planId, array $attributes): void
    {
        $database = $this->centralConnection();

        $database->transaction(function () use ($attributes, $database, $planId): void {
            $plan = $database->table('subscription_plans')
                ->where('id', $planId)
                ->lockForUpdate()
                ->first();

            if (! $plan) {
                abort(404);
            }

            $entitlements = $this->normalizeEntitlements($database, $attributes['entitlements'] ?? []);

            $now = now();
            $database->table('subscription_plans')
                ->where('id', $planId)
                ->update([
                    'name' => $attributes['name'],
                    'is_selectable' => (bool) ($attributes['is_selectable'] ?? false),
                    'is_active' => (bool) ($attributes['is_active'] ?? false),
                    'display_order' => (int) ($attributes['display_order'] ?? 0),
                    'updated_at' => $now,
                ]);

            $nextVersion = (int) $database->table('subscription_plan_versions')
                ->where('subscription_plan_id', $planId)
                ->max('version') + 1;

            $database->table('subscription_plan_versions')
                ->where('subscription_plan_id', $planId)
                ->where('is_current', true)
                ->update([
                    'is_current' => false,
                    'updated_at' => $now,
                ]);

            $versionId = $database->table('subscription_plan_versions')->insertGetId([
                'subscription_plan_id' => $planId,
                'version' => $nextVersion,
                'is_current' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->createPricesAndEntitlements(
                $database,
                $versionId,
                $attributes['prices'],
                $entitlements,
                $now,
            );
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createFeature(array $attributes): void
    {
        $now = now();

        $this->centralConnection()->table('subscription_features')->insert([
            'code' => $attributes['code'],
            'name' => $attributes['name'],
            'category' => $attributes['category'],
            'entitlement_type' => $attributes['entitlement_type'] ?? 'boolean',
            'description' => $attributes['description'] ?? null,
            'is_active' => (bool) ($attributes['is_active'] ?? false),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateFeature(int $featureId, array $attributes): void
    {
        $updated = $this->centralConnection()->table('subscription_features')
            ->where('id', $featureId)
            ->update([
                'name' => $attributes['name'],
                'category' => $attributes['category'],
                'description' => $attributes['description'] ?? null,
                'is_active' => (bool) ($attributes['is_active'] ?? false),
                'updated_at' => now(),
            ]);

        if ($updated === 0 && ! $this->centralConnection()->table('subscription_features')->where('id', $featureId)->exists()) {
            abort(404);
        }
    }

    private function createPricesAndEntitlements(
        Connection $database,
        int $versionId,
        array $prices,
        array $entitlements,
        mixed $now,
    ): void {
        $activeFeatureIds = $database->table('subscription_features')
            ->where('is_active', true)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        foreach (['monthly', 'yearly'] as $cycle) {
            $price = $prices[$cycle] ?? null;
            if (! is_array($price) || ! is_numeric($price['amount'] ?? null) || (float) $price['amount'] < 0) {
                continue;
            }

            $priceId = $database->table('subscription_plan_prices')->insertGetId([
                'subscription_plan_version_id' => $versionId,
                'billing_cycle' => $cycle,
                'amount_paise' => (int) round((float) $price['amount'] * 100),
                'currency' => strtoupper($price['currency'] ?? 'INR'),
                'tax_mode' => $price['tax_mode'] ?? 'exclusive',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($activeFeatureIds as $featureId) {
                $database->table('subscription_plan_entitlements')->insert([
                    'subscription_plan_price_id' => $priceId,
                    'subscription_feature_id' => $featureId,
                    'value_json' => json_encode($entitlements[$cycle][$featureId] ?? false, JSON_THROW_ON_ERROR),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    private function normalizeEntitlements(Connection $database, array $entitlements): array
    {
        $features = $database->table('subscription_features')
            ->where('is_active', true)
            ->get(['id', 'entitlement_type'])
            ->keyBy('id');
        $normalized = ['monthly' => [], 'yearly' => []];

        foreach ($entitlements as $cycle => $cycleEntitlements) {
            if (! in_array($cycle, ['monthly', 'yearly'], true) || ! is_array($cycleEntitlements)) {
                throw ValidationException::withMessages([
                    'entitlements' => 'The submitted feature access configuration is invalid.',
                ]);
            }

            foreach ($cycleEntitlements as $submittedId => $settings) {
                $featureId = filter_var((string) $submittedId, FILTER_VALIDATE_INT);
                $feature = $featureId === false ? null : $features->get($featureId);

                if (! $feature || ! is_array($settings)) {
                    throw ValidationException::withMessages([
                        'entitlements' => 'A selected feature is unavailable. Refresh the page and try again.',
                    ]);
                }

                if ($feature->entitlement_type === 'limit') {
                    $value = match ($settings['mode'] ?? null) {
                        'base' => false,
                        'unlimited' => true,
                        'limited' => $this->positiveFeatureLimit($settings['limit'] ?? null),
                        default => throw ValidationException::withMessages([
                            'entitlements' => 'Choose a valid limit mode for each limited feature.',
                        ]),
                    };
                } elseif ($feature->entitlement_type === 'boolean') {
                    if (isset($settings['mode']) || isset($settings['limit'])) {
                        throw ValidationException::withMessages([
                            'entitlements' => 'The submitted feature access configuration does not match the feature type.',
                        ]);
                    }

                    $value = filter_var(
                        $settings['enabled'] ?? false,
                        FILTER_VALIDATE_BOOLEAN,
                        FILTER_NULL_ON_FAILURE,
                    );

                    if ($value === null) {
                        throw ValidationException::withMessages([
                            'entitlements' => 'Boolean feature access must be enabled or disabled.',
                        ]);
                    }
                } else {
                    throw new \LogicException('The subscription feature has an unsupported entitlement type.');
                }

                $normalized[$cycle][$featureId] = $value;
            }
        }

        return $normalized;
    }

    private function positiveFeatureLimit(mixed $value): int
    {
        $limit = filter_var($value, FILTER_VALIDATE_INT);

        if ($limit === false || $limit < 1 || $limit > 65535) {
            throw ValidationException::withMessages([
                'entitlements' => 'Feature limits must be a whole number between 1 and 65535.',
            ]);
        }

        return $limit;
    }

    private function centralConnection(): Connection
    {
        return DB::connection(config('tenancy.database.central_connection'));
    }
}

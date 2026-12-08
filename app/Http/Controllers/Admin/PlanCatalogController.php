<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\PlanCatalogManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlanCatalogController extends Controller
{
    public function storePlan(Request $request, PlanCatalogManagementService $catalog): RedirectResponse
    {
        $validated = $request->validate($this->planRules(true));
        $this->ensureAtLeastOnePrice($validated['prices'] ?? []);
        $catalog->createPlan($validated);

        return redirect()->route('admin.plans.index')->with('status', 'Subscription plan created.');
    }

    public function updatePlan(
        Request $request,
        int $plan,
        PlanCatalogManagementService $catalog,
    ): RedirectResponse {
        $validated = $request->validate($this->planRules(false));
        $this->ensureAtLeastOnePrice($validated['prices'] ?? []);
        $catalog->updatePlan($plan, $validated);

        return redirect()->route('admin.plans.index')->with('status', 'Plan updated.');
    }

    public function destroyPlan(int $plan, PlanCatalogManagementService $catalog): RedirectResponse
    {
        $catalog->deletePlan($plan);

        return redirect()->route('admin.plans.index')->with('status', 'Subscription plan deleted.');
    }

    public function storeFeature(Request $request, PlanCatalogManagementService $catalog): RedirectResponse
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:100',
                'regex:/\A[a-z0-9][a-z0-9._-]*\z/',
                Rule::unique('subscription_features', 'code'),
            ],
            'name' => ['required', 'string', 'max:160'],
            'category' => ['required', 'string', 'max:80'],
            'entitlement_type' => ['required', Rule::in(['boolean', 'limit'])],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $catalog->createFeature($validated);

        return redirect()->route('admin.plans.index')->with('status', 'Feature added to the catalog.');
    }

    public function updateFeature(
        Request $request,
        int $feature,
        PlanCatalogManagementService $catalog,
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'category' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $catalog->updateFeature($feature, $validated);

        return redirect()->route('admin.plans.index')->with('status', 'Feature updated.');
    }

    public function destroyFeature(int $feature, PlanCatalogManagementService $catalog): RedirectResponse
    {
        $catalog->deleteFeature($feature);

        return redirect()->route('admin.plans.index')->with('status', 'Feature deleted from the catalog.');
    }

    /**
     * @return array<string, mixed>
     */
    private function planRules(bool $creating): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'is_selectable' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'display_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'prices' => ['required', 'array'],
            'prices.monthly' => ['nullable', 'array'],
            'prices.yearly' => ['nullable', 'array'],
            'entitlements' => ['nullable', 'array'],
            'entitlements.monthly' => ['nullable', 'array'],
            'entitlements.yearly' => ['nullable', 'array'],
            'entitlements.*.*' => ['required', 'array'],
            'entitlements.*.*.enabled' => ['nullable', 'boolean'],
            'entitlements.*.*.mode' => ['nullable', Rule::in(['base', 'limited', 'unlimited'])],
            'entitlements.*.*.limit' => ['nullable', 'integer', 'min:1', 'max:65535'],
        ];

        foreach (['monthly', 'yearly'] as $cycle) {
            $rules["prices.{$cycle}.amount"] = ['nullable', 'numeric', 'min:0', 'max:42949672.95'];
            $rules["prices.{$cycle}.currency"] = [
                'nullable',
                'required_with:prices.'.$cycle.'.amount',
                'string',
                'size:3',
                'alpha',
            ];
            $rules["prices.{$cycle}.tax_mode"] = [
                'nullable',
                'required_with:prices.'.$cycle.'.amount',
                Rule::in(['inclusive', 'exclusive']),
            ];
        }

        if ($creating) {
            $rules['code'] = [
                'required',
                'string',
                'max:60',
                'regex:/\A[a-z0-9][a-z0-9_-]*\z/',
                Rule::unique('subscription_plans', 'code'),
            ];
        }

        return $rules;
    }

    /**
     * @param  array<string, mixed>  $prices
     */
    private function ensureAtLeastOnePrice(array $prices): void
    {
        foreach (['monthly', 'yearly'] as $cycle) {
            if (is_numeric($prices[$cycle]['amount'] ?? null)) {
                return;
            }
        }

        throw ValidationException::withMessages([
            'prices' => 'Enter at least one monthly or yearly price.',
        ]);
    }
}

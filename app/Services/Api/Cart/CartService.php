<?php

namespace App\Services\Api\Cart;

use App\Models\Cart;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\MenuAddon;
use App\Models\MenuVariant;
use App\Models\RestaurantTable;
use App\Models\Waiter;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function __construct(private SubscriptionService $subscriptions) {}

    public function getForTable(int $tableId): ?Cart
    {
        return Cart::activeForTable($tableId);
    }

    public function storeForTable(int $tableId, array $data): Cart
    {
        $this->ensureTaxFeature($data['tax_percent'] ?? 0);

        $table = RestaurantTable::findOrFail($tableId);

        $customerId = $data['customer_id'] ?? null;
        if (! $customerId && ! empty($data['customer_phone'])) {
            $customerId = Customer::findOrCreateByPhone(
                $data['customer_phone'],
                $data['customer_name'] ?? null
            )->id;
        }

        $waiterName = ! empty($data['waiter_id'])
            ? Waiter::find($data['waiter_id'])?->name
            : null;

        return DB::transaction(function () use ($tableId, $data, $customerId, $waiterName) {
            $cart = Cart::getOrCreateForTable($tableId);

            $cart->update([
                'order_type' => Cart::TYPE_DINE_IN,
                'table_id' => $tableId,
                'waiter_id' => $data['waiter_id'] ?? null,
                'waiter_name' => $waiterName,
                'customer_id' => $customerId,
                'discount_type' => $data['discount_type'] ?? Cart::DISCOUNT_PERCENT,
                'discount_value' => $data['discount_value'] ?? 0,
                'tax_percent' => $data['tax_percent'] ?? 0,
                'notes' => $data['notes'] ?? null,
                'user_id' => Auth::user()->id,
            ]);

            // $table->markOccupied();
            $cart->recalculate();

            return $cart->fresh();
        });
    }

    public function addItem(int $tableId, array $data): Cart
    {
        $cart = Cart::activeForTable($tableId);
        if (! $cart) {
            throw ValidationException::withMessages([
                'cart' => "Pehle cart banao (POST /api/cart/{$tableId})",
            ]);
        }

        $menu = Menu::findOrFail($data['menu_id']);
        if (! $menu->isAvailable()) {
            throw ValidationException::withMessages([
                'menu_id' => 'Yeh menu available nahi hai',
            ]);
        }

        $variant = $this->resolveVariant($menu, $data['variant_id'] ?? null);
        $unitPrice = (float) ($variant?->price ?? $menu->price);
        $quantity = (int) ($data['quantity'] ?? 1);

        return DB::transaction(function () use ($cart, $menu, $variant, $unitPrice, $quantity, $data) {
            // 1. Create item (addons_total = 0 for now)
            $item = $cart->items()->create([
                'menu_id' => $menu->id,
                'variant_id' => $variant?->id,
                'menu_name' => $menu->name,
                'variant_name' => $variant?->name,
                'base_price' => $menu->price,
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'line_total' => $unitPrice * $quantity,
                'addons_total' => 0,
                'notes' => $data['notes'] ?? null,
            ]);

            // 2. Insert addons
            $this->syncAddons($item, $menu->id, $data['addon_ids'] ?? []);

            // 3. Recalculate line total (base + addons) * qty
            $item->refresh()->recalculateLineTotal();

            // 4. Recalculate cart totals
            $cart->recalculate();

            return $cart->fresh();
        });
    }

    public function updateItem(int $tableId, int $itemId, array $data): Cart
    {
        $cart = Cart::activeForTable($tableId);
        if (! $cart) {
            throw ValidationException::withMessages(['cart' => 'No active cart for this table']);
        }

        $item = $cart->items()->find($itemId);
        if (! $item) {
            throw ValidationException::withMessages(['item' => 'Item not found']);
        }

        return DB::transaction(function () use ($cart, $item, $data) {
            if (isset($data['quantity'])) {
                $item->quantity = $data['quantity'];
            }
            if (isset($data['notes'])) {
                $item->notes = $data['notes'];
            }

            if (array_key_exists('addon_ids', $data)) {
                $item->addons()->delete();
                $this->syncAddons($item, $item->menu_id, $data['addon_ids'] ?? []);
            }

            $item->save();
            $item->refresh()->recalculateLineTotal();
            $cart->recalculate();

            return $cart->fresh();
        });
    }

    public function removeItem(int $tableId, int $itemId): Cart
    {
        $cart = Cart::activeForTable($tableId);
        if (! $cart) {
            throw ValidationException::withMessages(['cart' => 'No active cart for this table']);
        }

        $item = $cart->items()->find($itemId);
        if (! $item) {
            throw ValidationException::withMessages(['item' => 'Item not found']);
        }

        $item->delete();
        $cart->recalculate();

        return $cart->fresh();
    }

    public function setDiscount(int $tableId, array $data): Cart
    {
        $cart = Cart::activeForTable($tableId);
        if (! $cart) {
            throw ValidationException::withMessages(['cart' => 'No active cart for this table']);
        }

        if ($data['discount_type'] === Cart::DISCOUNT_PERCENT && $data['discount_value'] > 100) {
            throw ValidationException::withMessages(['discount_value' => 'Percent max 100']);
        }

        $cart->update([
            'discount_type' => $data['discount_type'],
            'discount_value' => $data['discount_value'],
        ]);
        $cart->recalculate();

        return $cart->fresh();
    }

    public function setTax(int $tableId, array $data): Cart
    {
        $this->ensureTaxFeature($data['tax_percent']);

        $cart = Cart::activeForTable($tableId);
        if (! $cart) {
            throw ValidationException::withMessages(['cart' => 'No active cart for this table']);
        }

        $cart->update(['tax_percent' => $data['tax_percent']]);
        $cart->recalculate();

        return $cart->fresh();
    }

    public function checkout(int $tableId): Cart
    {
        $cart = Cart::activeForTable($tableId);
        if (! $cart) {
            throw ValidationException::withMessages(['cart' => 'No active cart for this table']);
        }

        if ($cart->items()->count() === 0) {
            throw ValidationException::withMessages(['cart' => 'Cart khaali hai']);
        }

        return DB::transaction(function () use ($cart, $tableId) {
            $cart->update(['status' => Cart::STATUS_ORDERED]);
            RestaurantTable::find($tableId)?->markAvailable();

            return $cart->fresh();
        });
    }

    public function clear(int $tableId): void
    {
        $cart = Cart::activeForTable($tableId);
        if (! $cart) {
            throw ValidationException::withMessages(['cart' => 'No active cart for this table']);
        }

        DB::transaction(function () use ($cart, $tableId) {
            $cart->items()->delete();
            RestaurantTable::find($tableId)?->markAvailable();

            $cart->update([
                'subtotal' => 0,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'total' => 0,
                'status' => Cart::STATUS_CANCELLED,
            ]);
        });
    }

    // ───────────────────────────── Helpers ─────────────────────────────

    private function resolveVariant(Menu $menu, ?int $variantId): ?MenuVariant
    {
        if ($variantId) {
            $variant = MenuVariant::where('menu_id', $menu->id)
                ->where('id', $variantId)
                ->where('is_active', true)
                ->first();

            if (! $variant) {
                throw ValidationException::withMessages([
                    'variant_id' => 'Variant is menu se belong nahi karta',
                ]);
            }

            return $variant;
        }

        return $menu->variants()->where('is_active', true)->first()
            ?? $menu->variants()->where('is_active', true)->first();
    }

    /**
     * Insert addons for a cart item.
     *
     * NOTE: We only filter by id + is_active (menu ownership is already
     * validated via the request or ignored intentionally). If your
     * menu_addons table uses a different FK column (e.g. menu_item_id),
     * add ->where('menu_item_id', $menuId) here.
     */
    private function syncAddons($item, int $menuId, array $addonIds): void
    {
        if (empty($addonIds)) {
            return;
        }

        $addons = MenuAddon::whereIn('id', $addonIds)
            ->where('is_active', true)
            ->get();

        // Optional: strict menu ownership check (uncomment if needed)
        // $addons = $addons->filter(fn ($a) => (int) $a->menu_id === (int) $menuId);

        foreach ($addons as $addon) {
            $item->addons()->create([
                'addon_id' => $addon->id,
                'addon_name' => $addon->name,
                'price' => $addon->price,
            ]);
        }

        // 🔍 Debug (uncomment to verify)
        // logger()->info('syncAddons', [
        //     'item_id'   => $item->id,
        //     'menu_id'   => $menuId,
        //     'requested' => $addonIds,
        //     'inserted'  => $addons->pluck('id')->toArray(),
        // ]);
    }

    private function ensureTaxFeature(int|float|string $taxPercent): void
    {
        if ((float) $taxPercent <= 0) {
            return;
        }

        $tenantId = tenant()?->getTenantKey();
        if (! $tenantId || ! $this->subscriptions->tenantHasFeature((string) $tenantId, 'tax.vat_management')) {
            throw ValidationException::withMessages([
                'tax_percent' => 'The active subscription does not include VAT and tax management.',
            ]);
        }
    }
}

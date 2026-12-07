<?php

namespace App\Services\Api\Order;

use App\Jobs\GenerateAndSendOrderInvoice;
use App\Models\Cart;
use App\Models\Order;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class OrderService
{
    public function __construct(private SubscriptionService $subscriptions) {}

    /**
     * @return Collection<int, Order>
     */
    public function list(
        ?string $date = null,
        ?string $year = null,
        ?string $from = null,
        ?string $to = null,
    ): Collection {
        return Order::with(['cart', 'cart.customer', 'payments'])
            ->when($date, fn ($q) => $q->whereDate('created_at', $date))
            ->when($year, fn ($q) => $q->where('invoice_year', (int) $year))
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->latest('id')
            ->get();
    }

    public function find(string $orderId): ?Order
    {
        return Order::query()->where('id', $orderId)->first();
    }

    /**
     * @param  array{name: string, type?: string|null, image?: UploadedFile|null, is_active?: bool|int|string}  $attributes
     */
    public function create(array $attributes): Order
    {
        $payments = $attributes['payments'] ?? [];

        if (count($payments) > 1) {
            $tenantId = tenant()?->getTenantKey();
            if (! $tenantId || ! $this->subscriptions->tenantHasFeature((string) $tenantId, 'payments.multi_method')) {
                throw ValidationException::withMessages([
                    'payments' => 'The active subscription does not include multiple payment methods.',
                ]);
            }
        }

        unset($attributes['payments']);

        $order = DB::transaction(function () use ($attributes, $payments) {
            $order = Order::create($attributes);

            foreach ($payments as $method => $amount) {
                $order->payments()->create([
                    'payment_method' => $method,
                    'amount' => $amount,
                    'status' => 'completed',
                ]);
            }
            Cart::where('id', $order->cart_id)->update(['status' => 'ordered']);

            return $order;
        });

        $order = $order->refresh();
        $tenantId = tenant()?->getTenantKey();

        if (! $tenantId) {
            throw new RuntimeException('Creating an order invoice requires an active tenant.');
        }

        $dispatchId = (string) Str::uuid();

        GenerateAndSendOrderInvoice::dispatch(
            (string) tenant()->getTenantKey(),
            (int) $order->getKey(),
            $dispatchId,
        );

        return $order;
    }

    /**
     * @param  array{name?: string, type?: string|null, image?: UploadedFile|null, is_active?: bool|int|string}  $attributes
     */
    public function update(string $orderId, array $attributes): ?Order
    {
        $order = $this->find($orderId);
        if (! $order) {
            return null;
        }
        if (($attributes['image'] ?? null) instanceof UploadedFile) {
            $attributes['image'] = $this->storeImage($attributes['image']);
        }
        $order->fill($attributes);
        $order->save();

        return $order->refresh();
    }

    public function delete(string $orderId): bool
    {
        $order = $this->find($orderId);
        if (! $order) {
            return false;
        }
        $order->delete();

        return true;
    }
}

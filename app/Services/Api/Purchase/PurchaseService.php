<?php

namespace App\Services\Api\Purchase;

use App\Models\Material;
use App\Models\MaterialTransaction;
use App\Models\Purchase;
use App\Services\Api\Material\MaterialTransactionService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PurchaseService
{
    private const PER_PAGE = 20;

    public function __construct(private MaterialTransactionService $materialTransactions) {}

    /**
     * @param  array{from_date?: string, to_date?: string}  $filters
     * @return LengthAwarePaginator<int, Purchase>
     */
    public function list(array $filters): LengthAwarePaginator
    {
        $query = Purchase::query()
            ->with('items.material')
            ->orderByDesc('purchase_date')
            ->orderByDesc('id');

        if (! isset($filters['from_date']) && ! isset($filters['to_date'])) {
            $query->whereDate('purchase_date', now()->toDateString());
        } else {
            if (isset($filters['from_date'])) {
                $query->whereDate('purchase_date', '>=', $filters['from_date']);
            }

            if (isset($filters['to_date'])) {
                $query->whereDate('purchase_date', '<=', $filters['to_date']);
            }
        }

        return $query->paginate(self::PER_PAGE)->withQueryString();
    }

    public function find(string $purchaseId): ?Purchase
    {
        return Purchase::query()
            ->with('items.material')
            ->find($purchaseId);
    }

    /**
     * @param  array{purchase_date: string, items: array<int, array{material_id: int, quantity: int|float|string, purchase_amount: int|float|string}>}  $attributes
     */
    public function create(array $attributes): Purchase
    {
        return DB::connection('tenant')->transaction(function () use ($attributes): Purchase {
            $existingPurchases = Purchase::query()
                ->where('purchase_date', $attributes['purchase_date'])
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);
            $purchaseNumber = str_replace('-', '', $attributes['purchase_date'])
                .'-'.str_pad((string) ($existingPurchases->count() + 1), 3, '0', STR_PAD_LEFT);
            $purchase = Purchase::query()->create([
                'purchase_id' => 'PUR-'.$purchaseNumber,
                'purchase_date' => $attributes['purchase_date'],
            ]);

            $materialIds = array_values(array_unique(array_map(
                static fn (array $item): int => (int) $item['material_id'],
                $attributes['items'],
            )));
            sort($materialIds);
            $materials = Material::query()
                ->whereIn('id', $materialIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy(fn (Material $material): int => (int) $material->getKey());

            foreach ($attributes['items'] as $itemAttributes) {
                $material = $materials->get((int) $itemAttributes['material_id']);

                if (! $material) {
                    throw new RuntimeException('A selected material could not be found.');
                }

                $transaction = $this->materialTransactions->create((string) $material->getKey(), [
                    'transaction_type' => MaterialTransaction::TYPE_STOCK_IN,
                    'transaction_mode' => MaterialTransaction::MODE_AUTO,
                    'quantity' => $itemAttributes['quantity'],
                    'purchase_amount' => $itemAttributes['purchase_amount'],
                    'purchase_id' => (int) $purchase->getKey(),
                    'transaction_date' => $purchase->purchase_date->format('Y-m-d'),
                ]);

                if (! $transaction) {
                    throw new RuntimeException('The stock-in transaction could not be created.');
                }

                $purchase->items()->create([
                    'material_id' => $material->getKey(),
                    'quantity' => $transaction->quantity,
                    'purchase_rate' => $transaction->rate,
                ]);
            }

            return $purchase->load('items.material');
        }, attempts: 5);
    }
}

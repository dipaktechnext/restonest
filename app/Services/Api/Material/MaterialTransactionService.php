<?php

namespace App\Services\Api\Material;

use App\Models\Material;
use App\Models\MaterialTransaction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MaterialTransactionService
{
    /**
     * @param  array{transaction_type?: string, from_date?: string, to_date?: string}  $filters
     * @return array{
     *   transactions: Collection<int, MaterialTransaction>,
     *   summary: array{total_stock_in: float, total_stock_out: float, total_returns: float, current_balance: float, total_transactions: int}
     * }|null
     */
    public function history(string $materialId, array $filters): ?array
    {
        $material = Material::query()->find($materialId);

        if (! $material) {
            return null;
        }

        $query = MaterialTransaction::query()->where('material_id', $material->getKey());

        if (isset($filters['transaction_type'])) {
            $query->where('transaction_type', $filters['transaction_type']);
        }

        if (isset($filters['from_date'])) {
            $query->whereDate('transaction_date', '>=', $filters['from_date']);
        }

        if (isset($filters['to_date'])) {
            $query->whereDate('transaction_date', '<=', $filters['to_date']);
        }

        $totalStockIn = (float) (clone $query)
            ->where('transaction_type', MaterialTransaction::TYPE_STOCK_IN)
            ->sum('quantity');
        $totalStockOut = (float) (clone $query)
            ->where('transaction_type', MaterialTransaction::TYPE_STOCK_OUT)
            ->sum('quantity');
        $totalReturns = (float) (clone $query)
            ->where('transaction_type', MaterialTransaction::TYPE_RETURN)
            ->sum('quantity');
        $totalTransactions = (clone $query)->count();

        $allTransactions = MaterialTransaction::query()->where('material_id', $material->getKey());
        $allStockIn = (float) (clone $allTransactions)
            ->where('transaction_type', MaterialTransaction::TYPE_STOCK_IN)
            ->sum('quantity');
        $allStockOut = (float) (clone $allTransactions)
            ->where('transaction_type', MaterialTransaction::TYPE_STOCK_OUT)
            ->sum('quantity');
        $allReturns = (float) (clone $allTransactions)
            ->where('transaction_type', MaterialTransaction::TYPE_RETURN)
            ->sum('quantity');
        $inventory = $this->inventoryState($material);
        $transactions = $query->orderByDesc('transaction_date')->orderByDesc('id')->get();

        foreach ($transactions as $transaction) {
            $transaction->setAttribute('rate', $inventory['transaction_rates'][$transaction->getKey()] ?? null);
        }

        return [
            'transactions' => $transactions,
            'summary' => [
                'total_stock_in' => round($totalStockIn, 3),
                'total_stock_out' => round($totalStockOut, 3),
                'total_returns' => round($totalReturns, 3),
                'current_balance' => $inventory['quantity'],
                'total_transactions' => $totalTransactions,
            ],
        ];
    }

    /**
     * @param  array{transaction_type: string, transaction_mode?: string, quantity: int|float|string, purchase_amount?: int|float|string, purchase_id?: int, transaction_date?: string, note?: string|null}  $attributes
     */
    public function create(string $materialId, array $attributes): ?MaterialTransaction
    {
        return DB::connection('tenant')->transaction(function () use ($materialId, $attributes): ?MaterialTransaction {
            $material = Material::query()->lockForUpdate()->find($materialId);

            if (! $material) {
                return null;
            }

            if (
                $attributes['transaction_type'] === MaterialTransaction::TYPE_STOCK_IN
                && ! isset($attributes['purchase_amount'])
            ) {
                throw ValidationException::withMessages([
                    'purchase_amount' => ['The purchase amount field is required for stock-in transactions.'],
                ]);
            }

            $inventory = $this->inventoryState($material);
            $quantity = (float) $attributes['quantity'];

            if (
                $attributes['transaction_type'] === MaterialTransaction::TYPE_STOCK_OUT
                && $quantity > $inventory['quantity'] + 0.000001
            ) {
                throw ValidationException::withMessages([
                    'quantity' => ['The stock out quantity cannot exceed the current balance.'],
                ]);
            }

            if ($attributes['transaction_type'] === MaterialTransaction::TYPE_STOCK_IN) {
                $amount = round((float) $attributes['purchase_amount'], 2);
                $rate = $amount / $quantity;
            } else {
                $rate = $inventory['average_rate'];
                $amount = round($quantity * $inventory['average_rate'], 2, PHP_ROUND_HALF_UP);
            }

            $transactionAttributes = [
                'transaction_type' => $attributes['transaction_type'],
                'transaction_mode' => $attributes['transaction_mode'] ?? MaterialTransaction::MODE_MANUAL,
                'item_name' => $material->item_name,
                'unit_type' => $material->unit_type,
                'quantity' => $quantity,
                'amount' => $amount,
                'transaction_date' => $attributes['transaction_date'] ?? now()->toDateString(),
                'note' => $attributes['note'] ?? null,
            ];

            if (isset($attributes['purchase_id'])) {
                $transactionAttributes['purchase_id'] = $attributes['purchase_id'];
            }

            $transaction = $material->transactions()->create($transactionAttributes);
            $transaction->setAttribute('rate', round($rate, 10));

            return $transaction;
        }, attempts: 5);
    }

    /**
     * @return array{quantity: float, average_rate: float, transaction_rates: array<int, float>}
     */
    private function inventoryState(Material $material): array
    {
        $balance = (float) $material->initial_stock;
        $inventoryValue = 0.0;
        $transactionRates = [];

        foreach ($material->transactions()->orderBy('id')->get([
            'id',
            'transaction_type',
            'quantity',
            'amount',
        ]) as $transaction) {
            $quantity = (float) $transaction->quantity;
            $rate = $balance > 0 ? $inventoryValue / $balance : 0.0;

            if ($transaction->transaction_type === MaterialTransaction::TYPE_STOCK_IN) {
                $rate = $quantity > 0 ? (float) $transaction->amount / $quantity : 0.0;
                $balance += $quantity;
                $inventoryValue += (float) $transaction->amount;
            } elseif ($transaction->transaction_type === MaterialTransaction::TYPE_STOCK_OUT) {
                $balance -= $quantity;
                $inventoryValue -= $quantity * $rate;
            } else {
                $balance += $quantity;
                $inventoryValue += $quantity * $rate;
            }

            $transactionRates[$transaction->getKey()] = round($rate, 10);

            if ($balance <= 0.0000001) {
                $balance = 0.0;
                $inventoryValue = 0.0;
            } else {
                $inventoryValue = round($inventoryValue, 12);
            }
        }

        return [
            'quantity' => round($balance, 3),
            'average_rate' => $balance > 0 ? $inventoryValue / $balance : 0.0,
            'transaction_rates' => $transactionRates,
        ];
    }
}

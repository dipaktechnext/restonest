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

        return [
            'transactions' => $query->orderByDesc('transaction_date')->orderByDesc('id')->get(),
            'summary' => [
                'total_stock_in' => round($totalStockIn, 3),
                'total_stock_out' => round($totalStockOut, 3),
                'total_returns' => round($totalReturns, 3),
                'current_balance' => round((float) $material->initial_stock + $allStockIn + $allReturns - $allStockOut, 3),
                'total_transactions' => $totalTransactions,
            ],
        ];
    }

    /**
     * @param  array{transaction_type: string, transaction_mode?: string, quantity: int|float|string, amount?: int|float|string, transaction_date?: string, note?: string|null}  $attributes
     */
    public function create(string $materialId, array $attributes): ?MaterialTransaction
    {
        return DB::connection('tenant')->transaction(function () use ($materialId, $attributes): ?MaterialTransaction {
            $material = Material::query()->lockForUpdate()->find($materialId);

            if (! $material) {
                return null;
            }

            $stockIn = (float) $material->transactions()
                ->where('transaction_type', MaterialTransaction::TYPE_STOCK_IN)
                ->sum('quantity');
            $stockOut = (float) $material->transactions()
                ->where('transaction_type', MaterialTransaction::TYPE_STOCK_OUT)
                ->sum('quantity');
            $returns = (float) $material->transactions()
                ->where('transaction_type', MaterialTransaction::TYPE_RETURN)
                ->sum('quantity');
            $currentBalance = (float) $material->initial_stock + $stockIn + $returns - $stockOut;
            $quantity = (float) $attributes['quantity'];

            if ($attributes['transaction_type'] === MaterialTransaction::TYPE_STOCK_OUT && $quantity > $currentBalance) {
                throw ValidationException::withMessages([
                    'quantity' => ['The stock out quantity cannot exceed the current balance.'],
                ]);
            }

            return $material->transactions()->create([
                'transaction_type' => $attributes['transaction_type'],
                'transaction_mode' => $attributes['transaction_mode'] ?? MaterialTransaction::MODE_MANUAL,
                'item_name' => $material->item_name,
                'unit_type' => $material->unit_type,
                'quantity' => $quantity,
                'amount' => $attributes['amount'] ?? 0,
                'transaction_date' => $attributes['transaction_date'] ?? now()->toDateString(),
                'note' => $attributes['note'] ?? null,
            ]);
        });
    }
}

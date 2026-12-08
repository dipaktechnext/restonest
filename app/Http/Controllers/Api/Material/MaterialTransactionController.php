<?php

namespace App\Http\Controllers\Api\Material;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Material\IndexMaterialTransactionsRequest;
use App\Http\Requests\Api\Material\StoreMaterialTransactionRequest;
use App\Http\Resources\Api\Material\MaterialTransactionResource;
use App\Services\Api\Material\MaterialTransactionService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class MaterialTransactionController extends Controller
{
    use ApiResponse;

    public function index(
        IndexMaterialTransactionsRequest $request,
        string $material,
        MaterialTransactionService $transactions,
    ): JsonResponse {
        $history = $transactions->history($material, $request->validated());

        if (! $history) {
            return $this->errorResponse('Material not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse([
            'summary' => $history['summary'],
            'transactions' => MaterialTransactionResource::collection($history['transactions'])->resolve($request),
        ]);
    }

    public function store(
        StoreMaterialTransactionRequest $request,
        string $material,
        MaterialTransactionService $transactions,
    ): JsonResponse {
        $transaction = $transactions->create($material, $request->validated());

        if (! $transaction) {
            return $this->errorResponse('Material not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse(
            (new MaterialTransactionResource($transaction))->resolve($request),
            Response::HTTP_CREATED,
        );
    }
}

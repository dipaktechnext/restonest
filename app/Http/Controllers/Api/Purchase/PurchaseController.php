<?php

namespace App\Http\Controllers\Api\Purchase;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Purchase\IndexPurchaseRequest;
use App\Http\Requests\Api\Purchase\StorePurchaseRequest;
use App\Http\Resources\Api\Purchase\PurchaseResource;
use App\Services\Api\Purchase\PurchaseService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PurchaseController extends Controller
{
    use ApiResponse;

    public function index(IndexPurchaseRequest $request, PurchaseService $purchases): JsonResponse
    {
        return PurchaseResource::collection($purchases->list($request->validated()))->response();
    }

    public function store(StorePurchaseRequest $request, PurchaseService $purchases): JsonResponse
    {
        $purchase = $purchases->create($request->validated());

        return $this->successResponse(
            (new PurchaseResource($purchase))->resolve($request),
            Response::HTTP_CREATED,
        );
    }

    public function show(string $purchase, PurchaseService $purchases, Request $request): JsonResponse
    {
        $model = $purchases->find($purchase);

        if (! $model) {
            return $this->errorResponse('Purchase not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new PurchaseResource($model))->resolve($request));
    }
}

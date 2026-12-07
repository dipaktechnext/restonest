<?php

namespace App\Http\Controllers\Api\MenuItem;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\MenuItem\StoreMenuVariantRequest;
use App\Http\Requests\Api\MenuItem\UpdateMenuVariantRequest;
use App\Http\Resources\Api\MenuItem\MenuVariantResource;
use App\Services\Api\MenuItem\MenuVariantService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MenuVariantController extends Controller
{
    use ApiResponse;

    public function index(Request $request, string $menuItem, MenuVariantService $variants): JsonResponse
    {
        $models = $variants->list($menuItem);

        if (! $models) {
            return $this->errorResponse('Menu item not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse(MenuVariantResource::collection($models)->resolve($request));
    }

    public function store(
        StoreMenuVariantRequest $request,
        string $menuItem,
        MenuVariantService $variants,
    ): JsonResponse {
        $model = $variants->create($menuItem, $request->validated());

        if (! $model) {
            return $this->errorResponse('Menu item not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse(
            (new MenuVariantResource($model))->resolve($request),
            Response::HTTP_CREATED,
        );
    }

    public function show(
        Request $request,
        string $menuItem,
        string $variant,
        MenuVariantService $variants,
    ): JsonResponse {
        $model = $variants->find($menuItem, $variant);

        if (! $model) {
            return $this->errorResponse('Menu variant not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new MenuVariantResource($model))->resolve($request));
    }

    public function update(
        UpdateMenuVariantRequest $request,
        string $menuItem,
        string $variant,
        MenuVariantService $variants,
    ): JsonResponse {
        $model = $variants->update($menuItem, $variant, $request->validated());

        if (! $model) {
            return $this->errorResponse('Menu variant not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new MenuVariantResource($model))->resolve($request));
    }

    public function destroy(
        string $menuItem,
        string $variant,
        MenuVariantService $variants,
    ): Response|JsonResponse {
        if (! $variants->delete($menuItem, $variant)) {
            return $this->errorResponse('Menu variant not found.', Response::HTTP_NOT_FOUND);
        }

        return response()->noContent();
    }
}

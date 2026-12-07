<?php

namespace App\Http\Controllers\Api\MenuItem;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\MenuItem\IndexMenuItemRequest;
use App\Http\Requests\Api\MenuItem\StoreMenuItemRequest;
use App\Http\Requests\Api\MenuItem\UpdateMenuItemRequest;
use App\Http\Resources\Api\MenuItem\MenuItemResource;
use App\Services\Api\MenuItem\MenuItemService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MenuItemController extends Controller
{
    use ApiResponse;

    public function index(IndexMenuItemRequest $request, MenuItemService $menuItems): JsonResponse
{
    $data = MenuItemResource::collection(
        $menuItems->list($request->categoryId(), $request->type())
    )->resolve($request);

    return $this->successResponse($data);
}

    public function store(StoreMenuItemRequest $request, MenuItemService $menuItems): JsonResponse
    {
        $menuItem = $menuItems->create($request->validated());
        $data = (new MenuItemResource($menuItem))->resolve($request);

        return $this->successResponse($data, Response::HTTP_CREATED);
    }

    public function show(Request $request, string $menuItem, MenuItemService $menuItems): JsonResponse
    {
        $model = $menuItems->find($menuItem);

        if (! $model) {
            return $this->errorResponse('Menu item not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new MenuItemResource($model))->resolve($request));
    }

    public function update(
        UpdateMenuItemRequest $request,
        string $menuItem,
        MenuItemService $menuItems,
    ): JsonResponse {
        $model = $menuItems->update($menuItem, $request->validated());

        if (! $model) {
            return $this->errorResponse('Menu item not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new MenuItemResource($model))->resolve($request));
    }

    public function destroy(string $menuItem, MenuItemService $menuItems): Response|JsonResponse
    {
        if (! $menuItems->delete($menuItem)) {
            return $this->errorResponse('Menu item not found.', Response::HTTP_NOT_FOUND);
        }

        return response()->noContent();
    }
}

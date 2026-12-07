<?php

namespace App\Http\Controllers\Api\MenuItem;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\MenuItem\StoreMenuAddonRequest;
use App\Http\Requests\Api\MenuItem\UpdateMenuAddonRequest;
use App\Http\Resources\Api\MenuItem\MenuAddonResource;
use App\Services\Api\MenuItem\MenuAddonService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MenuAddonController extends Controller
{
    use ApiResponse;

    public function index(Request $request, string $menuItem, MenuAddonService $addons): JsonResponse
    {
        $models = $addons->list($menuItem);

        if (! $models) {
            return $this->errorResponse('Menu item not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse(MenuAddonResource::collection($models)->resolve($request));
    }

    public function store(
        StoreMenuAddonRequest $request,
        string $menuItem,
        MenuAddonService $addons,
    ): JsonResponse {
        $model = $addons->create($menuItem, $request->validated());

        if (! $model) {
            return $this->errorResponse('Menu item not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse(
            (new MenuAddonResource($model))->resolve($request),
            Response::HTTP_CREATED,
        );
    }

    public function show(
        Request $request,
        string $menuItem,
        string $addon,
        MenuAddonService $addons,
    ): JsonResponse {
        $model = $addons->find($menuItem, $addon);

        if (! $model) {
            return $this->errorResponse('Menu add-on not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new MenuAddonResource($model))->resolve($request));
    }

    public function update(
        UpdateMenuAddonRequest $request,
        string $menuItem,
        string $addon,
        MenuAddonService $addons,
    ): JsonResponse {
        $model = $addons->update($menuItem, $addon, $request->validated());

        if (! $model) {
            return $this->errorResponse('Menu add-on not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new MenuAddonResource($model))->resolve($request));
    }

    public function destroy(
        string $menuItem,
        string $addon,
        MenuAddonService $addons,
    ): Response|JsonResponse {
        if (! $addons->delete($menuItem, $addon)) {
            return $this->errorResponse('Menu add-on not found.', Response::HTTP_NOT_FOUND);
        }

        return response()->noContent();
    }
}

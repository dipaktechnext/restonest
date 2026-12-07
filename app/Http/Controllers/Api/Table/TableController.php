<?php

namespace App\Http\Controllers\Api\Table;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Table\StoreRestaurantTableRequest;
use App\Http\Requests\Api\Table\UpdateRestaurantTableRequest;
use App\Http\Resources\Api\Table\RestaurantTableResource;
use App\Services\Api\Table\RestaurantTableService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TableController extends Controller
{
    use ApiResponse;

    public function index(Request $request, RestaurantTableService $tables): JsonResponse
    {
        $data = RestaurantTableResource::collection($tables->list())->resolve($request);

        return $this->successResponse($data);
    }

    public function store(
        StoreRestaurantTableRequest $request,
        RestaurantTableService $tables,
    ): JsonResponse {
        $table = $tables->create($request->validated());
        $data = (new RestaurantTableResource($table))->resolve($request);

        return $this->successResponse($data, Response::HTTP_CREATED);
    }

    public function show(
        Request $request,
        string $table,
        RestaurantTableService $tables,
    ): JsonResponse {
        $model = $tables->find($table);

        if (! $model) {
            return $this->errorResponse('Table not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new RestaurantTableResource($model))->resolve($request));
    }

    public function update(
        UpdateRestaurantTableRequest $request,
        string $table,
        RestaurantTableService $tables,
    ): JsonResponse {
        $model = $tables->update($table, $request->validated());

        if (! $model) {
            return $this->errorResponse('Table not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new RestaurantTableResource($model))->resolve($request));
    }

    public function destroy(string $table, RestaurantTableService $tables): Response|JsonResponse
    {
        if (! $tables->delete($table)) {
            return $this->errorResponse('Table not found.', Response::HTTP_NOT_FOUND);
        }

         return $this->successResponse(["message" => "Table deleted successfully."]);
    }
}

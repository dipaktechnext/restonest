<?php

namespace App\Http\Controllers\Api\Waiter;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Waiter\IndexWaiterRequest;
use App\Http\Requests\Api\Waiter\StoreWaiterRequest;
use App\Http\Requests\Api\Waiter\UpdateWaiterRequest;
use App\Http\Resources\Api\Waiter\WaiterResource;
use App\Models\Waiter;
use App\Services\Api\Waiter\WaiterService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WaiterController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/waiters
     */
    public function index(IndexWaiterRequest $request, WaiterService $waiters): JsonResponse
    {
        $data = WaiterResource::collection(
            $waiters->list($request->filters(), $request->perPage())
        )->resolve($request);

        return $this->successResponse($data);
    }

    /**
     * POST /api/waiters
     */
    public function store(StoreWaiterRequest $request, WaiterService $waiters): JsonResponse
    {
        $waiter = $waiters->create($request->validated());
        $data   = (new WaiterResource($waiter))->resolve($request);

        return $this->successResponse($data, Response::HTTP_CREATED);
    }

    /**
     * GET /api/waiters/{waiter}
     */
    public function show(Request $request, string $waiter, WaiterService $waiters): JsonResponse
    {
        $model = $waiters->find($waiter);

        if (! $model) {
            return $this->errorResponse('Waiter not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new WaiterResource($model))->resolve($request));
    }

    /**
     * PUT/PATCH /api/waiters/{waiter}
     */
    public function update(
        UpdateWaiterRequest $request,
        string $waiter,
        WaiterService $waiters,
    ): JsonResponse {
        $model = $waiters->update($waiter, $request->validated());

        if (! $model) {
            return $this->errorResponse('Waiter not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new WaiterResource($model))->resolve($request));
    }

    /**
     * DELETE /api/waiters/{waiter}
     */
    public function destroy(string $waiter, WaiterService $waiters): Response|JsonResponse
    {
        if (! $waiters->delete($waiter)) {
            return $this->errorResponse('Waiter not found.', Response::HTTP_NOT_FOUND);
        }

       return $this->successResponse(["message" => "Waiter deleted successfully."]);
    }

    /* ---------------------------------------------------------------------
     |  Extra actions (soft-delete / status / bulk)
     * -------------------------------------------------------------------- */

    /**
     * POST /api/waiters/{id}/restore
     */
    public function restore(Request $request, int $id, WaiterService $waiters): JsonResponse
    {
        $model = $waiters->restore($id);

        if (! $model) {
            return $this->errorResponse('Waiter not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new WaiterResource($model))->resolve($request));
    }

    /**
     * DELETE /api/waiters/{id}/force
     */
    public function forceDelete(int $id, WaiterService $waiters): JsonResponse
    {
        if (! $waiters->forceDelete($id)) {
            return $this->errorResponse('Waiter not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse(["message" => "Waiter deleted successfully."]);
    }

    /**
     * PATCH /api/waiters/{waiter}/status
     */
    public function toggleStatus(Request $request, string $waiter, WaiterService $waiters): JsonResponse
    {
        $model = $waiters->toggleStatus($waiter);

        if (! $model) {
            return $this->errorResponse('Waiter not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new WaiterResource($model))->resolve($request));
    }

    /**
     * PATCH /api/waiters/bulk-status
     * Body: { "ids": [1,2,3], "status": "active" }
     */
    public function bulkStatus(Request $request, WaiterService $waiters): JsonResponse
    {
        $data = $request->validate([
            'ids'    => ['required', 'array', 'min:1'],
            'ids.*'  => ['integer', 'exists:waiters,id'],
            'status' => ['required', 'in:' . implode(',', Waiter::statuses())],
        ]);

        $updated = $waiters->bulkStatus($data['ids'], $data['status']);

        $payload = WaiterResource::collection($updated)->resolve($request);

        return $this->successResponse($payload);
    }
}
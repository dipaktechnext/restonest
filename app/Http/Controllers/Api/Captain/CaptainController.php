<?php

namespace App\Http\Controllers\Api\Captain;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Captain\StoreCaptainRequest;
use App\Http\Requests\Api\Captain\UpdateCaptainRequest;
use App\Http\Resources\Api\Captain\CaptainResource;
use App\Services\Api\Captain\CaptainService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use LogicException;

class CaptainController extends Controller
{
    use ApiResponse;

    public function index(Request $request, CaptainService $captains): JsonResponse
    {
        return CaptainResource::collection($captains->list($this->tenantId($request)))->response();
    }

    public function store(StoreCaptainRequest $request, CaptainService $captains): JsonResponse
    {
        $captain = $captains->create($this->tenantId($request), $request->validated());

        return $this->successResponse(
            (new CaptainResource($captain))->resolve($request),
            Response::HTTP_CREATED,
        );
    }

    public function show(Request $request, string $captain, CaptainService $captains): JsonResponse
    {
        $model = $captains->find($this->tenantId($request), $captain);

        if (! $model) {
            return $this->errorResponse('Captain not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new CaptainResource($model))->resolve($request));
    }

    public function update(
        UpdateCaptainRequest $request,
        string $captain,
        CaptainService $captains,
    ): JsonResponse {
        $model = $captains->update($this->tenantId($request), $captain, $request->validated());

        if (! $model) {
            return $this->errorResponse('Captain not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new CaptainResource($model))->resolve($request));
    }

    public function destroy(Request $request, string $captain, CaptainService $captains): JsonResponse
    {
        if (! $captains->delete($this->tenantId($request), $captain)) {
            return $this->errorResponse('Captain not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse(null, Response::HTTP_OK, 'Captain deleted successfully.');
    }

    private function tenantId(Request $request): string
    {
        $tenantId = $request->attributes->get('tenant_id');

        if (! is_string($tenantId) || $tenantId === '') {
            throw new LogicException('A restaurant-scoped request is required.');
        }

        return $tenantId;
    }
}

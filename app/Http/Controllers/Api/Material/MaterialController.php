<?php

namespace App\Http\Controllers\Api\Material;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Material\IndexMaterialRequest;
use App\Http\Requests\Api\Material\StoreMaterialRequest;
use App\Http\Requests\Api\Material\UpdateMaterialRequest;
use App\Http\Resources\Api\Material\MaterialResource;
use App\Jobs\ImportKitchenMaterials;
use App\Services\Api\Material\MaterialService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;

class MaterialController extends Controller
{
    use ApiResponse;

    public function masterList(MaterialService $materials): JsonResponse
    {
        return JsonResource::collection($materials->paginatedMasterList())->response();
    }

    public function importMasterList(Request $request): JsonResponse
    {
        $tenantId = $request->attributes->get('tenant_id');

        if (! is_string($tenantId) || $tenantId === '') {
            return $this->errorResponse('A restaurant-scoped request is required.', Response::HTTP_FORBIDDEN);
        }

        ImportKitchenMaterials::dispatch($tenantId);

        return $this->successResponse(
            ['status' => 'queued'],
            Response::HTTP_ACCEPTED,
            'Kitchen materials import queued.',
        );
    }

    public function index(IndexMaterialRequest $request, MaterialService $materials): JsonResponse
    {
        return MaterialResource::collection($materials->list($request->validated('search')))->response();
    }

    public function store(StoreMaterialRequest $request, MaterialService $materials): JsonResponse
    {
        $material = $materials->create($request->validated());

        return $this->successResponse(
            (new MaterialResource($material))->resolve($request),
            Response::HTTP_CREATED,
        );
    }

    public function show(Request $request, string $material, MaterialService $materials): JsonResponse
    {
        $model = $materials->find($material);

        if (! $model) {
            return $this->errorResponse('Material not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new MaterialResource($model))->resolve($request));
    }

    public function update(
        UpdateMaterialRequest $request,
        string $material,
        MaterialService $materials,
    ): JsonResponse {
        $model = $materials->update($material, $request->validated());

        if (! $model) {
            return $this->errorResponse('Material not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new MaterialResource($model))->resolve($request));
    }

    public function destroy(string $material, MaterialService $materials): JsonResponse
    {
        if (! $materials->delete($material)) {
            return $this->errorResponse('Material not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse(null, Response::HTTP_OK, 'Material deleted successfully.');
    }
}

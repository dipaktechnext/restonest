<?php
namespace App\Http\Controllers\Api\Settings;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Settings\StoreSettingsRequest;
use App\Http\Requests\Api\Settings\UpdateSettingsRequest;
use App\Http\Resources\Api\Settings\SettingsResource;
use App\Services\Api\Settings\SettingsService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SettingsController extends Controller
{
    use ApiResponse;

    public function index(Request $request, SettingsService $settings): JsonResponse
    {
        $data = SettingsResource::collection($settings->list())->resolve($request);

        return $this->successResponse($data);
    }

    public function store(StoreSettingsRequest $request, SettingsService $settings): JsonResponse
    {
        $setting = $settings->create($request->validated());
        $data = (new SettingsResource($setting))->resolve($request);

        return $this->successResponse($data, Response::HTTP_CREATED);
    }

    public function show(Request $request, string $setting, SettingsService $settings): JsonResponse
    {
        $model = $settings->find($setting);

        if (! $model) {
            return $this->errorResponse('Setting not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new SettingsResource($model))->resolve($request));
    }

    public function update(
        UpdateSettingsRequest $request,
        string $setting,
        SettingsService $settings,
    ): JsonResponse {
        $model = $settings->update($setting, $request->validated());

        if (! $model) {
            return $this->errorResponse('Setting not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new SettingsResource($model))->resolve($request));
    }

    public function destroy(string $setting, SettingsService $settings): JsonResponse
    {
        if (! $settings->delete($setting)) {
            return $this->errorResponse('Setting not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse(null, Response::HTTP_OK, 'Setting deleted successfully.');
    }
}

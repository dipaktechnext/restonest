<?php
namespace App\Http\Controllers\Api\Category;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Category\StoreCategoryRequest;
use App\Http\Requests\Api\Category\UpdateCategoryRequest;
use App\Http\Resources\Api\Category\CategoryResource;
use App\Services\Api\Category\CategoryService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CategoryController extends Controller
{
    use ApiResponse;

    public function index(Request $request, CategoryService $categories): JsonResponse
    {
        $data = CategoryResource::collection($categories->list())->resolve($request);

        return $this->successResponse($data);
    }

    public function store(StoreCategoryRequest $request, CategoryService $categories): JsonResponse
    {
        $category = $categories->create($request->validated());
        $data = (new CategoryResource($category))->resolve($request);

        return $this->successResponse($data, Response::HTTP_CREATED);
    }

    public function show(Request $request, string $category, CategoryService $categories): JsonResponse
    {
        $model = $categories->find($category);

        if (! $model) {
            return $this->errorResponse('Category not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new CategoryResource($model))->resolve($request));
    }

    public function update(
        UpdateCategoryRequest $request,
        string $category,
        CategoryService $categories,
    ): JsonResponse {
        $model = $categories->update($category, $request->validated());

        if (! $model) {
            return $this->errorResponse('Category not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new CategoryResource($model))->resolve($request));
    }

    public function destroy(string $category, CategoryService $categories): JsonResponse
    {
        if (! $categories->delete($category)) {
            return $this->errorResponse('Category not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse(null, Response::HTTP_OK, 'Category deleted successfully.');
    }
}

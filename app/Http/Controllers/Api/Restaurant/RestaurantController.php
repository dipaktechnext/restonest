<?php

namespace App\Http\Controllers\Api\Restaurant;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\Restaurant\RestaurantResource;
use App\Models\User;
use App\Services\Restaurant\RestaurantService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class RestaurantController extends Controller
{
    use ApiResponse;

    public function index(Request $request, RestaurantService $restaurants): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $this->errorResponse('Unauthenticated.', Response::HTTP_UNAUTHORIZED);
        }

        $data = RestaurantResource::collection($restaurants->forUser($user))->resolve($request);

        return $this->successResponse($data);
    }

    public function show(Request $request): JsonResponse
    {
        $data = (new RestaurantResource(tenant()))->resolve($request);

        return $this->successResponse($data);
    }
}

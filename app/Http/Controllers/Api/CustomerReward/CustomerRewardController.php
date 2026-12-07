<?php

namespace App\Http\Controllers\Api\CustomerReward;

use App\Exceptions\CustomerRewardRedemptionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CustomerReward\CalculateCustomerRewardRequest;
use App\Http\Requests\Api\CustomerReward\CustomerRewardBalanceRequest;
use App\Http\Requests\Api\CustomerReward\PreviewCustomerRewardRequest;
use App\Http\Requests\Api\CustomerReward\RedeemCustomerRewardRequest;
use App\Http\Resources\Api\CustomerReward\CustomerRewardBalanceResource;
use App\Http\Resources\Api\CustomerReward\CustomerRewardRedemptionResource;
use App\Http\Resources\Api\CustomerReward\CustomerRewardResource;
use App\Services\Api\CustomerReward\CustomerRewardCalculationException;
use App\Services\Api\CustomerReward\CustomerRewardService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class CustomerRewardController extends Controller
{
    use ApiResponse;

    public function balance(
        CustomerRewardBalanceRequest $request,
        CustomerRewardService $customerRewards,
    ): JsonResponse {
        try {
            $result = $customerRewards->balanceByPhone($request->validated('phone'));
        } catch (CustomerRewardCalculationException|CustomerRewardRedemptionException $exception) {
            return $this->errorResponse($exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (! $result) {
            return $this->errorResponse('Customer not found.', Response::HTTP_NOT_FOUND);
        }

        $data = (new CustomerRewardBalanceResource($result))->resolve($request);

        return $this->successResponse($data);
    }

    public function calculate(
        CalculateCustomerRewardRequest $request,
        CustomerRewardService $customerRewards,
    ): JsonResponse {
        try {
            $result = $customerRewards->calculate($request->validated());
        } catch (CustomerRewardCalculationException $exception) {
            return $this->errorResponse($exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $data = (new CustomerRewardResource($result))->resolve($request);
        $statusCode = $result['replayed'] || ($result['noop'] ?? false)
            ? Response::HTTP_OK
            : Response::HTTP_CREATED;

        return $this->successResponse($data, $statusCode);
    }

    public function preview(
        PreviewCustomerRewardRequest $request,
        CustomerRewardService $customerRewards,
    ): JsonResponse {
        try {
            $result = $customerRewards->preview($request->validated());
        } catch (CustomerRewardCalculationException $exception) {
            return $this->errorResponse($exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->successResponse($result);
    }

    public function redeem(
        RedeemCustomerRewardRequest $request,
        CustomerRewardService $customerRewards,
    ): JsonResponse {
        try {
            $result = $customerRewards->redeem($request->validated());
        } catch (CustomerRewardRedemptionException $exception) {
            return $this->errorResponse($exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $data = (new CustomerRewardRedemptionResource($result))->resolve($request);
        $statusCode = $result['replayed'] || ($result['noop'] ?? false)
            ? Response::HTTP_OK
            : Response::HTTP_CREATED;

        return $this->successResponse($data, $statusCode);
    }
}

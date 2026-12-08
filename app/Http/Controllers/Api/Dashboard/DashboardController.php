<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\Api\Dashboard\DashboardService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    use ApiResponse;

    protected $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    public function statistics(): JsonResponse
    {
        $data = $this->dashboardService->list();

        return $this->successResponse($data);
    }

    public function mostSellingOrderItems(): JsonResponse
    {
        return $this->successResponse($this->dashboardService->mostSellingOrderItems());
    }

    public function salesOverview(): JsonResponse
    {
        return $this->successResponse($this->dashboardService->salesOverview());
    }
}

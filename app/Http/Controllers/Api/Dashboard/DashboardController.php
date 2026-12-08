<?php
namespace App\Http\Controllers\Api\Dashboard;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use App\Services\Api\Dashboard\DashboardService;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\Log;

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
}

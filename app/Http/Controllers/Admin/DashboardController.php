<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminDashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(AdminDashboardService $dashboard): View
    {
        return view('admin.dashboard', $dashboard->dashboard());
    }

    public function plans(AdminDashboardService $dashboard): View
    {
        return view('admin.plans.index', $dashboard->plans());
    }

    public function subscriptions(AdminDashboardService $dashboard): View
    {
        return view('admin.subscriptions.index', $dashboard->subscriptions());
    }
}

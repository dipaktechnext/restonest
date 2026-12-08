<?php
namespace App\Services\Api\Dashboard;
use App\Models\Order;
use App\Models\Payments;
use App\Models\Menu;
use App\Models\Category;

class DashboardService
{
    public function list(): array
    {
        return [
            'total_sales' => Payments::sum('amount'),
            'total_orders' => Order::count(),
            'total_menu_items' => Menu::count(),
            'total_categories' => Category::count(),
        ];
    }
}

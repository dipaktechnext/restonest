<?php

namespace App\Services\Api\Dashboard;

use App\Models\Category;
use App\Models\MaterialTransaction;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Payments;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function list(): array
    {
        return [
            'total_sales' => Payments::sum('amount'),
            'total_orders' => Order::count(),
            'total_menu_items' => Menu::count(),
            'total_categories' => Category::count(),
            'most_selling_items' => $this->mostSellingOrderItems(),
            'sales_overview' => $this->salesOverview(),
        ];
    }

    /**
     * @return array<int, array{menu_id: int, menu_name: string, quantity_sold: int}>
     */
    public function mostSellingOrderItems(): array
    {
        $database = DB::connection('tenant');

        return $database->table('cart_items')
            ->join('menus', 'menus.id', '=', 'cart_items.menu_id')
            ->whereIn('cart_items.cart_id', $database->table('orders')->select('cart_id'))
            ->select('cart_items.menu_id as menu_id', 'menus.name as menu_name')
            ->selectRaw('SUM(cart_items.quantity) as quantity_sold')
            ->groupBy('cart_items.menu_id', 'menus.name')
            ->orderByDesc('quantity_sold')
            ->orderBy('cart_items.menu_id')
            ->limit(10)
            ->get()
            ->map(static fn (object $item): array => [
                'menu_id' => (int) $item->menu_id,
                'menu_name' => (string) $item->menu_name,
                'quantity_sold' => (int) $item->quantity_sold,
            ])
            ->all();
    }

    /**
     * @return array{period: string, year: int, days: array<int, array{date: string, revenue: float, total_cost: float, profit: float}>}
     */
    public function salesOverview(): array
    {
        $database = DB::connection('tenant');
        $now = now();
        $year = $now->year;
        $startOfMonth = $now->copy()->startOfMonth();
        $startOfNextMonth = $startOfMonth->copy()->addMonth();
        $dateExpression = 'SUBSTR(orders.created_at, 1, 10)';

        $revenueByDate = $database->table('payments')
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->join('carts', 'carts.id', '=', 'orders.cart_id')
            ->where('payments.status', 'completed')
            ->where('carts.status', 'ordered')
            ->where('orders.created_at', '>=', $startOfMonth)
            ->where('orders.created_at', '<', $startOfNextMonth)
            ->selectRaw($dateExpression.' as date_key, SUM(payments.amount) as revenue')
            ->groupByRaw($dateExpression)
            ->pluck('revenue', 'date_key');

        $totalCostByDate = $database->table('material_transactions')
            ->where('transaction_date', '>=', $startOfMonth->toDateString())
            ->where('transaction_date', '<', $startOfNextMonth->toDateString())
            ->whereIn('transaction_type', [
                MaterialTransaction::TYPE_STOCK_OUT,
                MaterialTransaction::TYPE_RETURN,
            ])
            ->select('transaction_date as date_key')
            ->selectRaw(
                'SUM(CASE WHEN transaction_type = ? THEN amount ELSE -amount END) as total_cost',
                [MaterialTransaction::TYPE_STOCK_OUT],
            )
            ->groupBy('transaction_date')
            ->pluck('total_cost', 'date_key');

        $days = [];
        for ($date = $startOfMonth->copy(); $date->lt($startOfNextMonth); $date->addDay()) {
            $dateKey = $date->toDateString();
            $revenue = (float) $revenueByDate->get($dateKey, 0);
            $totalCost = (float) $totalCostByDate->get($dateKey, 0);
            $days[] = [
                'date' => $dateKey,
                'revenue' => round($revenue, 2),
                'total_cost' => round($totalCost, 2),
                'profit' => round($revenue - $totalCost, 2),
            ];
        }

        return [
            'period' => 'this_month',
            'year' => $year,
            'days' => $days,
        ];
    }
}

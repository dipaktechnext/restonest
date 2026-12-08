<?php

namespace App\Services\Api\Dashboard;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Payments;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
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
     * @return array{period: string, year: int, months: array<int, array{month_number: int, month: string, revenue: float, net_sales: float, profit: float}>}
     */
    public function salesOverview(): array
    {
        $database = DB::connection('tenant');
        $now = now();
        $year = $now->year;
        $startOfYear = $now->copy()->startOfYear();
        $startOfNextYear = $startOfYear->copy()->addYear();
        $monthExpression = 'SUBSTR(orders.created_at, 1, 7)';

        $revenueByMonth = $database->table('payments')
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->join('carts', 'carts.id', '=', 'orders.cart_id')
            ->where('payments.status', 'completed')
            ->where('carts.status', 'ordered')
            ->where('orders.created_at', '>=', $startOfYear)
            ->where('orders.created_at', '<', $startOfNextYear)
            ->selectRaw($monthExpression.' as month_key, SUM(payments.amount) as revenue')
            ->groupByRaw($monthExpression)
            ->pluck('revenue', 'month_key');

        $netSalesByMonth = $database->table('orders')
            ->join('carts', 'carts.id', '=', 'orders.cart_id')
            ->where('orders.created_at', '>=', $startOfYear)
            ->where('orders.created_at', '<', $startOfNextYear)
            ->where('carts.status', 'ordered')
            ->whereExists(static function (Builder $query): void {
                $query->selectRaw('1')
                    ->from('payments')
                    ->whereColumn('payments.order_id', 'orders.id')
                    ->where('payments.status', 'completed');
            })
            ->selectRaw($monthExpression.' as month_key, SUM(carts.subtotal - carts.discount_amount) as net_sales')
            ->groupByRaw($monthExpression)
            ->pluck('net_sales', 'month_key');

        $months = [];
        for ($monthNumber = 1; $monthNumber <= 12; $monthNumber++) {
            $yearMonth = sprintf('%04d-%02d', $year, $monthNumber);
            $revenue = (float) $revenueByMonth->get($yearMonth, 0);
            $netSales = (float) $netSalesByMonth->get($yearMonth, 0);
            $months[] = [
                'month_number' => $monthNumber,
                'month' => Carbon::create($year, $monthNumber, 1)->format('M'),
                'revenue' => round($revenue, 2),
                'net_sales' => round($netSales, 2),
                'profit' => round($revenue - $netSales, 2),
            ];
        }

        return [
            'period' => 'this_year',
            'year' => $year,
            'months' => $months,
        ];
    }
}

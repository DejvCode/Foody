<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StatsController extends Controller
{
    public function index(Request $request)
    {
        $period = $request->query('period', 'month');
        $from = $this->getFromDate($period);

        // Celkové tržby
        $totalRevenue = Order::where('created_at', '>=', $from)
            ->where('status', '!=', 'pending')
            ->sum('total');

        // Počet objednávok
        $totalOrders = Order::where('created_at', '>=', $from)
            ->where('status', '!=', 'pending')
            ->count();

        // Priemerná hodnota objednávky
        $avgOrder = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        // Najpredávanejšie jedlá
        $topItems = OrderItem::select('menu_item_id', 
                DB::raw('SUM(order_items.quantity) as total_sold'), 
                DB::raw('SUM(order_items.quantity * order_items.price) as total_revenue')
            )
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.created_at', '>=', $from)
            ->where('orders.status', '!=', 'pending')
            ->with('menuItem:id,name,category')
            ->groupBy('menu_item_id')
            ->orderByDesc('total_sold')
            ->limit(10)
            ->get();

        // Štatistiky stolov
        $tableStats = Order::select('table_id', 
                DB::raw('COUNT(*) as total_orders'), 
                DB::raw('SUM(total) as total_revenue')
            )
            ->where('created_at', '>=', $from)
            ->where('status', '!=', 'pending')
            ->groupBy('table_id')
            ->orderByDesc('total_orders')
            ->get();

        // Tržby podľa dňa
        $revenueByDay = Order::select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(total) as revenue'),
                DB::raw('COUNT(*) as orders')
            )
            ->where('created_at', '>=', $from)
            ->where('status', '!=', 'pending')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Tržby podľa kategórie
        $revenueByCategory = OrderItem::select(
                'menu_items.category', 
                DB::raw('SUM(order_items.quantity * order_items.price) as revenue')
            )
            ->join('menu_items', 'menu_items.id', '=', 'order_items.menu_item_id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.created_at', '>=', $from)
            ->where('orders.status', '!=', 'pending')
            ->groupBy('menu_items.category')
            ->orderByDesc('revenue')
            ->get();

        return response()->json([
            'period' => $period,
            'from' => $from,
            'summary' => [
                'total_revenue' => round($totalRevenue, 2),
                'total_orders' => $totalOrders,
                'avg_order' => round($avgOrder, 2),
            ],
            'top_items' => $topItems,
            'table_stats' => $tableStats,
            'revenue_by_day' => $revenueByDay,
            'revenue_by_category' => $revenueByCategory,
        ]);
    }

    private function getFromDate($period)
    {
        return match($period) {
            'hour'    => now()->subHour(),
            'day'     => now()->startOfDay(),
            'week'    => now()->subWeek(),
            'month'   => now()->subMonth(),
            '3months' => now()->subMonths(3),
            'year'    => now()->subYear(),
            'all'     => now()->subYears(100),
            default   => now()->subMonth(),
        };
    }
}
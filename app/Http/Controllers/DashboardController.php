<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        $todayOrdersQuery = Order::query()
            ->completed()
            ->whereBetween('created_at', [$todayStart, $todayEnd]);

        $todayRevenue = (int) (clone $todayOrdersQuery)->sum('total_amount');
        $todayOrderCount = (int) (clone $todayOrdersQuery)->count();
        $todayAvgOrder = $todayOrderCount > 0 ? (int) round($todayRevenue / $todayOrderCount) : 0;

        $todayItemsSold = (int) OrderItem::query()
            ->whereHas('order', fn ($q) => $q->completed()->whereBetween('created_at', [$todayStart, $todayEnd]))
            ->sum('quantity');

        // Tren penjualan 7 hari terakhir
        $sevenDaysStart = now()->subDays(6)->startOfDay();
        $dailyRaw = Order::query()
            ->completed()
            ->where('created_at', '>=', $sevenDaysStart)
            ->selectRaw('DATE(created_at) as order_date, SUM(total_amount) as revenue, COUNT(*) as orders_count')
            ->groupBy('order_date')
            ->get()
            ->keyBy('order_date');

        $dailySales = collect();
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $dateKey = $day->toDateString();
            $row = $dailyRaw->get($dateKey);
            $dailySales->push([
                'date' => $dateKey,
                'label' => $day->translatedFormat('D, d M'),
                'revenue' => (int) ($row->revenue ?? 0),
                'orders_count' => (int) ($row->orders_count ?? 0),
            ]);
        }

        $maxDailyRevenue = max($dailySales->max('revenue'), 1);
        $dailySales = $dailySales->map(function (array $item) use ($maxDailyRevenue) {
            $item['height_pct'] = $item['revenue'] > 0
                ? max(10, (int) round(($item['revenue'] / $maxDailyRevenue) * 100))
                : 4;

            return $item;
        });

        // 5 Menu Terlaris (30 hari terakhir)
        $topProducts = OrderItem::query()
            ->select('product_name', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(subtotal) as total_revenue'))
            ->whereHas('order', fn ($q) => $q->where('status', OrderStatus::Completed)->where('created_at', '>=', now()->subDays(30)))
            ->groupBy('product_name')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        // Menu Nonaktif / Tidak Tersedia
        $unavailableProducts = Product::query()
            ->with('category')
            ->where('is_available', false)
            ->orderBy('name')
            ->limit(6)
            ->get();

        // Transaksi Terbaru
        $recentOrders = Order::query()
            ->with('cashier')
            ->withCount('items')
            ->latest()
            ->limit(7)
            ->get();

        return view('dashboard.index', compact(
            'todayRevenue',
            'todayOrderCount',
            'todayAvgOrder',
            'todayItemsSold',
            'dailySales',
            'topProducts',
            'unavailableProducts',
            'recentOrders',
        ));
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesReportController extends Controller
{
    public function index(Request $request): View
    {
        $startDate = $request->input('start_date', now()->subDays(6)->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());

        $baseQuery = $this->buildFilteredQuery($request, $startDate, $endDate);

        // Ringkasan dihitung dari transaksi selesai (completed) sesuai filter
        $completedSummaryQuery = (clone $baseQuery)->where('status', OrderStatus::Completed);

        $summary = [
            'gross_revenue' => (int) (clone $completedSummaryQuery)->sum('total_amount'),
            'net_sales' => (int) (clone $completedSummaryQuery)->sum('subtotal'),
            'total_tax' => (int) (clone $completedSummaryQuery)->sum('tax_amount'),
            'total_discount' => (int) (clone $completedSummaryQuery)->sum('discount_amount'),
            'completed_count' => (int) (clone $completedSummaryQuery)->count(),
        ];
        $summary['average_order'] = $summary['completed_count'] > 0
            ? (int) round($summary['gross_revenue'] / $summary['completed_count'])
            : 0;

        $paymentBreakdown = (clone $completedSummaryQuery)
            ->selectRaw('payment_method, COUNT(*) as total_orders, SUM(total_amount) as total_revenue')
            ->groupBy('payment_method')
            ->get()
            ->keyBy(fn ($row) => $row->payment_method instanceof PaymentMethod ? $row->payment_method->value : (string) $row->payment_method);

        $orders = (clone $baseQuery)
            ->with(['cashier', 'items'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $cashiers = User::query()->orderBy('name')->get();

        return view('reports.index', [
            'orders' => $orders,
            'summary' => $summary,
            'paymentBreakdown' => $paymentBreakdown,
            'cashiers' => $cashiers,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'paymentMethods' => PaymentMethod::cases(),
            'orderTypes' => OrderType::cases(),
            'statuses' => OrderStatus::cases(),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $startDate = $request->input('start_date', now()->subDays(6)->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());

        $orders = $this->buildFilteredQuery($request, $startDate, $endDate)
            ->with(['cashier', 'items'])
            ->latest()
            ->get();

        $filename = "rekap-penjualan-{$startDate}-sd-{$endDate}.csv";

        return response()->streamDownload(function () use ($orders) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM untuk kompatibilitas Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No Invoice',
                'Tanggal & Waktu',
                'Kasir',
                'Pelanggan',
                'Meja',
                'Tipe Pesanan',
                'Metode Pembayaran',
                'Subtotal (Rp)',
                'Diskon (Rp)',
                'Pajak PB1 (Rp)',
                'Total Tagihan (Rp)',
                'Status',
                'Rincian Menu',
            ]);

            foreach ($orders as $order) {
                $itemsText = $order->items
                    ->map(fn ($i) => "{$i->product_name} x{$i->quantity}")
                    ->implode('; ');

                fputcsv($handle, [
                    $order->invoice_number,
                    $order->created_at->format('Y-m-d H:i:s'),
                    $order->cashier?->name ?? '-',
                    $order->customer_name ?? '-',
                    $order->table_number ?? '-',
                    $order->order_type->label(),
                    $order->payment_method->label(),
                    $order->subtotal,
                    $order->discount_amount,
                    $order->tax_amount,
                    $order->total_amount,
                    $order->status->label(),
                    $itemsText,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function cancel(Order $order, OrderService $orderService): RedirectResponse
    {
        $orderService->cancelOrder($order);

        return back()->with('success', "Transaksi {$order->invoice_number} berhasil dibatalkan.");
    }

    private function buildFilteredQuery(Request $request, string $startDate, string $endDate): Builder
    {
        $query = Order::query()
            ->whereBetween('created_at', [
                "{$startDate} 00:00:00",
                "{$endDate} 23:59:59",
            ]);

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->input('payment_method'));
        }

        if ($request->filled('order_type')) {
            $query->where('order_type', $request->input('order_type'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->input('user_id'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%");
            });
        }

        return $query;
    }
}

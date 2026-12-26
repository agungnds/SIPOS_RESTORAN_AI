<?php

namespace App\Http\Controllers;

use App\Enums\KitchenStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KitchenController extends Controller
{
    public function index(): View
    {
        $activeOrders = Order::query()
            ->with(['items', 'cashier'])
            ->where('status', OrderStatus::Completed)
            ->whereIn('kitchen_status', [KitchenStatus::Pending, KitchenStatus::Preparing])
            ->orderBy('created_at')
            ->get();

        $readyOrders = Order::query()
            ->with(['items', 'cashier'])
            ->where('status', OrderStatus::Completed)
            ->where('kitchen_status', KitchenStatus::Ready)
            ->where('created_at', '>=', now()->startOfDay())
            ->orderByDesc('kitchen_completed_at')
            ->orderByDesc('created_at')
            ->limit(15)
            ->get();

        $counts = [
            'pending' => $activeOrders->where('kitchen_status', KitchenStatus::Pending)->count(),
            'preparing' => $activeOrders->where('kitchen_status', KitchenStatus::Preparing)->count(),
            'ready_today' => Order::query()
                ->where('status', OrderStatus::Completed)
                ->where('kitchen_status', KitchenStatus::Ready)
                ->where('created_at', '>=', now()->startOfDay())
                ->count(),
        ];

        $kitchenSignature = $this->computeSignature();

        return view('kitchen.index', compact('activeOrders', 'readyOrders', 'counts', 'kitchenSignature'));
    }

    public function poll(): JsonResponse
    {
        return response()->json([
            'signature' => $this->computeSignature(),
        ]);
    }

    private function computeSignature(): string
    {
        $summary = Order::query()
            ->where('status', OrderStatus::Completed)
            ->selectRaw('COUNT(*) as total_orders, COALESCE(MAX(id), 0) as max_id, SUM(CASE WHEN kitchen_status = ? THEN 1 ELSE 0 END) as pending_count, SUM(CASE WHEN kitchen_status = ? THEN 1 ELSE 0 END) as preparing_count', [
                KitchenStatus::Pending->value,
                KitchenStatus::Preparing->value,
            ])
            ->first();

        return sprintf(
            '%d:%d:%d:%d',
            (int) ($summary->max_id ?? 0),
            (int) ($summary->total_orders ?? 0),
            (int) ($summary->pending_count ?? 0),
            (int) ($summary->preparing_count ?? 0),
        );
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'kitchen_status' => ['required', Rule::enum(KitchenStatus::class)],
        ]);

        if ($order->status !== OrderStatus::Completed) {
            return back()->withErrors([
                'kitchen' => "Pesanan {$order->invoice_number} sudah dibatalkan dan tidak dapat diproses dapur.",
            ]);
        }

        $nextStatus = KitchenStatus::from($validated['kitchen_status']);

        $order->update([
            'kitchen_status' => $nextStatus,
            'kitchen_completed_at' => $nextStatus === KitchenStatus::Ready ? now() : null,
        ]);

        $message = match ($nextStatus) {
            KitchenStatus::Preparing => "Pesanan {$order->invoice_number} sedang dimasak.",
            KitchenStatus::Ready => "Pesanan {$order->invoice_number} ditandai selesai dibuat!",
            KitchenStatus::Pending => "Pesanan {$order->invoice_number} dikembalikan ke antrian menunggu.",
        };

        return redirect()->route('kitchen.index')->with('success', $message);
    }
}

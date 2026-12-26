<?php

namespace App\Http\Controllers;

use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $products = Product::query()
            ->with('category')
            ->where('is_available', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        $productsPayload = $products->map(fn (Product $p) => [
            'id' => $p->id,
            'category_id' => $p->category_id,
            'category_name' => $p->category->name,
            'category_icon' => $p->category->icon ?? '🍽️',
            'sku' => $p->sku,
            'name' => $p->name,
            'description' => $p->description,
            'price' => $p->price,
            'image_url' => $p->image_url,
        ])->values();

        return view('pos.index', [
            'categories' => $categories,
            'productsPayload' => $productsPayload,
            'orderTypes' => OrderType::cases(),
            'paymentMethods' => PaymentMethod::cases(),
        ]);
    }

    public function store(StoreOrderRequest $request, OrderService $orderService): JsonResponse|RedirectResponse
    {
        $order = $orderService->createOrder($request->user(), $request->validated());

        $setting = Setting::current();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Transaksi berhasil disimpan!',
                'order' => $order,
                'receipt_url' => route('pos.receipt', $order),
                'auto_print' => $setting->auto_print,
            ], 201);
        }

        if ($setting->auto_print) {
            return redirect()
                ->route('pos.index')
                ->with('print_receipt_url', route('pos.receipt', ['order' => $order, 'embed' => 1]))
                ->with('success', "Transaksi {$order->invoice_number} berhasil diproses & dicetak!");
        }

        return redirect()
            ->route('pos.receipt', $order)
            ->with('success', "Transaksi {$order->invoice_number} berhasil diproses!");
    }

    public function receipt(Order $order): View
    {
        $order->load(['items', 'cashier']);
        $setting = Setting::current();

        return view('pos.receipt', compact('order', 'setting'));
    }
}

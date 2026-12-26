<?php

namespace App\Services;

use App\Enums\KitchenStatus;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public const TAX_RATE = 0.10; // PB1 Pajak Restoran 10%

    /**
     * Proses transaksi pembelian baru secara atomik dengan penguncian stok.
     *
     * @param  array<string, mixed>  $data
     */
    public function createOrder(User $cashier, array $data): Order
    {
        return DB::transaction(function () use ($cashier, $data) {
            $rawItems = collect($data['items']);
            $productIds = $rawItems->pluck('product_id')->unique()->values();

            $products = Product::query()
                ->whereIn('id', $productIds)
                ->get()
                ->keyBy('id');

            foreach ($rawItems as $item) {
                /** @var Product|null $product */
                $product = $products->get((int) $item['product_id']);

                if (! $product || ! $product->is_available) {
                    throw ValidationException::withMessages([
                        'items' => 'Salah satu produk tidak tersedia atau sudah dinonaktifkan.',
                    ]);
                }
            }

            $subtotal = 0;
            $preparedItems = [];

            foreach ($rawItems as $item) {
                /** @var Product $product */
                $product = $products->get((int) $item['product_id']);
                $qty = (int) $item['quantity'];
                $lineSubtotal = $product->price * $qty;
                $subtotal += $lineSubtotal;

                $preparedItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $qty,
                    'subtotal' => $lineSubtotal,
                    'notes' => isset($item['notes']) && trim((string) $item['notes']) !== ''
                        ? trim((string) $item['notes'])
                        : null,
                ];
            }

            $discountAmount = max(0, min((int) ($data['discount_amount'] ?? 0), $subtotal));
            $taxableBase = $subtotal - $discountAmount;
            $applyTax = filter_var($data['apply_tax'] ?? true, FILTER_VALIDATE_BOOLEAN);
            $taxAmount = $applyTax ? (int) round($taxableBase * self::TAX_RATE) : 0;
            $totalAmount = $taxableBase + $taxAmount;

            $paymentMethod = PaymentMethod::from($data['payment_method']);
            $paidAmount = $paymentMethod === PaymentMethod::Cash
                ? (int) ($data['paid_amount'] ?? 0)
                : max((int) ($data['paid_amount'] ?? $totalAmount), $totalAmount);

            if ($paidAmount < $totalAmount) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Nominal pembayaran kurang dari total tagihan (Rp '.number_format($totalAmount, 0, ',', '.').').',
                ]);
            }

            $orderType = OrderType::from($data['order_type']);

            $order = Order::create([
                'invoice_number' => $this->generateInvoiceNumber(),
                'user_id' => $cashier->id,
                'customer_name' => filled($data['customer_name'] ?? null) ? trim((string) $data['customer_name']) : 'Pelanggan Umum',
                'table_number' => $orderType === OrderType::DineIn && filled($data['table_number'] ?? null)
                    ? trim((string) $data['table_number'])
                    : null,
                'order_type' => $orderType,
                'payment_method' => $paymentMethod,
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'change_amount' => $paidAmount - $totalAmount,
                'status' => OrderStatus::Completed,
                'kitchen_status' => KitchenStatus::Pending,
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
            ]);

            foreach ($preparedItems as $preparedItem) {
                $order->items()->create($preparedItem);
            }

            return $order->load(['items', 'cashier']);
        });
    }

    /**
     * Batalkan transaksi (Void).
     */
    public function cancelOrder(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->status === OrderStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'order' => 'Transaksi ini sudah dibatalkan sebelumnya.',
                ]);
            }

            $lockedOrder->update([
                'status' => OrderStatus::Cancelled,
            ]);

            return $lockedOrder->fresh(['items', 'cashier']);
        });
    }

    private function generateInvoiceNumber(): string
    {
        $datePrefix = now()->format('Ymd');
        $prefix = "INV-{$datePrefix}-";

        $latestInvoice = Order::query()
            ->where('invoice_number', 'like', "{$prefix}%")
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $nextNumber = $latestInvoice
            ? ((int) substr($latestInvoice, -4)) + 1
            : 1;

        return sprintf('%s%04d', $prefix, $nextNumber);
    }
}

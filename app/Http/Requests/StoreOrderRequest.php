<?php

namespace App\Http\Requests;

use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['nullable', 'string', 'max:100'],
            'table_number' => ['nullable', 'string', 'max:20'],
            'order_type' => ['required', Rule::enum(OrderType::class)],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'discount_amount' => ['nullable', 'integer', 'min:0'],
            'apply_tax' => ['nullable', 'boolean'],
            'paid_amount' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:300'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:500'],
            'items.*.notes' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Keranjang pesanan masih kosong.',
            'items.min' => 'Pilih minimal satu menu sebelum memproses pembayaran.',
            'paid_amount.required' => 'Nominal pembayaran wajib diisi.',
        ];
    }
}

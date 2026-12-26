<?php

namespace App\Models;

use App\Enums\KitchenStatus;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'invoice_number',
    'user_id',
    'customer_name',
    'table_number',
    'order_type',
    'payment_method',
    'subtotal',
    'tax_amount',
    'discount_amount',
    'total_amount',
    'paid_amount',
    'change_amount',
    'status',
    'kitchen_status',
    'kitchen_completed_at',
    'notes',
])]
class Order extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'order_type' => OrderType::class,
            'payment_method' => PaymentMethod::class,
            'status' => OrderStatus::class,
            'kitchen_status' => KitchenStatus::class,
            'kitchen_completed_at' => 'datetime',
            'subtotal' => 'integer',
            'tax_amount' => 'integer',
            'discount_amount' => 'integer',
            'total_amount' => 'integer',
            'paid_amount' => 'integer',
            'change_amount' => 'integer',
        ];
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', OrderStatus::Completed);
    }
}

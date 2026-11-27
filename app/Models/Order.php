<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'reference',
    'access_token',
    'idempotency_key',
    'customer_id',
    'status',
    'payment_method',
    'wilaya_id',
    'commune_id',
    'customer_name',
    'customer_phone',
    'wilaya_name',
    'commune_name',
    'delivery_address',
    'customer_note',
    'locale',
    'currency',
    'subtotal',
    'delivery_fee',
    'total',
    'confirmed_at',
    'preparing_at',
    'shipped_at',
    'delivered_at',
    'cancelled_at',
])]
class Order extends Model
{
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function wilaya(): BelongsTo
    {
        return $this->belongsTo(Wilaya::class);
    }

    public function commune(): BelongsTo
    {
        return $this->belongsTo(Commune::class);
    }

    public function item(): HasOne
    {
        return $this->hasOne(OrderItem::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    public function attribution(): HasOne
    {
        return $this->hasOne(MarketingAttribution::class);
    }

    public function marketingEvents(): HasMany
    {
        return $this->hasMany(MarketingEvent::class);
    }

    public function scopeDelivered(Builder $query): Builder
    {
        return $query->where('status', OrderStatus::Delivered->value);
    }

    public static function deliveredRevenue(?\Illuminate\Support\Carbon $from = null, ?\Illuminate\Support\Carbon $to = null): string
    {
        $total = static::query()
            ->delivered()
            ->when($from, fn (Builder $query) => $query->where('delivered_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('delivered_at', '<=', $to))
            ->sum('total');

        return Money::add('0.00', (string) $total);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'confirmed_at' => 'datetime',
            'preparing_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }
}

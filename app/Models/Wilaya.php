<?php

namespace App\Models;

use Database\Factories\WilayaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;
use Spatie\Translatable\HasTranslations;

#[Fillable([
    'code',
    'name',
    'delivery_fee',
    'delivery_note',
    'is_deliverable',
    'sort_order',
])]
class Wilaya extends Model
{
    /** @use HasFactory<WilayaFactory> */
    use HasFactory, HasTranslations;

    /**
     * @var list<string>
     */
    public array $translatable = [
        'name',
        'delivery_note',
    ];

    public function communes(): HasMany
    {
        return $this->hasMany(Commune::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopeDeliverable(Builder $query): Builder
    {
        return $query
            ->where('is_deliverable', true)
            ->whereNotNull('delivery_fee');
    }

    public function canDeliver(): bool
    {
        return $this->is_deliverable && $this->delivery_fee !== null;
    }

    protected static function booted(): void
    {
        static::saving(function (Wilaya $wilaya): void {
            if ($wilaya->delivery_fee === '') {
                $wilaya->delivery_fee = null;
            }

            if ($wilaya->is_deliverable && $wilaya->delivery_fee === null) {
                throw ValidationException::withMessages([
                    'is_deliverable' => __('admin.delivery.fee_required'),
                ]);
            }
        });

        static::deleting(function (Wilaya $wilaya): void {
            if ($wilaya->orders()->exists()) {
                throw ValidationException::withMessages([
                    'wilaya' => __('admin.delivery.wilaya_ordered'),
                ]);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'delivery_fee' => 'decimal:2',
            'is_deliverable' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}

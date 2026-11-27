<?php

namespace App\Models;

use App\Support\Money;
use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Translatable\HasTranslations;

#[Fillable([
    'product_id',
    'size',
    'color_code',
    'color_label',
    'color_hex',
    'sku',
    'price',
    'is_active',
])]
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory, HasTranslations;

    /**
     * @var list<string>
     */
    public array $translatable = [
        'color_label',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function orderItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function label(): string
    {
        $color = $this->getTranslation('color_label', app()->getLocale(), false);

        return trim($this->size.' '.(is_string($color) ? $color : ''));
    }

    protected static function booted(): void
    {
        static::saving(function (ProductVariant $variant): void {
            $variant->size = trim((string) $variant->size);
            $variant->color_code = Str::slug((string) $variant->color_code);
            $variant->sku = filled($variant->sku) ? trim((string) $variant->sku) : null;
            $variant->color_hex = filled($variant->color_hex) ? strtoupper((string) $variant->color_hex) : null;

            if ($variant->size === '' || $variant->color_code === '') {
                throw ValidationException::withMessages([
                    'size' => __('admin.variants.invalid'),
                ]);
            }

            if ($variant->color_hex !== null && preg_match('/^#[0-9A-F]{6}$/', $variant->color_hex) !== 1) {
                throw ValidationException::withMessages([
                    'color_hex' => __('admin.variants.hex'),
                ]);
            }

            if (! Money::isPositive((string) $variant->price)) {
                throw ValidationException::withMessages([
                    'price' => __('admin.variants.price'),
                ]);
            }

            $known = config('catalog.colors.'.$variant->color_code);

            if (is_array($known)) {
                $french = $variant->getTranslation('color_label', 'fr', false);
                $arabic = $variant->getTranslation('color_label', 'ar', false);

                if (! is_string($french) || $french === '' || ! is_string($arabic) || $arabic === '') {
                    $variant->setTranslations('color_label', [
                        'fr' => $known['fr'],
                        'ar' => $known['ar'],
                    ]);
                }

                if ($variant->color_hex === null) {
                    $variant->color_hex = $known['hex'];
                }
            }

            if (! is_string($variant->getTranslation('color_label', 'fr', false)) || $variant->getTranslation('color_label', 'fr', false) === '') {
                throw ValidationException::withMessages([
                    'color_label' => __('admin.variants.invalid'),
                ]);
            }
        });

        static::updating(function (ProductVariant $variant): void {
            $variant->guardLastActiveVariant($variant->is_active);
        });

        static::deleting(function (ProductVariant $variant): void {
            if ($variant->orderItems()->exists()) {
                throw ValidationException::withMessages([
                    'variant' => __('admin.variants.ordered'),
                ]);
            }

            $variant->guardLastActiveVariant(false);
        });
    }

    private function guardLastActiveVariant(bool $willBeActive): void
    {
        if ($willBeActive || ! $this->getOriginal('is_active')) {
            return;
        }

        $product = $this->product;

        if ($product === null || ! $product->is_active) {
            return;
        }

        $another = $product->variants()
            ->where('is_active', true)
            ->whereKeyNot($this->id)
            ->exists();

        if (! $another) {
            throw ValidationException::withMessages([
                'is_active' => __('admin.variants.last_active'),
            ]);
        }
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}

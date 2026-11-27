<?php

namespace App\Models;

use App\Support\Money;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;
use Spatie\Translatable\HasTranslations;

#[Fillable([
    'category_id',
    'slug',
    'name',
    'description',
    'seo_title',
    'seo_description',
    'is_active',
    'is_featured',
    'is_new_arrival',
    'sort_order',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasTranslations, SoftDeletes;

    /**
     * @var list<string>
     */
    public array $translatable = [
        'name',
        'description',
        'seo_title',
        'seo_description',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function activeVariants(): HasMany
    {
        return $this->variants()->where('is_active', true);
    }

    public function scopeListed(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->whereHas('category', fn (Builder $category) => $category->where('is_active', true))
            ->whereHas('variants', fn (Builder $variants) => $variants->where('is_active', true));
    }

    public function scopeWithCardData(Builder $query): Builder
    {
        return $query
            ->with(['primaryImage', 'category'])
            ->withMin('activeVariants as lowest_price', 'price')
            ->withMax('activeVariants as highest_price', 'price');
    }

    public function scopeSearchName(Builder $query, string $term): Builder
    {
        $like = '%'.$term.'%';

        return $query->where(function (Builder $inner) use ($like): void {
            $inner->where('name->fr', 'like', $like)
                ->orWhere('name->ar', 'like', $like);
        });
    }

    public function isPubliclyVisible(): bool
    {
        if (! $this->is_active || $this->trashed()) {
            return false;
        }

        $category = $this->relationLoaded('category') ? $this->category : $this->category()->first();

        if ($category === null || ! $category->is_active) {
            return false;
        }

        if ($this->relationLoaded('activeVariants')) {
            return $this->activeVariants->isNotEmpty();
        }

        return $this->activeVariants()->exists();
    }

    public function hasPriceRange(): bool
    {
        if ($this->lowest_price === null || $this->highest_price === null) {
            return false;
        }

        return ! Money::same((string) $this->lowest_price, (string) $this->highest_price);
    }

    public function translated(string $attribute, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $value = $this->getTranslation($attribute, $locale, false);

        return is_string($value) ? $value : '';
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product): void {
            if (! $product->is_active) {
                return;
            }

            $hasActiveVariant = $product->exists
                && $product->variants()->where('is_active', true)->exists();

            if (! $hasActiveVariant) {
                throw ValidationException::withMessages([
                    'is_active' => __('admin.products.needs_variant'),
                ]);
            }
        });

        static::forceDeleting(function (Product $product): void {
            $product->images()->get()->each->delete();
            $product->forceFill(['is_active' => false])->saveQuietly();
            $product->variants()->get()->each->delete();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'is_new_arrival' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}

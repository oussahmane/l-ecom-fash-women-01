<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Spatie\Translatable\HasTranslations;

#[Fillable([
    'slug',
    'name',
    'description',
    'seo_title',
    'seo_description',
    'image_path',
    'is_active',
    'sort_order',
])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, HasTranslations, SoftDeletes;

    public const CACHE_KEY = 'catalog.active-categories';

    /**
     * @var list<string>
     */
    public array $translatable = [
        'name',
        'description',
        'seo_title',
        'seo_description',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, self>
     */
    public static function cachedActive(): \Illuminate\Database\Eloquent\Collection
    {
        /** @var list<int> $ids */
        $ids = Cache::remember(self::CACHE_KEY, now()->addHour(), function (): array {
            return self::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->pluck('id')
                ->map(fn (mixed $id): int => (int) $id)
                ->all();
        });

        if ($ids === []) {
            return new \Illuminate\Database\Eloquent\Collection;
        }

        $categories = self::query()->whereKey($ids)->get()->keyBy('id');

        return new \Illuminate\Database\Eloquent\Collection(
            collect($ids)
                ->map(fn (int $id): ?self => $categories->get($id))
                ->filter()
                ->values()
                ->all(),
        );
    }

    public static function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public function translated(string $attribute, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $value = $this->getTranslation($attribute, $locale, false);

        return is_string($value) ? $value : '';
    }

    protected static function booted(): void
    {
        $forget = fn () => self::forgetCache();

        static::saved($forget);
        static::deleted($forget);
        static::restored($forget);

        static::deleting(function (Category $category): void {
            if ($category->isForceDeleting()) {
                return;
            }

            if ($category->products()->withTrashed()->exists()) {
                throw ValidationException::withMessages([
                    'reassign_to' => __('admin.categories.reassign_required'),
                ]);
            }
        });

        static::updated(function (Category $category): void {
            if ($category->wasChanged('image_path')) {
                app(\App\Catalog\ImageStorage::class)->delete($category->getOriginal('image_path'));
            }
        });

        static::forceDeleted(function (Category $category): void {
            app(\App\Catalog\ImageStorage::class)->delete($category->image_path);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}

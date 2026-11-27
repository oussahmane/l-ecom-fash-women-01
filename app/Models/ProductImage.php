<?php

namespace App\Models;

use App\Catalog\ImageStorage;
use Database\Factories\ProductImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Spatie\Translatable\HasTranslations;

#[Fillable([
    'product_id',
    'path',
    'alt',
    'width',
    'height',
    'size_bytes',
    'sort_order',
    'is_primary',
])]
class ProductImage extends Model
{
    /** @use HasFactory<ProductImageFactory> */
    use HasFactory, HasTranslations;

    /**
     * @var list<string>
     */
    public array $translatable = [
        'alt',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function url(): ?string
    {
        return app(ImageStorage::class)->url($this->path);
    }

    public function altText(): string
    {
        $alt = $this->translatedAlt();

        return $alt !== '' ? $alt : (string) $this->product?->name;
    }

    protected static function booted(): void
    {
        static::creating(function (ProductImage $image): void {
            if ($image->path === null || ! Storage::disk('uploads')->exists($image->path)) {
                return;
            }

            $full = Storage::disk('uploads')->path($image->path);
            $image->size_bytes = $image->size_bytes ?: (filesize($full) ?: 0);
            $info = @getimagesize($full);

            if ($info !== false) {
                $image->width ??= (int) $info[0];
                $image->height ??= (int) $info[1];
            }
        });

        static::saved(function (ProductImage $image): void {
            if ($image->is_primary) {
                self::query()
                    ->where('product_id', $image->product_id)
                    ->whereKeyNot($image->id)
                    ->update(['is_primary' => false]);
            }

            $hasPrimary = self::query()
                ->where('product_id', $image->product_id)
                ->where('is_primary', true)
                ->exists();

            if ($hasPrimary) {
                return;
            }

            $next = self::query()
                ->where('product_id', $image->product_id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->first();

            $next?->forceFill(['is_primary' => true])->saveQuietly();
        });

        static::deleted(function (ProductImage $image): void {
            app(ImageStorage::class)->delete($image->path);

            if (! $image->is_primary) {
                return;
            }

            $next = self::query()
                ->where('product_id', $image->product_id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->first();

            $next?->forceFill(['is_primary' => true])->saveQuietly();
        });
    }

    private function translatedAlt(): string
    {
        $value = $this->getTranslation('alt', app()->getLocale(), false);

        return is_string($value) ? $value : '';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'size_bytes' => 'integer',
            'sort_order' => 'integer',
            'is_primary' => 'boolean',
        ];
    }
}

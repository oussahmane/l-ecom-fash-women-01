<?php

namespace App\Livewire\Storefront;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;

class VariantPicker extends Component
{
    public int $productId;

    public string $size = '';

    public string $colorCode = '';

    public function mount(int $productId): void
    {
        $this->productId = $productId;
        $first = $this->variants()->sortBy('price')->first();
        $this->size = (string) ($first->size ?? '');
        $this->colorCode = (string) ($first->color_code ?? '');
    }

    public function updatedSize(): void
    {
        if ($this->selected() !== null) {
            return;
        }

        $this->colorCode = (string) ($this->variants()->firstWhere('size', $this->size)?->color_code ?? '');
    }

    public function updatedColorCode(): void
    {
        if ($this->selected() !== null) {
            return;
        }

        $this->size = (string) ($this->variants()->firstWhere('color_code', $this->colorCode)?->size ?? '');
    }

    public function render(): View
    {
        $variants = $this->variants();
        $selected = $variants->first(fn (ProductVariant $variant): bool => $variant->size === $this->size && $variant->color_code === $this->colorCode)
            ?? $variants->sortBy('price')->first();

        return view('livewire.storefront.variant-picker', [
            'variants' => $variants,
            'selected' => $selected,
            'sizes' => $variants->pluck('size')->unique()->values(),
            'colors' => $variants->unique('color_code')->values(),
        ]);
    }

    /**
     * @return Collection<int, ProductVariant>
     */
    private function variants(): Collection
    {
        return ProductVariant::query()
            ->where('product_id', $this->productId)
            ->where('is_active', true)
            ->orderBy('price')
            ->orderBy('size')
            ->get();
    }

    private function selected(): ?ProductVariant
    {
        return $this->variants()->first(fn (ProductVariant $variant): bool => $variant->size === $this->size && $variant->color_code === $this->colorCode);
    }
}

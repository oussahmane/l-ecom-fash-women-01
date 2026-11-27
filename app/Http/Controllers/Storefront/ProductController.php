<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class ProductController extends Controller
{
    public function __invoke(string $locale, string $slug): View
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->with([
                'category',
                'images' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id'),
                'activeVariants' => fn ($query) => $query->orderBy('price')->orderBy('size'),
            ])
            ->first();

        if ($product === null || ! $product->isPubliclyVisible()) {
            abort(404);
        }

        return view('storefront.products.show', [
            'product' => $product,
        ]);
    }
}

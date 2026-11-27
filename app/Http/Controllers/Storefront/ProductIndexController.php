<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class ProductIndexController extends Controller
{
    public function __invoke(): View
    {
        $products = Product::query()
            ->listed()
            ->withCardData()
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('storefront.products.index', [
            'products' => $products,
            'categories' => Category::cachedActive(),
        ]);
    }
}

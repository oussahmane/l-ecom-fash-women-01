<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class CategoryController extends Controller
{
    public function __invoke(string $locale, string $slug): View
    {
        $category = Category::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();

        if ($category === null) {
            abort(404);
        }

        $products = Product::query()
            ->listed()
            ->where('category_id', $category->id)
            ->withCardData()
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('storefront.categories.show', [
            'category' => $category,
            'products' => $products,
        ]);
    }
}

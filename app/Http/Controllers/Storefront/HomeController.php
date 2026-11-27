<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $featured = Product::query()
            ->listed()
            ->where('is_featured', true)
            ->withCardData()
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $arrivals = Product::query()
            ->listed()
            ->where('is_new_arrival', true)
            ->withCardData()
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return view('storefront.home', [
            'categories' => Category::cachedActive(),
            'featured' => $featured,
            'arrivals' => $arrivals,
        ]);
    }
}

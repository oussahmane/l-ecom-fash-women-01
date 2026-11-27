<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Contracts\View\View;

class ConfirmationController extends Controller
{
    public function __invoke(string $locale, string $token): View
    {
        $order = Order::query()
            ->where('access_token', $token)
            ->with(['item.product.primaryImage'])
            ->first();

        if ($order === null) {
            abort(404);
        }

        return view('storefront.orders.confirmation', [
            'order' => $order,
        ]);
    }
}

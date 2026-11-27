<?php

namespace App\Providers;

use App\Activity\ActivityLogger;
use App\Models\Category;
use App\Models\Commune;
use App\Models\Product;
use App\Models\User;
use App\Models\Wilaya;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Password::defaults(fn () => Password::min(12));

        Event::listen(Login::class, function (Login $event): void {
            if (! $event->user instanceof User) {
                return;
            }

            $event->user->forceFill([
                'last_login_at' => now(),
            ])->save();
        });

        Product::saved(function (Product $product): void {
            $actor = auth()->user();

            if (! $actor instanceof User || (! $product->wasRecentlyCreated && ! $product->wasChanged(['name', 'slug', 'is_active', 'category_id']))) {
                return;
            }

            ActivityLogger::record($actor, 'catalog', 'catalog.product_saved', $product, [
                'slug' => $product->slug,
                'is_active' => (bool) $product->is_active,
            ]);
        });

        Category::saved(function (Category $category): void {
            $actor = auth()->user();

            if (! $actor instanceof User || (! $category->wasRecentlyCreated && ! $category->wasChanged(['name', 'slug', 'is_active']))) {
                return;
            }

            ActivityLogger::record($actor, 'catalog', 'catalog.category_saved', $category, [
                'slug' => $category->slug,
                'is_active' => (bool) $category->is_active,
            ]);
        });

        Wilaya::saved(function (Wilaya $wilaya): void {
            $actor = auth()->user();

            if (! $actor instanceof User || ! $wilaya->wasChanged(['delivery_fee', 'is_deliverable'])) {
                return;
            }

            ActivityLogger::record($actor, 'delivery', 'delivery.wilaya_saved', $wilaya, [
                'code' => $wilaya->code,
                'delivery_fee' => $wilaya->delivery_fee,
                'is_deliverable' => (bool) $wilaya->is_deliverable,
            ]);
        });

        Commune::saved(function (Commune $commune): void {
            $actor = auth()->user();

            if (! $actor instanceof User || (! $commune->wasRecentlyCreated && ! $commune->wasChanged(['name', 'slug', 'is_active']))) {
                return;
            }

            ActivityLogger::record($actor, 'delivery', 'delivery.commune_saved', $commune, [
                'slug' => $commune->slug,
                'is_active' => (bool) $commune->is_active,
            ]);
        });
    }
}

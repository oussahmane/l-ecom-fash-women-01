<?php

use App\Http\Controllers\Storefront\CategoryController;
use App\Http\Controllers\Storefront\ConfirmationController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\ProductController;
use App\Http\Controllers\Storefront\ProductIndexController;
use App\Support\LocaleUrl;
use App\Support\StoreConfig;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $preferred = request()->cookie('locale');
    $locale = LocaleUrl::isSupported(is_string($preferred) ? $preferred : null)
        ? $preferred
        : StoreConfig::defaultLocale();

    return redirect('/'.$locale);
});

Route::prefix('{locale}')
    ->whereIn('locale', LocaleUrl::LOCALES)
    ->middleware('locale')
    ->group(function () {
        Route::get('/', HomeController::class)->name('storefront.home');
        Route::get('/products', ProductIndexController::class)->name('storefront.products');
        Route::get('/products/{slug}', ProductController::class)->name('storefront.product');
        Route::get('/categories/{slug}', CategoryController::class)->name('storefront.category');
        Route::get('/commande/{token}', ConfirmationController::class)
            ->where('token', '[A-Fa-f0-9]{64}')
            ->name('storefront.confirmation');
    });

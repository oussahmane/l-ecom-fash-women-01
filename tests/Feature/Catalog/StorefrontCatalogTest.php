<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_collection_lists_only_published_products(): void
    {
        $visible = Product::factory()->visible()->create([
            'name' => ['fr' => 'Robe publiée', 'ar' => 'فستان منشور'],
            'is_featured' => true,
        ]);
        ProductImage::factory()->for($visible)->primary()->create();
        ProductVariant::factory()->for($visible)->create([
            'size' => 'M',
            'color_code' => 'beige',
            'color_label' => ['fr' => '', 'ar' => ''],
            'color_hex' => null,
            'price' => '3800.00',
        ]);
        Product::factory()->create(['name' => ['fr' => 'Brouillon caché', 'ar' => 'مسودة']]);
        $hidden = Product::factory()->visible()->create(['name' => ['fr' => 'Pièce retirée', 'ar' => 'قطعة مخفية']]);
        $hidden->update(['is_active' => false]);

        $this->get('/fr/products')
            ->assertOk()
            ->assertSee('Robe publiée', false)
            ->assertSee(__('store.price.from', ['price' => Money::format('3500.00')]), false)
            ->assertDontSee('Brouillon caché', false)
            ->assertDontSee('Pièce retirée', false);

        $this->get('/ar/products')
            ->assertOk()
            ->assertSee('فستان منشور', false)
            ->assertSee('dir="rtl"', false);
    }

    public function test_category_pages_filter_products_and_show_an_empty_state(): void
    {
        $robes = Category::factory()->create(['slug' => 'robe', 'name' => ['fr' => 'Robe', 'ar' => 'فستان']]);
        $pantalons = Category::factory()->create(['slug' => 'pantalon', 'name' => ['fr' => 'Pantalon', 'ar' => 'بنطلون']]);
        Product::factory()->visible()->for($robes)->create(['name' => ['fr' => 'Robe noire', 'ar' => 'فستان أسود']]);

        $this->get('/fr/categories/robe')
            ->assertOk()
            ->assertSee('Robe noire', false)
            ->assertDontSee('بنطلون', false);

        $this->get('/ar/categories/robe')
            ->assertOk()
            ->assertSee('فستان أسود', false);

        $this->get('/fr/categories/pantalon')
            ->assertOk()
            ->assertSee(__('store.category.empty'), false);

        $this->get('/fr/categories/absente')->assertNotFound();
        $pantalons->update(['is_active' => false]);
        $this->get('/fr/categories/pantalon')->assertNotFound();
    }

    public function test_a_product_page_uses_one_slug_in_both_languages(): void
    {
        $product = Product::factory()->visible()->create([
            'slug' => 'robe-elegante',
            'name' => ['fr' => 'Robe élégante', 'ar' => 'فستان أنيق'],
            'description' => ['fr' => 'Coupe droite.', 'ar' => 'قصة مستقيمة.'],
            'seo_title' => ['fr' => 'Robe élégante', 'ar' => 'فستان أنيق'],
        ]);
        ProductImage::factory()->for($product)->primary()->create(['alt' => ['fr' => 'Robe noire', 'ar' => 'فستان أسود']]);
        ProductVariant::factory()->for($product)->create([
            'size' => 'M',
            'color_code' => 'beige',
            'price' => '3800.00',
        ]);

        $french = $this->get('/fr/products/robe-elegante');
        $french->assertOk()
            ->assertSee('Robe élégante', false)
            ->assertSee('Coupe droite.', false)
            ->assertSee(Money::format('3500.00'), false)
            ->assertSee('href="'.url('/ar/products/robe-elegante').'"', false)
            ->assertSee('rel="canonical"', false)
            ->assertSee('og:title', false)
            ->assertSee('AggregateOffer', false)
            ->assertSee(__('store.order.cod'), false)
            ->assertSee(__('store.order.quantity'), false)
            ->assertDontSee('wire:model="price"', false);

        $this->get('/ar/products/robe-elegante')
            ->assertOk()
            ->assertSee('فستان أنيق', false)
            ->assertSee('قصة مستقيمة.', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('href="'.url('/fr/products/robe-elegante').'"', false);
    }

    public function test_an_unavailable_product_returns_a_not_found_page(): void
    {
        $product = Product::factory()->visible()->create(['slug' => 'robe-elegante']);
        $product->update(['is_active' => false]);

        $this->get('/fr/products/robe-elegante')
            ->assertNotFound()
            ->assertSee('noindex', false)
            ->assertSee('Cette page est introuvable', false);

        $this->get('/fr/products/inconnue')->assertNotFound();
    }

    public function test_the_collection_is_paginated_without_lazy_loading(): void
    {
        Product::factory()->visible()->count(13)->create();

        Model::preventLazyLoading();

        try {
            $this->get('/fr/products')
                ->assertOk()
                ->assertSee('rel="next"', false);

            $this->get('/fr/products?page=2')
                ->assertOk()
                ->assertSee('rel="prev"', false);
        } finally {
            Model::preventLazyLoading(false);
        }
    }

    public function test_the_homepage_shows_featured_and_new_pieces_only_when_published(): void
    {
        Product::factory()->visible()->create([
            'name' => ['fr' => 'Pièce choisie', 'ar' => 'قطعة مختارة'],
            'is_featured' => true,
        ]);
        Product::factory()->visible()->create([
            'name' => ['fr' => 'Nouvelle pièce', 'ar' => 'قطعة جديدة'],
            'is_new_arrival' => true,
        ]);
        $hidden = Product::factory()->visible()->create([
            'name' => ['fr' => 'Choix caché', 'ar' => 'اختيار مخفي'],
            'is_featured' => true,
        ]);
        $hidden->update(['is_active' => false]);

        $this->get('/fr')
            ->assertOk()
            ->assertSee('Pièce choisie', false)
            ->assertSee('Nouvelle pièce', false)
            ->assertDontSee('Choix caché', false)
            ->assertDontSee(__('store.collection.empty'), false);
    }

    public function test_an_empty_collection_keeps_the_homepage_empty_state(): void
    {
        $this->get('/fr')
            ->assertOk()
            ->assertSee(__('store.collection.empty'), false);

        $this->get('/fr/products')
            ->assertOk()
            ->assertSee(__('store.products.empty'), false);
    }
}

<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_product_keeps_both_languages_and_a_shared_slug(): void
    {
        $product = Product::factory()->create([
            'slug' => 'robe-elegante',
            'name' => ['fr' => 'Robe élégante', 'ar' => 'فستان أنيق'],
            'description' => ['fr' => 'Coupe droite.', 'ar' => 'قصة مستقيمة.'],
        ]);

        $this->assertSame('robe-elegante', $product->slug);
        $this->assertSame('فستان أنيق', $product->getTranslation('name', 'ar', false));
        $this->assertSame('Coupe droite.', $product->getTranslation('description', 'fr'));
    }

    public function test_product_slugs_are_unique(): void
    {
        Product::factory()->create(['slug' => 'robe-elegante']);

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);

        Product::factory()->create(['slug' => 'robe-elegante']);
    }

    public function test_a_product_belongs_to_its_category(): void
    {
        $category = Category::factory()->create(['slug' => 'robe']);
        $product = Product::factory()->for($category)->create();

        $this->assertTrue($category->products->contains($product));
        $this->assertTrue($product->category->is($category));
    }

    public function test_a_product_can_hold_several_images_and_one_main_image(): void
    {
        $product = Product::factory()->create();
        $first = ProductImage::factory()->for($product)->create(['sort_order' => 1, 'is_primary' => true]);
        $second = ProductImage::factory()->for($product)->create(['sort_order' => 0, 'is_primary' => true]);

        $this->assertFalse($first->fresh()->is_primary);
        $this->assertTrue($second->fresh()->is_primary);
        $this->assertCount(2, $product->images()->get());

        $second->delete();

        $this->assertTrue($first->fresh()->is_primary);
    }

    public function test_a_product_without_an_active_variant_cannot_be_published(): void
    {
        $product = Product::factory()->create();

        try {
            $product->update(['is_active' => true]);
            $this->fail('A product without a variant was published.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('is_active', $exception->errors());
        }

        $this->assertFalse($product->fresh()->is_active);
    }

    public function test_deactivating_a_product_removes_it_from_public_listings(): void
    {
        $product = Product::factory()->visible()->create(['is_featured' => true, 'is_new_arrival' => true]);

        $this->assertTrue($product->fresh()->isPubliclyVisible());

        $product->update(['is_active' => false]);

        $this->assertFalse($product->fresh()->isPubliclyVisible());
        $this->assertFalse(Product::query()->listed()->whereKey($product->id)->exists());
    }
}

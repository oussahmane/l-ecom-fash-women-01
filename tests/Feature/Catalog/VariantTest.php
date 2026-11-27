<?php

namespace Tests\Feature\Catalog;

use App\Livewire\Storefront\VariantPicker;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class VariantTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_product_can_price_each_size_and_color_separately(): void
    {
        $product = $this->dress();

        $this->assertSame('3500.00', $product->activeVariants()->where('size', 'S')->where('color_code', 'black')->first()->price);
        $this->assertSame('3800.00', $product->activeVariants()->where('size', 'M')->where('color_code', 'beige')->first()->price);
        $this->assertTrue(Money::same((string) $product->activeVariants()->min('price'), '3500.00'));
        $this->assertTrue(Money::same((string) $product->activeVariants()->max('price'), '3900.00'));
        $this->assertSame('Noir', $product->variants()->where('color_code', 'black')->first()->getTranslation('color_label', 'fr'));
        $this->assertSame('بيج', $product->variants()->where('color_code', 'beige')->first()->getTranslation('color_label', 'ar', false));
        $this->assertSame('#D9C7A6', $product->variants()->where('color_code', 'beige')->first()->color_hex);
    }

    public function test_a_size_and_color_can_exist_only_once_on_a_product(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create(['size' => 'S', 'color_code' => 'black']);

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);

        ProductVariant::factory()->for($product)->create(['size' => 'S', 'color_code' => 'black']);
    }

    public function test_blank_or_unpriced_variants_are_rejected(): void
    {
        $product = Product::factory()->create();

        try {
            ProductVariant::factory()->for($product)->create(['size' => ' ', 'color_code' => 'black']);
            $this->fail('A blank size was stored.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('size', $exception->errors());
        }

        try {
            ProductVariant::factory()->for($product)->create(['price' => '0.00']);
            $this->fail('A zero price was stored.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('price', $exception->errors());
        }

        try {
            ProductVariant::factory()->for($product)->create(['color_hex' => 'black']);
            $this->fail('A bad color value was stored.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('color_hex', $exception->errors());
        }

        $this->assertSame(0, $product->variants()->count());
    }

    public function test_the_storefront_reads_the_selected_variant_price_from_the_database(): void
    {
        $product = $this->dress();
        $product->category->update(['is_active' => true]);
        $product->update(['is_active' => true]);

        Livewire::test(VariantPicker::class, ['productId' => $product->id])
            ->assertSet('size', 'S')
            ->assertSet('colorCode', 'black')
            ->assertSee(Money::format('3500.00'), false)
            ->set('size', 'M')
            ->assertSee(Money::format('3700.00'), false)
            ->set('colorCode', 'beige')
            ->assertSee(Money::format('3800.00'), false)
            ->assertDontSee('wire:model="price"', false);

        $this->assertArrayNotHasKey('price', get_object_vars(
            Livewire::test(VariantPicker::class, ['productId' => $product->id])->instance(),
        ));
    }

    public function test_the_last_active_variant_of_a_published_product_stays_available(): void
    {
        $product = Product::factory()->visible()->create();
        $variant = $product->variants()->first();

        try {
            $variant->update(['is_active' => false]);
            $this->fail('The last active variant was hidden.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('is_active', $exception->errors());
        }

        try {
            $variant->delete();
            $this->fail('The last active variant was deleted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('is_active', $exception->errors());
        }

        $this->assertTrue($variant->fresh()->is_active);
    }

    private function dress(): Product
    {
        $product = Product::factory()->create([
            'slug' => 'robe-elegante',
            'name' => ['fr' => 'Robe élégante', 'ar' => 'فستان أنيق'],
        ]);

        foreach ([
            ['S', 'black', '3500.00'],
            ['M', 'black', '3700.00'],
            ['L', 'black', '3900.00'],
            ['S', 'beige', '3600.00'],
            ['M', 'beige', '3800.00'],
        ] as [$size, $color, $price]) {
            ProductVariant::factory()->for($product)->create([
                'size' => $size,
                'color_code' => $color,
                'color_label' => ['fr' => '', 'ar' => ''],
                'color_hex' => null,
                'price' => $price,
            ]);
        }

        return $product;
    }
}

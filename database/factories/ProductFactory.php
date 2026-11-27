<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\UniqueSlug;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = fake()->words(2, true);

        return [
            'category_id' => Category::factory(),
            'slug' => UniqueSlug::from($name.' '.fake()->unique()->numerify('###'), Product::class),
            'name' => ['fr' => ucfirst($name), 'ar' => 'قطعة'],
            'description' => ['fr' => 'Pièce de la maison.', 'ar' => 'قطعة من الدار.'],
            'is_active' => false,
            'is_featured' => false,
            'is_new_arrival' => false,
            'sort_order' => 0,
        ];
    }

    public function visible(): static
    {
        return $this->afterCreating(function (Product $product): void {
            $product->category->forceFill(['is_active' => true])->save();
            ProductVariant::factory()->for($product)->create([
                'size' => 'S',
                'color_code' => 'black',
                'price' => '3500.00',
            ]);
            $product->forceFill(['is_active' => true])->save();
        });
    }
}

<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    protected $model = ProductVariant::class;

    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'size' => 'S',
            'color_code' => 'black',
            'color_label' => ['fr' => 'Noir', 'ar' => 'أسود'],
            'color_hex' => '#1A1814',
            'price' => '3500.00',
            'is_active' => true,
        ];
    }
}

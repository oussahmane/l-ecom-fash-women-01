<?php

namespace Database\Factories;

use App\Models\Category;
use App\Support\UniqueSlug;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        $name = fake()->unique()->word();

        return [
            'slug' => UniqueSlug::from($name.' '.fake()->unique()->numerify('###'), Category::class),
            'name' => ['fr' => ucfirst($name), 'ar' => 'فئة'],
            'description' => ['fr' => 'Catégorie.', 'ar' => 'فئة.'],
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}

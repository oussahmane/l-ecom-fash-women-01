<?php

namespace Database\Factories;

use App\Models\Commune;
use App\Models\Wilaya;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Commune>
 */
class CommuneFactory extends Factory
{
    protected $model = Commune::class;

    public function definition(): array
    {
        $name = fake()->unique()->streetName();

        return [
            'wilaya_id' => Wilaya::factory(),
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'name' => ['fr' => $name, 'ar' => 'بلدية'],
            'is_active' => true,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Wilaya;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Wilaya>
 */
class WilayaFactory extends Factory
{
    protected $model = Wilaya::class;

    public function definition(): array
    {
        $code = str_pad((string) fake()->unique()->numberBetween(1, 69), 2, '0', STR_PAD_LEFT);

        return [
            'code' => $code,
            'name' => ['fr' => 'Wilaya '.$code, 'ar' => 'ولاية '.$code],
            'delivery_fee' => null,
            'is_deliverable' => false,
            'sort_order' => (int) $code,
        ];
    }

    public function deliverable(string $fee = '600.00'): static
    {
        return $this->state([
            'delivery_fee' => $fee,
            'is_deliverable' => true,
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'name' => ucfirst($this->faker->unique()->words(2, true)),
            'code' => strtoupper($this->faker->unique()->bothify('SKU-####??')),
            'price_paise' => $this->faker->numberBetween(500, 50000),
            'tax_percent' => $this->faker->randomElement([0, 5, 8, 12, 18]),
            'stock_on_hand' => $this->faker->numberBetween(20, 100),
        ];
    }
}

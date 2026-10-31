<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fake Product rows for seeding and testing.
 * 
 * @extends Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    /**
     * The default values of one fake product.
     */
    public function definition(): array
    {
        return [
            // Three random words as the product name
            'product'     => $this->faker->words(3, true),
            // A random paragraph as the description
            'description' => $this->faker->paragraph(),
            //One of the four allowed status codes
            'status'      => $this->faker->randomElement(['A', 'C', 'H', 'X']),
            // Create a user for the product unless one is supplied (see recycle() below)
            'user_id'     => User::factory(),
        ];
    }
}

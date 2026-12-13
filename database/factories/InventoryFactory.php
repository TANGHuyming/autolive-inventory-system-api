<?php

namespace Database\Factories;

use App\Models\Inventory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inventory>
 */
class InventoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $partNames = ["Front Fender", "Front Bumper","Rear Fender", "Rear Bumper", "Side View Mirror LH", "Side View Mirror RH"];

        return [
            //
            "nameEn" => fake()->randomElement($partNames),
            "nameKh" => null,
            "code" => fake()->unique()->randomNumber(8, true),
            "buying_price" => fake()->randomFloat(2, 10, 100),
            "selling_price" => fake()->randomFloat(2, 10, 100),
        ];
    }
}

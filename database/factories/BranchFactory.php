<?php

namespace Database\Factories;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    protected $model = Branch::class;

    public function definition(): array
    {
        $city = fake()->randomElement(['Bogotá', 'Medellín', 'Cali', 'Barranquilla', 'Palmira']);

        return [
            'name'    => $city . ' ' . fake()->unique()->numerify('##'),
            'city'    => $city,
            'address' => fake()->streetAddress(),
            'active'  => true,
        ];
    }
}

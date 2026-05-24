<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Collaborator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Collaborator>
 */
class CollaboratorFactory extends Factory
{
    protected $model = Collaborator::class;

    public function definition(): array
    {
        $branch = Branch::query()->first() ?? Branch::factory()->create();

        return [
            'full_name'         => fake()->name(),
            'document'          => (string) fake()->unique()->numerify('########'),
            'email'             => fake()->unique()->safeEmail(),
            'phone'             => fake()->phoneNumber(),
            'modalidad_trabajo' => fake()->randomElement(['presencial', 'remoto', 'hibrido']),
            'branch_id'         => $branch->id,
            'active'            => true,
        ];
    }
}

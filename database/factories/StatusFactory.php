<?php

namespace Database\Factories;

use App\Models\Status;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Status>
 */
class StatusFactory extends Factory
{
    protected $model = Status::class;

    public function definition(): array
    {
        return [
            'name'   => fake()->unique()->randomElement(['Disponible', 'Asignado', 'En Reparación', 'En Mantenimiento', 'Dado de Baja']),
            'color'  => fake()->randomElement(['#28a745', '#007bff', '#ffc107', '#dc3545', '#6c757d']),
            'active' => true,
        ];
    }
}

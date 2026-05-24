<?php

namespace Database\Factories;

use App\Models\AssetType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetType>
 */
class AssetTypeFactory extends Factory
{
    protected $model = AssetType::class;

    public function definition(): array
    {
        $code = strtoupper(fake()->unique()->lexify('???'));

        return [
            'name'     => fake()->randomElement(['Portátil', 'Monitor', 'Teclado', 'Silla', 'Escritorio']),
            'code'     => $code,
            'category' => fake()->randomElement(['TI', 'OTRO']),
            'prefix'   => null, // se autoarma como TI-XXX por el modelo si aplica
            'active'   => true,
        ];
    }

    public function ti(): static
    {
        return $this->state(fn () => ['category' => 'TI']);
    }

    public function otro(): static
    {
        return $this->state(fn () => ['category' => 'OTRO']);
    }
}

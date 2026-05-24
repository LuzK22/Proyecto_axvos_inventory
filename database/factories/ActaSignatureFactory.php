<?php

namespace Database\Factories;

use App\Models\Acta;
use App\Models\ActaSignature;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActaSignature>
 */
class ActaSignatureFactory extends Factory
{
    protected $model = ActaSignature::class;

    public function definition(): array
    {
        $acta = Acta::query()->first() ?? Acta::factory()->create();

        return [
            'acta_id'          => $acta->id,
            'signer_role'      => 'collaborator',
            'signer_name'      => fake()->name(),
            'signer_email'     => fake()->safeEmail(),
            'token'            => ActaSignature::generateToken(),
            'token_expires_at' => now()->addDays(7),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => ['token_expires_at' => now()->subDay()]);
    }

    public function signed(): static
    {
        return $this->state(fn () => [
            'signed_at'      => now(),
            'signature_type' => 'drawn',
            'signature_data' => 'data:image/png;base64,iVBORw0KGgo=',
        ]);
    }
}

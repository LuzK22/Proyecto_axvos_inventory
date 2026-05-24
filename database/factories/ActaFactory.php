<?php

namespace Database\Factories;

use App\Models\Acta;
use App\Models\Assignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Acta>
 */
class ActaFactory extends Factory
{
    protected $model = Acta::class;

    public function definition(): array
    {
        $assignment = Assignment::query()->first() ?? Assignment::factory()->create();

        return [
            'assignment_id'  => $assignment->id,
            'acta_number'    => 'TEST-' . fake()->unique()->numerify('####'),
            'acta_type'      => Acta::TYPE_ENTREGA,
            'asset_category' => 'TI',
            'asset_scope'    => ['assignment_asset_ids' => []],
            'status'         => Acta::STATUS_BORRADOR,
            'generated_by'   => $assignment->assigned_by,
        ];
    }
}

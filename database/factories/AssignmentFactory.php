<?php

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\Collaborator;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assignment>
 */
class AssignmentFactory extends Factory
{
    protected $model = Assignment::class;

    public function definition(): array
    {
        $admin  = User::query()->first() ?? User::factory()->create();
        $collab = Collaborator::query()->first() ?? Collaborator::factory()->create();

        return [
            'collaborator_id'  => $collab->id,
            'destination_type' => 'collaborator',
            'asset_category'   => 'TI',
            'assigned_by'      => $admin->id,
            'assignment_date'  => now()->toDateString(),
            'status'           => 'activa',
        ];
    }
}

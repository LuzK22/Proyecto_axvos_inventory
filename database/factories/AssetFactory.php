<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Branch;
use App\Models\Status;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    protected $model = Asset::class;

    public function definition(): array
    {
        $type   = AssetType::query()->first() ?? AssetType::factory()->ti()->create(['code' => 'POR']);
        $branch = Branch::query()->first() ?? Branch::factory()->create();
        $status = Status::resolve('Disponible');

        $code = $type->category . '-' . $type->code . '-' . str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT);

        return [
            'asset_type_id' => $type->id,
            'internal_code' => $code,
            'brand'         => fake()->randomElement(['Dell', 'HP', 'Lenovo', 'Apple']),
            'model'         => fake()->bothify('Model-####'),
            'serial'        => 'SN-' . fake()->unique()->bothify('########'),
            'property_type' => 'PROPIO',
            'status_id'     => $status->id,
            'branch_id'     => $branch->id,
        ];
    }
}

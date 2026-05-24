<?php

namespace Tests;

use App\Models\Acta;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Assignment;
use App\Models\Branch;
use App\Models\Collaborator;
use App\Models\DataConsent;
use App\Models\Status;
use App\Models\User;
use Database\Seeders\PermissionsSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

trait SeedsRolesAndPermissions
{
    protected function seedRolesAndPermissions(): void
    {
        $this->seed(PermissionsSeeder::class);
        $this->seed(RolesSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Crea un usuario con consent registrado, password fresh, y opcionalmente con rol.
     */
    protected function makeUser(?string $role = null, array $overrides = []): User
    {
        $u = User::factory()->create(array_merge([
            'username'            => 'u_' . Str::random(8),
            'password'            => Hash::make('Password123!'),
            'password_changed_at' => now(),
        ], $overrides));

        if ($role) {
            $u->assignRole($role);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        DataConsent::recordFor($u, 'data_treatment', '1.0');

        return $u;
    }

    protected function makeBranch(string $name = 'Bogotá'): Branch
    {
        return Branch::create(['name' => $name, 'city' => $name, 'active' => true]);
    }

    protected function makeAssetType(string $category = 'TI', string $code = 'POR', string $name = 'Portatil'): AssetType
    {
        return AssetType::create([
            'name' => $name, 'code' => $code, 'category' => $category, 'active' => true,
        ]);
    }

    protected function makeAsset(AssetType $type, ?Branch $branch = null, array $overrides = []): Asset
    {
        $branch ??= $this->makeBranch();
        $disp = Status::resolve('Disponible');

        return Asset::create(array_merge([
            'internal_code' => $type->category . '-' . $type->code . '-' . str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT),
            'asset_type_id' => $type->id,
            'brand'         => 'BrandX',
            'model'         => 'Model1',
            'serial'        => 'SN-' . Str::random(8),
            'property_type' => 'PROPIO',
            'status_id'     => $disp->id,
            'branch_id'     => $branch->id,
        ], $overrides));
    }

    protected function makeCollaborator(?Branch $branch = null, array $overrides = []): Collaborator
    {
        $branch ??= $this->makeBranch();

        return Collaborator::create(array_merge([
            'full_name'         => 'Colab Test ' . Str::random(4),
            'document'          => (string) random_int(10000000, 99999999),
            'modalidad_trabajo' => 'presencial',
            'branch_id'         => $branch->id,
            'active'            => true,
        ], $overrides));
    }

    protected function makeAssignment(int $assignedById, ?Collaborator $collab = null): Assignment
    {
        return Assignment::create([
            'collaborator_id'  => $collab?->id,
            'destination_type' => 'collaborator',
            'asset_category'   => 'TI',
            'assigned_by'      => $assignedById,
            'assignment_date'  => now()->toDateString(),
            'status'           => 'activa',
        ]);
    }

    protected function makeActa(Assignment $assignment, string $number = 'TEST-001'): Acta
    {
        return Acta::create([
            'assignment_id'  => $assignment->id,
            'acta_number'    => $number,
            'acta_type'      => Acta::TYPE_ENTREGA,
            'asset_category' => 'TI',
            'asset_scope'    => ['assignment_asset_ids' => []],
            'status'         => Acta::STATUS_BORRADOR,
            'generated_by'   => $assignment->assigned_by,
        ]);
    }
}

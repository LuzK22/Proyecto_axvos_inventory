<?php

namespace App\Http\Controllers;

use App\Models\Acta;
use App\Models\Area;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Assignment;
use App\Models\Branch;
use App\Models\Collaborator;
use App\Models\Loan;
use App\Models\Provider;
use App\Models\Status;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GlobalSearchController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));

        if ($term === '') {
            return response()->json([
                'query' => $term,
                'results' => $this->emptyGroups(),
            ]);
        }

        return response()->json([
            'query' => $term,
            'results' => [
                'assets' => $this->searchAssets($term),
                'collaborators' => $this->searchCollaborators($term),
                'loans' => $this->searchLoans($term),
                'assignments' => $this->searchAssignments($term),
                'actas' => $this->searchActas($term),
                'users' => $this->searchUsers($term),
                'areas' => $this->searchAreas($term),
                'providers' => $this->searchProviders($term),
                'branches' => $this->searchBranches($term),
                'statuses' => $this->searchStatuses($term),
                'asset_types' => $this->searchAssetTypes($term),
            ],
        ]);
    }

    private function emptyGroups(): array
    {
        return [
            'assets' => [],
            'collaborators' => [],
            'loans' => [],
            'assignments' => [],
            'actas' => [],
            'users' => [],
            'areas' => [],
            'providers' => [],
            'branches' => [],
            'statuses' => [],
            'asset_types' => [],
        ];
    }

    private function searchAssets(string $term): array
    {
        return Asset::query()
            ->select(['id', 'internal_code', 'brand', 'model', 'serial', 'hostname', 'fixed_asset_code'])
            ->where(function ($query) use ($term) {
                $query->where('internal_code', 'like', "%{$term}%")
                    ->orWhere(DB::raw("CONCAT(COALESCE(brand, ''), ' ', COALESCE(model, ''))"), 'like', "%{$term}%")
                    ->orWhere('serial', 'like', "%{$term}%")
                    ->orWhere('hostname', 'like', "%{$term}%")
                    ->orWhere('fixed_asset_code', 'like', "%{$term}%")
                    ->orWhere('provider_name', 'like', "%{$term}%");
            })
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (Asset $asset) => [
                'id' => $asset->id,
                'title' => $asset->internal_code ?: trim(($asset->brand ?? '') . ' ' . ($asset->model ?? '')),
                'subtitle' => collect([
                    trim(($asset->brand ?? '') . ' ' . ($asset->model ?? '')),
                    $asset->serial ? "Serial: {$asset->serial}" : null,
                    $asset->hostname ? "Host: {$asset->hostname}" : null,
                    $asset->fixed_asset_code ? "AF: {$asset->fixed_asset_code}" : null,
                ])->filter()->implode(' · '),
                'url' => route('tech.assets.show', $asset),
                'icon' => 'fas fa-laptop',
                'type' => 'assets',
            ])
            ->all();
    }

    private function searchProviders(string $term): array
    {
        return Provider::query()
            ->select(['id', 'name', 'nit', 'contact_name', 'email', 'type', 'is_active'])
            ->where(function ($query) use ($term) {
                $query->where('name', 'like', "%{$term}%")
                    ->orWhere('nit', 'like', "%{$term}%")
                    ->orWhere('contact_name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->limit(5)
            ->get()
            ->map(fn (Provider $provider) => [
                'id' => $provider->id,
                'title' => $provider->name,
                'subtitle' => collect([
                    $provider->nit ? "NIT: {$provider->nit}" : null,
                    $provider->contact_name,
                    $provider->email,
                    ucfirst($provider->type),
                ])->filter()->implode(' · '),
                'url' => route('admin.providers.index'),
                'icon' => 'fas fa-truck-loading',
                'type' => 'providers',
            ])
            ->all();
    }

    private function searchBranches(string $term): array
    {
        return Branch::query()
            ->select(['id', 'name', 'city', 'address', 'active'])
            ->where(function ($query) use ($term) {
                $query->where('name', 'like', "%{$term}%")
                    ->orWhere('city', 'like', "%{$term}%")
                    ->orWhere('address', 'like', "%{$term}%");
            })
            ->orderByDesc('active')
            ->orderBy('name')
            ->limit(5)
            ->get()
            ->map(fn (Branch $branch) => [
                'id' => $branch->id,
                'title' => $branch->name,
                'subtitle' => collect([
                    $branch->city ? "Ciudad: {$branch->city}" : null,
                    $branch->address,
                ])->filter()->implode(' · '),
                'url' => route('branches.index'),
                'icon' => 'fas fa-building',
                'type' => 'branches',
            ])
            ->all();
    }

    private function searchStatuses(string $term): array
    {
        return Status::query()
            ->select(['id', 'name', 'color', 'active'])
            ->where('name', 'like', "%{$term}%")
            ->orderByDesc('active')
            ->orderBy('name')
            ->limit(5)
            ->get()
            ->map(fn (Status $status) => [
                'id' => $status->id,
                'title' => $status->name,
                'subtitle' => $status->active ? 'Estado activo en el catálogo' : 'Estado inactivo en el catálogo',
                'url' => route('statuses.index'),
                'icon' => 'fas fa-tag',
                'type' => 'statuses',
            ])
            ->all();
    }

    private function searchAssetTypes(string $term): array
    {
        return AssetType::query()
            ->select(['id', 'name', 'code', 'category', 'subcategory', 'active'])
            ->where(function ($query) use ($term) {
                $query->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%")
                    ->orWhere('subcategory', 'like', "%{$term}%")
                    ->orWhere('prefix', 'like', "%{$term}%");
            })
            ->orderByDesc('active')
            ->orderBy('name')
            ->limit(5)
            ->get()
            ->map(fn (AssetType $assetType) => [
                'id' => $assetType->id,
                'title' => $assetType->name,
                'subtitle' => collect([
                    $assetType->code ? "Código: {$assetType->code}" : null,
                    $assetType->subcategory,
                    "Categoría: {$assetType->category}",
                ])->filter()->implode(' · '),
                'url' => route('asset-types.edit', $assetType),
                'icon' => 'fas fa-layer-group',
                'type' => 'asset_types',
            ])
            ->all();
    }

    private function searchCollaborators(string $term): array
    {
        return Collaborator::query()
            ->select(['id', 'full_name', 'document', 'email', 'position'])
            ->where(function ($query) use ($term) {
                $query->where('full_name', 'like', "%{$term}%")
                    ->orWhere('document', 'like', "%{$term}%");
            })
            ->orderBy('full_name')
            ->limit(5)
            ->get()
            ->map(fn (Collaborator $collaborator) => [
                'id' => $collaborator->id,
                'title' => $collaborator->full_name,
                'subtitle' => collect([
                    $collaborator->document ? "Documento: {$collaborator->document}" : null,
                    $collaborator->email,
                    $collaborator->position,
                ])->filter()->implode(' · '),
                'url' => route('collaborators.show', $collaborator),
                'icon' => 'fas fa-id-badge',
                'type' => 'collaborators',
            ])
            ->all();
    }

    private function searchLoans(string $term): array
    {
        return Loan::query()
            ->with(['asset:id,internal_code,serial', 'collaborator:id,full_name'])
            ->where('id', 'like', "%{$term}%")
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (Loan $loan) => [
                'id' => $loan->id,
                'title' => "Préstamo #{$loan->id}",
                'subtitle' => collect([
                    $loan->collaborator?->full_name,
                    $loan->asset?->internal_code,
                    $loan->asset?->serial ? "Serial: {$loan->asset->serial}" : null,
                ])->filter()->implode(' · '),
                'url' => route('tech.loans.show', $loan),
                'icon' => 'fas fa-handshake',
                'type' => 'loans',
            ])
            ->all();
    }

    private function searchAssignments(string $term): array
    {
        return Assignment::query()
            ->with(['collaborator:id,full_name'])
            ->where('id', 'like', "%{$term}%")
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (Assignment $assignment) => [
                'id' => $assignment->id,
                'title' => "Asignación #{$assignment->id}",
                'subtitle' => collect([
                    $assignment->collaborator?->full_name,
                    $assignment->status ? "Estado: {$assignment->status}" : null,
                ])->filter()->implode(' · '),
                'url' => route('tech.assignments.show', $assignment),
                'icon' => 'fas fa-clipboard-check',
                'type' => 'assignments',
            ])
            ->all();
    }

    private function searchActas(string $term): array
    {
        $hasFolio = Schema::hasColumn('actas', 'folio');

        return Acta::query()
            ->when(
                $hasFolio,
                fn ($query) => $query->select(['id', 'acta_number', 'folio', 'status']),
                fn ($query) => $query->select(['id', 'acta_number', 'status'])
            )
            ->where(function ($query) use ($term, $hasFolio) {
                $query->where('id', 'like', "%{$term}%")
                    ->orWhere('acta_number', 'like', "%{$term}%");

                if ($hasFolio) {
                    $query->orWhere('folio', 'like', "%{$term}%");
                }
            })
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(function (Acta $acta) use ($hasFolio) {
                $folio = $hasFolio ? $acta->folio : null;

                return [
                    'id' => $acta->id,
                    'title' => $folio ?: ($acta->acta_number ?: "Acta #{$acta->id}"),
                    'subtitle' => collect([
                        "ID: {$acta->id}",
                        $acta->acta_number ? "Acta: {$acta->acta_number}" : null,
                        $folio ? "Folio: {$folio}" : null,
                        $acta->status ? "Estado: {$acta->status}" : null,
                    ])->filter()->implode(' · '),
                    'url' => route('actas.show', $acta),
                    'icon' => 'fas fa-file-signature',
                    'type' => 'actas',
                ];
            })
            ->all();
    }

    private function searchUsers(string $term): array
    {
        return User::query()
            ->select(['id', 'name', 'email'])
            ->where(function ($query) use ($term) {
                $query->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");
            })
            ->orderBy('name')
            ->limit(5)
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'title' => $user->name,
                'subtitle' => $user->email,
                'url' => route('users.edit', $user),
                'icon' => 'fas fa-user',
                'type' => 'users',
            ])
            ->all();
    }

    private function searchAreas(string $term): array
    {
        return Area::query()
            ->select(['id', 'name', 'description'])
            ->where('name', 'like', "%{$term}%")
            ->orderBy('name')
            ->limit(5)
            ->get()
            ->map(fn (Area $area) => [
                'id' => $area->id,
                'title' => $area->name,
                'subtitle' => $area->description ?: "Área #{$area->id}",
                'url' => route('areas.edit', $area),
                'icon' => 'fas fa-building',
                'type' => 'areas',
            ])
            ->all();
    }
}

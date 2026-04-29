<?php

namespace App\Jobs;

use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Branch;
use App\Models\Collaborator;
use App\Models\ImportJob as ImportJobModel;
use App\Models\Provider;
use App\Models\Status;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class ProcessImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $importJobId)
    {
    }

    public function handle(): void
    {
        $job = ImportJobModel::with('rows')->findOrFail($this->importJobId);

        $job->update([
            'status' => 'processing',
            'started_at' => now(),
            'error_message' => null,
        ]);

        $processed = 0;
        $failed = 0;
        $sequenceCache = [];

        foreach ($job->rows()->where('status', 'valid')->orderBy('row_number')->cursor() as $row) {
            try {
                DB::transaction(function () use ($job, $row, &$processed, &$sequenceCache) {
                    $this->processRow($job, $row->payload ?? [], $sequenceCache);

                    $row->update([
                        'status' => 'processed',
                        'processed_at' => now(),
                        'error_message' => null,
                    ]);

                    $processed++;
                });
            } catch (\Throwable $e) {
                $row->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                    'processed_at' => now(),
                ]);

                $failed++;
            }
        }

        $status = $failed > 0
            ? 'completed_with_errors'
            : 'completed';

        $job->update([
            'status' => $status,
            'processed_rows' => $processed,
            'finished_at' => now(),
            'error_message' => $failed > 0 ? "{$failed} filas fallaron durante el proceso." : null,
        ]);
    }

    private function processRow(ImportJobModel $job, array $payload, array &$sequenceCache): void
    {
        match ($job->entity_type) {
            'ti_assets' => $this->importAsset($payload, 'TI', $sequenceCache),
            'other_assets' => $this->importAsset($payload, 'OTRO', $sequenceCache),
            'collaborators' => $this->importCollaborator($payload),
            'providers' => $this->importProvider($payload),
            default => throw new \RuntimeException("Entidad no soportada: {$job->entity_type}"),
        };
    }

    private function importAsset(array $payload, string $category, array &$sequenceCache): void
    {
        $assetType = $this->resolveAssetType($payload, $category);
        $branch = $this->resolveBranch($payload['branch_name'] ?? null);
        $provider = $this->resolveProvider($payload['provider_name'] ?? null);
        $status = Status::resolve('Disponible');

        if (!isset($sequenceCache[$assetType->id])) {
            $lastAsset = Asset::query()
                ->where('asset_type_id', $assetType->id)
                ->orderByDesc('id')
                ->first();

            $sequenceCache[$assetType->id] = $this->extractSequence($lastAsset?->internal_code) + 1;
        }

        $internalCode = $assetType->generateAssetCode($sequenceCache[$assetType->id]++);

        Asset::create([
            'internal_code' => $internalCode,
            'asset_type_id' => $assetType->id,
            'brand' => $payload['brand'],
            'model' => $payload['model'],
            'serial' => $payload['serial'],
            'hostname' => $payload['hostname'] ?? null,
            'domain_user' => $payload['domain_user'] ?? null,
            'asset_tag' => $payload['asset_tag'] ?? null,
            'fixed_asset_code' => $payload['fixed_asset_code'] ?? null,
            'property_type' => $payload['property_type'] ?? 'PROPIO',
            'purchase_value' => $payload['purchase_value'] ?? null,
            'purchase_date' => $payload['purchase_date'] ?? null,
            'provider_id' => $provider?->id,
            'provider_name' => $provider?->name ?? ($payload['provider_name'] ?? null),
            'status_id' => $status->id,
            'branch_id' => $branch->id,
            'observations' => $payload['observations'] ?? null,
            'created_by' => $job->user_id,
        ]);
    }

    private function importCollaborator(array $payload): void
    {
        $branch = $this->resolveBranch($payload['branch_name'] ?? null);

        $existing = Collaborator::query()
            ->get()
            ->first(fn (Collaborator $collaborator) => trim((string) $collaborator->document) === trim((string) $payload['document']));

        if ($existing) {
            $existing->update([
                'full_name' => $payload['full_name'],
                'email' => $payload['email'] ?? null,
                'phone' => $payload['phone'] ?? null,
                'position' => $payload['position'] ?? null,
                'area' => $payload['area'] ?? null,
                'branch_id' => $branch->id,
                'modalidad_trabajo' => $payload['modalidad_trabajo'] ?? 'presencial',
                'active' => $payload['active'] ?? true,
            ]);

            return;
        }

        Collaborator::create([
            'full_name' => $payload['full_name'],
            'document' => $payload['document'],
            'email' => $payload['email'] ?? null,
            'phone' => $payload['phone'] ?? null,
            'position' => $payload['position'] ?? null,
            'area' => $payload['area'] ?? null,
            'branch_id' => $branch->id,
            'modalidad_trabajo' => $payload['modalidad_trabajo'] ?? 'presencial',
            'active' => $payload['active'] ?? true,
        ]);
    }

    private function importProvider(array $payload): void
    {
        $existing = Provider::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim((string) $payload['name']))])
            ->first();

        $data = [
            'name' => trim((string) $payload['name']),
            'nit' => $payload['nit'] ?? null,
            'contact_name' => $payload['contact_name'] ?? null,
            'email' => $payload['email'] ?? null,
            'phone' => $payload['phone'] ?? null,
            'address' => $payload['address'] ?? null,
            'type' => $payload['type'] ?? 'productos',
            'is_active' => $payload['is_active'] ?? true,
        ];

        if ($existing) {
            $existing->update($data);
            return;
        }

        Provider::create($data);
    }

    private function resolveAssetType(array $payload, string $category): AssetType
    {
        $query = AssetType::query()->where('category', $category);

        if (!empty($payload['asset_type_code'])) {
            $type = (clone $query)->where('code', $payload['asset_type_code'])->first();
            if ($type) {
                return $type;
            }
        }

        if (!empty($payload['asset_type_name'])) {
            $type = (clone $query)->whereRaw('LOWER(name) = ?', [mb_strtolower($payload['asset_type_name'])])->first();
            if ($type) {
                return $type;
            }
        }

        throw new \RuntimeException('No se pudo resolver el tipo de activo.');
    }

    private function resolveBranch(?string $name): Branch
    {
        $branchName = trim((string) $name);

        if ($branchName === '') {
            throw new \RuntimeException('La sucursal es obligatoria.');
        }

        $branch = Branch::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($branchName)])
            ->first();

        if (!$branch) {
            throw new \RuntimeException("No existe la sucursal '{$branchName}'.");
        }

        return $branch;
    }

    private function resolveProvider(?string $name): ?Provider
    {
        $providerName = trim((string) $name);
        if ($providerName === '') {
            return null;
        }

        return Provider::firstOrCreate(
            ['name' => $providerName],
            [
                'type' => 'servicios',
                'is_active' => true,
            ]
        );
    }

    private function extractSequence(?string $internalCode): int
    {
        if (!$internalCode) {
            return 0;
        }

        if (preg_match('/(\d+)$/', $internalCode, $matches)) {
            return (int) ($matches[1] ?? 0);
        }

        return 0;
    }
}

<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessImportJob;
use App\Models\AssetType;
use App\Models\Branch;
use App\Models\ImportJob;
use App\Models\ImportRow;
use App\Models\Provider;
use App\Models\User;
use App\Utils\SafeXlsxReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ImportController extends Controller
{
    private const ENTITY_LABELS = [
        'ti_assets' => 'Activos TI',
        'other_assets' => 'Otros activos',
        'collaborators' => 'Colaboradores',
        'providers' => 'Proveedores',
    ];

    public function index()
    {
        $jobs = ImportJob::query()
            ->with('user')
            ->latest()
            ->paginate(12);

        $stats = [
            'total' => ImportJob::count(),
            'pending' => ImportJob::whereIn('status', ['draft', 'previewed', 'queued', 'processing'])->count(),
            'completed' => ImportJob::where('status', 'completed')->count(),
            'failed' => ImportJob::where('status', 'failed')->count(),
        ];

        return view('admin.imports.index', compact('jobs', 'stats'));
    }

    public function create()
    {
        return view('admin.imports.create', [
            'entities' => $this->entityOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'entity_type' => ['required', 'in:' . implode(',', array_keys($this->entityOptions()))],
            // Hardening: tipos restringidos + tamano max 10 MB. Se almacena con nombre
            // aleatorio en disco 'local' (fuera de public) para evitar path traversal.
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        $file = $request->file('file');
        // store() en disco 'local' asigna un nombre aleatorio (hash). Nunca usamos
        // el nombre original del usuario al pasarlo a PhpSpreadsheet.
        $path = $file->store('imports', 'local');

        $job = ImportJob::create([
            'user_id' => $request->user()->id,
            'entity_type' => $data['entity_type'],
            'original_filename' => $file->getClientOriginalName(),
            'file_path' => $path,
            'status' => 'draft',
            'metadata' => [
                'uploaded_at' => now()->toDateTimeString(),
                'entity_label' => $this->entityLabel($data['entity_type']),
            ],
        ]);

        $this->parseSpreadsheet($job);

        return redirect()
            ->route('admin.imports.show', $job)
            ->with('success', 'Archivo cargado. Revisa la previsualización antes de confirmar.');
    }

    public function show(ImportJob $importJob)
    {
        $importJob->load(['user', 'rows']);

        return view('admin.imports.show', [
            'job' => $importJob,
            'entities' => $this->entityOptions(),
        ]);
    }

    public function confirm(ImportJob $importJob)
    {
        if (!in_array($importJob->status, ['previewed', 'draft'], true)) {
            return back()->with('warning', 'Este proceso ya está en curso o finalizado.');
        }

        $importJob->update([
            'status' => 'queued',
            'queued_at' => now(),
        ]);

        ProcessImportJob::dispatch($importJob->id);

        return redirect()
            ->route('admin.imports.index')
            ->with('success', 'La importación fue enviada a cola para procesamiento.');
    }

    public function downloadTemplate(string $entity)
    {
        if (!array_key_exists($entity, $this->entityOptions())) {
            abort(404);
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(Str::limit($this->entityLabel($entity), 31, ''));

        $columns = $this->templateColumns($entity);
        foreach ($columns as $index => $column) {
            $cell = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValue("{$cell}1", $column['label']);
            $sheet->setCellValue("{$cell}2", $column['example']);
            $sheet->getColumnDimension($cell)->setAutoSize(true);
        }

        $sheet->freezePane('A2');
        $sheet->getStyle('1:1')->getFont()->setBold(true);
        $sheet->getStyle('2:2')->getFont()->setItalic(true);

        $fileName = 'plantilla-' . $entity . '.xlsx';
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function parseSpreadsheet(ImportJob $job): void
    {
        $absolutePath = Storage::disk('local')->path($job->file_path);
        $spreadsheet = SafeXlsxReader::load($absolutePath);
        $sheet = $spreadsheet->getActiveSheet();

        $highestRow = $sheet->getHighestDataRow();
        $highestColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        $headers = [];
        for ($column = 1; $column <= $highestColumn; $column++) {
            $headers[] = (string) $sheet->getCellByColumnAndRow($column, 1)->getValue();
        }

        $normalizedHeaders = $this->normalizeHeaders($headers);
        $rowCount = 0;
        $validCount = 0;
        $invalidCount = 0;

        for ($rowNumber = 2; $rowNumber <= $highestRow; $rowNumber++) {
            $rawValues = [];
            $hasAnyValue = false;

            for ($column = 1; $column <= $highestColumn; $column++) {
                $value = $sheet->getCellByColumnAndRow($column, $rowNumber)->getValue();
                $headerKey = $normalizedHeaders[$column - 1] ?? null;

                if ($headerKey !== null) {
                    $rawValues[$headerKey] = $this->normalizeCellValue($value);
                }

                if ($value !== null && $value !== '') {
                    $hasAnyValue = true;
                }
            }

            if (!$hasAnyValue) {
                continue;
            }

            $rowCount++;
            [$payload, $errors] = $this->validateRow($job->entity_type, $rawValues, $rowNumber);
            $status = empty($errors) ? 'valid' : 'invalid';

            if ($status === 'valid') {
                $validCount++;
            } else {
                $invalidCount++;
            }

            ImportRow::create([
                'import_job_id' => $job->id,
                'row_number' => $rowNumber,
                'status' => $status,
                'payload' => $payload,
                'errors' => $errors ?: null,
            ]);
        }

        $job->update([
            'status' => 'previewed',
            'previewed_at' => now(),
            'total_rows' => $rowCount,
            'valid_rows' => $validCount,
            'invalid_rows' => $invalidCount,
            'metadata' => array_merge($job->metadata ?? [], [
                'headers' => $headers,
            ]),
        ]);
    }

    private function validateRow(string $entity, array $row, int $rowNumber): array
    {
        return match ($entity) {
            'ti_assets' => $this->validateAssetRow($row, $rowNumber, 'TI'),
            'other_assets' => $this->validateAssetRow($row, $rowNumber, 'OTRO'),
            'collaborators' => $this->validateCollaboratorRow($row, $rowNumber),
            'providers' => $this->validateProviderRow($row, $rowNumber),
            default => [[], ['Entidad no soportada.']],
        };
    }

    private function validateAssetRow(array $row, int $rowNumber, string $category): array
    {
        $errors = [];
        $payload = [
            'asset_type_code' => $row['asset_type_code'] ?? $row['tipo_activo_codigo'] ?? null,
            'asset_type_name' => $row['asset_type_name'] ?? $row['tipo_activo'] ?? null,
            'brand' => trim((string) ($row['brand'] ?? '')),
            'model' => trim((string) ($row['model'] ?? '')),
            'serial' => trim((string) ($row['serial'] ?? '')),
            'branch_name' => trim((string) ($row['branch_name'] ?? $row['sucursal'] ?? '')),
            'provider_name' => trim((string) ($row['provider_name'] ?? $row['proveedor'] ?? '')),
            'property_type' => strtoupper(trim((string) ($row['property_type'] ?? 'PROPIO'))),
            'purchase_value' => $this->normalizeNumber($row['purchase_value'] ?? $row['valor_compra'] ?? null),
            'purchase_date' => $this->normalizeDate($row['purchase_date'] ?? $row['fecha_compra'] ?? null),
            'hostname' => trim((string) ($row['hostname'] ?? '')) ?: null,
            'domain_user' => trim((string) ($row['domain_user'] ?? '')) ?: null,
            'asset_tag' => trim((string) ($row['asset_tag'] ?? '')) ?: null,
            'fixed_asset_code' => trim((string) ($row['fixed_asset_code'] ?? '')) ?: null,
            'observations' => trim((string) ($row['observations'] ?? '')) ?: null,
        ];

        foreach (['brand', 'model', 'serial', 'branch_name'] as $field) {
            if ($payload[$field] === '') {
                $errors[] = "Fila {$rowNumber}: el campo {$field} es obligatorio.";
            }
        }

        if ($payload['asset_type_code'] === '' && $payload['asset_type_name'] === '') {
            $errors[] = "Fila {$rowNumber}: debes indicar el tipo de activo.";
        }

        if (!in_array($payload['property_type'], ['PROPIO', 'LEASING', 'ALQUILADO', 'OTRO'], true)) {
            $errors[] = "Fila {$rowNumber}: property_type debe ser PROPIO, LEASING, ALQUILADO u OTRO.";
        }

        if (!empty($payload['serial']) && Asset::where('serial', $payload['serial'])->exists()) {
            $errors[] = "Fila {$rowNumber}: el serial ya existe en el sistema.";
        }

        $assetType = $this->resolveAssetTypePreview($payload, $category);
        if ($assetType) {
            $payload['asset_type_code'] = $assetType->code;
            $payload['asset_type_name'] = $assetType->name;
        } else {
            $errors[] = "Fila {$rowNumber}: no se encontró un tipo de activo válido para la categoría {$category}.";
        }

        $branch = $this->resolveBranchPreview($payload['branch_name']);
        if ($branch) {
            $payload['branch_name'] = $branch->name;
        } else {
            $errors[] = "Fila {$rowNumber}: la sucursal '{$payload['branch_name']}' no existe.";
        }

        if (!empty($payload['provider_name'])) {
            $provider = $this->resolveProviderPreview($payload['provider_name']);
            $payload['provider_name'] = $provider?->name ?: $payload['provider_name'];
        }

        return [$payload, $errors];
    }

    private function validateCollaboratorRow(array $row, int $rowNumber): array
    {
        $payload = [
            'full_name' => trim((string) ($row['full_name'] ?? $row['nombre_completo'] ?? '')),
            'document' => trim((string) ($row['document'] ?? $row['documento'] ?? '')),
            'email' => trim((string) ($row['email'] ?? '')) ?: null,
            'phone' => trim((string) ($row['phone'] ?? $row['telefono'] ?? '')) ?: null,
            'position' => trim((string) ($row['position'] ?? $row['cargo'] ?? '')) ?: null,
            'area' => trim((string) ($row['area'] ?? '')) ?: null,
            'branch_name' => trim((string) ($row['branch_name'] ?? $row['sucursal'] ?? '')),
            'modalidad_trabajo' => $this->normalizeModality($row['modalidad_trabajo'] ?? $row['modalidad'] ?? 'presencial'),
            'active' => $this->normalizeBoolean($row['active'] ?? $row['activo'] ?? true),
        ];

        $errors = [];

        if ($payload['full_name'] === '') {
            $errors[] = "Fila {$rowNumber}: full_name es obligatorio.";
        }

        if ($payload['document'] === '') {
            $errors[] = "Fila {$rowNumber}: document es obligatorio.";
        }

        if ($payload['branch_name'] === '') {
            $errors[] = "Fila {$rowNumber}: branch_name es obligatorio.";
        } elseif (!$this->resolveBranchPreview($payload['branch_name'])) {
            $errors[] = "Fila {$rowNumber}: la sucursal '{$payload['branch_name']}' no existe.";
        } else {
            $payload['branch_name'] = $this->resolveBranchPreview($payload['branch_name'])->name;
        }

        if ($payload['modalidad_trabajo'] === null) {
            $errors[] = "Fila {$rowNumber}: modalidad_trabajo debe ser presencial, remoto o hibrido.";
        }

        return [$payload, $errors];
    }

    private function validateProviderRow(array $row, int $rowNumber): array
    {
        $payload = [
            'name' => trim((string) ($row['name'] ?? $row['nombre'] ?? '')),
            'nit' => trim((string) ($row['nit'] ?? '')) ?: null,
            'contact_name' => trim((string) ($row['contact_name'] ?? $row['contacto'] ?? '')) ?: null,
            'email' => trim((string) ($row['email'] ?? '')) ?: null,
            'phone' => trim((string) ($row['phone'] ?? $row['telefono'] ?? '')) ?: null,
            'address' => trim((string) ($row['address'] ?? $row['direccion'] ?? '')) ?: null,
            'type' => trim((string) ($row['type'] ?? 'productos')),
            'is_active' => $this->normalizeBoolean($row['is_active'] ?? $row['activo'] ?? true),
        ];

        $errors = [];

        if ($payload['name'] === '') {
            $errors[] = "Fila {$rowNumber}: name es obligatorio.";
        }

        if (!in_array($payload['type'], ['productos', 'servicios', 'mixto'], true)) {
            $errors[] = "Fila {$rowNumber}: type debe ser productos, servicios o mixto.";
        }

        return [$payload, $errors];
    }

    private function entityOptions(): array
    {
        return self::ENTITY_LABELS;
    }

    private function entityLabel(string $entity): string
    {
        return self::ENTITY_LABELS[$entity] ?? $entity;
    }

    private function templateColumns(string $entity): array
    {
        return match ($entity) {
            'ti_assets', 'other_assets' => [
                ['label' => 'asset_type_code', 'example' => 'COM'],
                ['label' => 'brand', 'example' => 'Dell'],
                ['label' => 'model', 'example' => 'Latitude 5440'],
                ['label' => 'serial', 'example' => 'SN123456'],
                ['label' => 'branch_name', 'example' => 'Bogotá'],
                ['label' => 'provider_name', 'example' => 'Dell Colombia'],
                ['label' => 'property_type', 'example' => 'PROPIO'],
                ['label' => 'purchase_date', 'example' => '2026-04-01'],
                ['label' => 'purchase_value', 'example' => 3500000],
                ['label' => 'hostname', 'example' => 'LAPTOP-001'],
                ['label' => 'domain_user', 'example' => 'jgarcia'],
                ['label' => 'asset_tag', 'example' => 'STK-001'],
                ['label' => 'fixed_asset_code', 'example' => '1524050501'],
                ['label' => 'observations', 'example' => 'Importado desde Excel'],
            ],
            'collaborators' => [
                ['label' => 'full_name', 'example' => 'Juan Pérez'],
                ['label' => 'document', 'example' => '1000123456'],
                ['label' => 'email', 'example' => 'juan@empresa.com'],
                ['label' => 'phone', 'example' => '3001234567'],
                ['label' => 'position', 'example' => 'Analista'],
                ['label' => 'area', 'example' => 'Sistemas'],
                ['label' => 'branch_name', 'example' => 'Bogotá'],
                ['label' => 'modalidad_trabajo', 'example' => 'presencial'],
                ['label' => 'active', 'example' => 1],
            ],
            'providers' => [
                ['label' => 'name', 'example' => 'Dell Colombia'],
                ['label' => 'nit', 'example' => '900123456-7'],
                ['label' => 'contact_name', 'example' => 'Ana Torres'],
                ['label' => 'email', 'example' => 'ventas@dell.com'],
                ['label' => 'phone', 'example' => '+57 300 123 4567'],
                ['label' => 'address', 'example' => 'Calle 100 #10-20'],
                ['label' => 'type', 'example' => 'servicios'],
                ['label' => 'is_active', 'example' => 1],
            ],
            default => [],
        };
    }

    private function normalizeHeaders(array $headers): array
    {
        return array_map(fn ($header) => $this->normalizeHeader($header), $headers);
    }

    private function normalizeHeader(?string $value): string
    {
        $value = Str::of((string) $value)
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '_')
            ->trim('_')
            ->value();

        return $value;
    }

    private function normalizeCellValue(mixed $value): mixed
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_string($value)) {
            return trim($value);
        }

        return $value;
    }

    private function normalizeNumber(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        $clean = preg_replace('/[^0-9.,-]/', '', (string) $value);
        $clean = str_replace('.', '', $clean);
        $clean = str_replace(',', '.', $clean);

        return is_numeric($clean) ? (float) $clean : null;
    }

    private function normalizeDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_numeric($value)) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        try {
            return \Carbon\Carbon::parse((string) $value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function normalizeBoolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $truthy = ['1', 1, 'true', 'yes', 'si', 'sí', 'activo', 'active'];

        return in_array(mb_strtolower(trim((string) $value)), array_map(fn ($item) => mb_strtolower((string) $item), $truthy), true);
    }

    private function normalizeModality(mixed $value): ?string
    {
        $normalized = mb_strtolower(trim((string) $value));

        return match ($normalized) {
            'presencial', 'presential' => 'presencial',
            'remoto', 'remote' => 'remoto',
            'hibrido', 'híbrido', 'hybrid' => 'hibrido',
            default => null,
        };
    }

    private function resolveAssetTypePreview(array $payload, string $category): ?AssetType
    {
        $query = AssetType::query()->where('category', $category);

        if (!empty($payload['asset_type_code'])) {
            $type = (clone $query)->where('code', $payload['asset_type_code'])->first();
            if ($type) {
                return $type;
            }
        }

        if (!empty($payload['asset_type_name'])) {
            return (clone $query)->whereRaw('LOWER(name) = ?', [mb_strtolower($payload['asset_type_name'])])->first();
        }

        return null;
    }

    private function resolveBranchPreview(?string $name): ?Branch
    {
        $branchName = trim((string) $name);
        if ($branchName === '') {
            return null;
        }

        return Branch::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($branchName)])
            ->first();
    }

    private function resolveProviderPreview(?string $name): ?Provider
    {
        $providerName = trim((string) $name);
        if ($providerName === '') {
            return null;
        }

        return Provider::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($providerName)])
            ->first();
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\ActaExcelTemplate;
use App\Models\ActaExcelTemplateField;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class ActaExcelTemplateController extends Controller
{
    public function index(Request $request, ?string $category = null)
    {
        $selectedCategory = strtoupper($category ?: $request->query('category', ''));
        if (!in_array($selectedCategory, ['TI', 'OTRO', 'ALL'], true)) {
            $selectedCategory = null;
        }

        $query = ActaExcelTemplate::withCount('fields')
            ->orderByDesc('active')
            ->orderBy('acta_type')
            ->orderBy('asset_category')
            ->orderBy('name');

        if ($selectedCategory) {
            $query->where('asset_category', $selectedCategory);
        }

        $templates = $query->get();

        return view('admin.acta-templates.index', compact('templates', 'selectedCategory'));
    }

    public function create(Request $request, ?string $category = null)
    {
        $selectedCategory = strtoupper($category ?: $request->query('category', 'TI'));
        if (!in_array($selectedCategory, ['TI', 'OTRO', 'ALL'], true)) {
            $selectedCategory = 'TI';
        }

        return view('admin.acta-templates.create', compact('selectedCategory'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'             => 'required|string|max:255',
            'acta_type'        => 'required|string|max:50',
            'asset_category'   => 'required|in:TI,OTRO,ALL',
            'assets_start_row' => 'nullable|integer|min:1|max:9999',
            'template_file'    => 'required|file|mimes:xlsx,docx|max:20480',
        ]);

        $file = $request->file('template_file');
        // Usar el MIME validado por Laravel para determinar la extensión real,
        // ignorando el nombre de archivo proporcionado por el cliente.
        $mimeToExt = ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
                      'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx'];
        $ext  = $mimeToExt[$file->getMimeType()] ?? strtolower($file->getClientOriginalExtension());
        $path = $file->store('acta-templates');

        $template = ActaExcelTemplate::create([
            'name'             => $request->name,
            'file_path'        => $path,
            'template_type'    => $ext,
            'acta_type'        => $request->acta_type,
            'asset_category'   => $request->asset_category,
            'active'           => false,
            'assets_start_row' => $request->assets_start_row,
            'uploaded_by'      => auth()->id(),
        ]);

        // ── Auto-escanear marcadores {{}} ─────────────────────────────────────
        try {
            $detected = $this->autoScanAndCreateFields($template, $ext);
        } catch (\Throwable $e) {
            report($e);
            $detected = 0;
        }

        $msg = $detected > 0
            ? "✅ {$detected} campos detectados automáticamente en la plantilla. Revisa los campos y actívala cuando esté lista."
            : 'Plantilla subida. No se detectaron marcadores {{campo}}. Puedes agregarlos manualmente en "Campos".';

        return redirect()
            ->route('admin.acta-templates.fields.index', $template)
            ->with('success', $msg);
    }

    public function edit(ActaExcelTemplate $actaExcelTemplate)
    {
        $selectedCategory = strtoupper($actaExcelTemplate->asset_category);
        return view('admin.acta-templates.edit', [
            'template'         => $actaExcelTemplate,
            'selectedCategory' => $selectedCategory,
        ]);
    }

    public function update(Request $request, ActaExcelTemplate $actaExcelTemplate)
    {
        Log::info('ActaExcelTemplateController::update called', [
            'template_id' => $actaExcelTemplate->id,
        ]);

        $request->validate([
            'name'             => 'required|string|max:255',
            'acta_type'        => 'required|string|max:50',
            'asset_category'   => 'required|in:TI,OTRO,ALL',
            'assets_start_row' => 'nullable|integer|min:1|max:9999',
            'template_file'    => 'nullable|file|mimes:xlsx,docx|max:20480',
        ]);

        $data = $request->only(['name', 'acta_type', 'asset_category', 'assets_start_row']);
        
        // Procesar posiciones de firmas PDF
        $signaturePositions = [
            'collaborator' => [
                'x' => (int) $request->input('signature_collaborator_x', 45),
                'y' => (int) $request->input('signature_collaborator_y', 195),
                'width' => (int) $request->input('signature_collaborator_width', 45)
            ],
            'responsible' => [
                'x' => (int) $request->input('signature_responsible_x', 150),
                'y' => (int) $request->input('signature_responsible_y', 195),
                'width' => (int) $request->input('signature_responsible_width', 45)
            ]
        ];
        
        $data['pdf_settings_json'] = json_encode([
            'signature_positions' => $signaturePositions
        ]);
        
        Log::info('ActaExcelTemplateController::update - data to update', [
            'data' => $data,
            'signature_positions' => $signaturePositions,
            'current_template' => $actaExcelTemplate->only(['name', 'acta_type', 'asset_category', 'assets_start_row'])
        ]);

        if ($request->hasFile('template_file')) {
            // Borrar archivo y campos anteriores
            if ($actaExcelTemplate->file_path) {
                Storage::delete($actaExcelTemplate->file_path);
            }
            $actaExcelTemplate->fields()->delete();

            $file              = $request->file('template_file');
            $mimeToExt = ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
                          'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx'];
            $ext               = $mimeToExt[$file->getMimeType()] ?? strtolower($file->getClientOriginalExtension());
            $data['file_path'] = $file->store('acta-templates');
            $data['template_type'] = $ext;

            Log::info('ActaExcelTemplateController::update - updating with new file', ['data' => $data]);

            $actaExcelTemplate->update($data);

            // Re-escanear
            try {
                $detected = $this->autoScanAndCreateFields($actaExcelTemplate, $ext);
            } catch (\Throwable $e) {
                report($e);
                $detected = 0;
            }

            $msg = $detected > 0
                ? "✅ Plantilla reemplazada. {$detected} campos detectados automáticamente."
                : 'Plantilla reemplazada. No se detectaron marcadores {{campo}}.';

            return redirect()
                ->route('admin.acta-templates.fields.index', $actaExcelTemplate)
                ->with('success', $msg);
        }

        Log::info('ActaExcelTemplateController::update - updating without new file', ['data' => $data]);
        
        $result = $actaExcelTemplate->update($data);
        
        Log::info('ActaExcelTemplateController::update - update result', [
            'result' => $result,
            'updated_template' => $actaExcelTemplate->only(['name', 'acta_type', 'asset_category', 'assets_start_row'])
        ]);

        return redirect()
            ->route('admin.acta-templates.category', ['category' => strtolower($actaExcelTemplate->asset_category)])
            ->with('success', 'Plantilla actualizada correctamente.');
    }

    public function download(ActaExcelTemplate $actaExcelTemplate)
    {
        if (!$actaExcelTemplate->file_path || !Storage::exists($actaExcelTemplate->file_path)) {
            return back()->with('error', 'El archivo no existe.');
        }

        return Storage::download($actaExcelTemplate->file_path, basename($actaExcelTemplate->file_path));
    }

    public function toggleActive(ActaExcelTemplate $actaExcelTemplate)
    {
        // Solo una plantilla activa por (acta_type + asset_category)
        ActaExcelTemplate::where('acta_type', $actaExcelTemplate->acta_type)
            ->where('asset_category', $actaExcelTemplate->asset_category)
            ->update(['active' => false]);

        $actaExcelTemplate->update(['active' => true]);

        return back()->with('success', 'Plantilla activada correctamente.');
    }

    public function destroy(ActaExcelTemplate $actaExcelTemplate)
    {
        $disk = Storage::disk(config('filesystems.default'));

        if ($actaExcelTemplate->file_path && $disk->exists($actaExcelTemplate->file_path)) {
            $disk->delete($actaExcelTemplate->file_path);
        }

        $actaExcelTemplate->fields()->delete();
        $actaExcelTemplate->delete();

        return back()->with('success', 'Plantilla eliminada correctamente.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers privados
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Escanea el archivo subido, crea los campos automáticamente
     * y actualiza assets_start_row si se detectan campos iterables.
     *
     * @return int Número de campos creados
     */
    private function autoScanAndCreateFields(ActaExcelTemplate $template, string $ext): int
    {
        $scanned = match ($ext) {
            'xlsx'  => $template->scanXlsxPlaceholders(),
            'docx'  => $template->scanDocxPlaceholders(),
            default => [],
        };

        if (empty($scanned)) {
            return 0;
        }

        $iterRows = [];

        foreach ($scanned as $f) {
            ActaExcelTemplateField::create([
                'acta_excel_template_id' => $template->id,
                'field_key'              => $f['key'],
                'field_label'            => $f['label'],
                'cell_ref'               => $f['cell_ref'],
                'is_iterable'            => $f['iterable'],
                'sort_order'             => $f['sort_order'],
            ]);

            if ($f['iterable'] && $f['row'] > 0) {
                $iterRows[] = $f['row'];
            }
        }

        // Actualizar fila de inicio de activos solo si no tiene un valor manual establecido
        if (!empty($iterRows) && !$template->assets_start_row) {
            $template->update(['assets_start_row' => min($iterRows)]);
            Log::info('autoScanAndCreateFields: assets_start_row auto-updated', [
                'template_id' => $template->id,
                'new_value' => min($iterRows)
            ]);
        } else {
            Log::info('autoScanAndCreateFields: assets_start_row preserved', [
                'template_id' => $template->id,
                'current_value' => $template->assets_start_row,
                'detected_min' => !empty($iterRows) ? min($iterRows) : 'none'
            ]);
        }

        return count($scanned);
    }
}

<?php

namespace App\Http\Controllers\Acta;

/*
|--------------------------------------------------------------------------
| Controlador de listado, generación e información básica de actas.
|--------------------------------------------------------------------------
| Extraído desde ActaController para reducir tamaño y separar responsabilidades.
| Cubre: index, show, generate (desde asignación), generateFromLoan,
| updateWebFields y void.
*/

use App\Http\Controllers\ActaController;
use App\Http\Controllers\Controller;
use App\Models\Acta;
use App\Models\ActaFieldValue;
use App\Models\Assignment;
use App\Models\Loan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ActaCrudController extends Controller
{
    /**
     * Listado de actas con filtros por estado, tipo y categoría de activo.
     */
    public function index(Request $request)
    {
        $filter   = $request->get('filter', 'all');
        $typeTab  = $request->get('type', 'all');
        $category = $request->get('category', null);
        if (!in_array($category, ['TI', 'OTRO'])) {
            $category = null;
        }

        $query = Acta::with(['assignment.collaborator', 'generatedBy', 'signatures'])
            ->latest();

        if ($filter === 'pending') {
            $query->whereNotIn('status', [Acta::STATUS_COMPLETADA, Acta::STATUS_ANULADA]);
        } elseif ($filter === 'signed') {
            $query->where('status', Acta::STATUS_COMPLETADA);
        } elseif ($filter === 'draft') {
            $query->where('status', Acta::STATUS_BORRADOR);
        }

        $validTypes = [Acta::TYPE_ENTREGA, Acta::TYPE_DEVOLUCION, Acta::TYPE_BAJA, 'prestamo'];
        if (in_array($typeTab, $validTypes)) {
            $query->where('acta_type', $typeTab);
        }

        if ($category !== null) {
            $query->where('asset_category', $category);
        }

        $actas = $query->paginate(20)->withQueryString();

        $counts = [
            'all'                 => Acta::when($category, fn($q) => $q->where('asset_category', $category))->count(),
            Acta::TYPE_ENTREGA    => Acta::where('acta_type', Acta::TYPE_ENTREGA)->when($category, fn($q) => $q->where('asset_category', $category))->count(),
            Acta::TYPE_DEVOLUCION => Acta::where('acta_type', Acta::TYPE_DEVOLUCION)->when($category, fn($q) => $q->where('asset_category', $category))->count(),
            'prestamo'            => Acta::where('acta_type', 'prestamo')->when($category, fn($q) => $q->where('asset_category', $category))->count(),
            Acta::TYPE_BAJA       => Acta::where('acta_type', Acta::TYPE_BAJA)->when($category, fn($q) => $q->where('asset_category', $category))->count(),
        ];

        return view('documents.actas.index', compact('actas', 'filter', 'typeTab', 'counts', 'category'));
    }

    /**
     * Detalle de un acta con campos editables y vista previa de campos auto.
     */
    public function show(Acta $acta)
    {
        $acta->load([
            'assignment.collaborator',
            'assignment.area',
            'assignment.assignmentAssets.asset.type',
            'collaborator',
            'assignments.collaborator',
            'loan.asset.type',
            'loan.asset.branch',
            'loan.collaborator',
            'loan.destinationBranch',
            'generatedBy',
            'signatures.signerUser',
            'fieldValues',
        ]);

        $template = $acta->activeExcelTemplate();
        if ($template) {
            $template->load('fields');
        }

        $actaAssets = $acta->scopedAssignmentAssets();
        $manual = $acta->fieldValues->pluck('value', 'field_key')->toArray();

        $editableFields = collect($template?->fields ?? [])
            ->where('is_iterable', false)
            ->filter(fn($f) => !$f->is_auto)
            ->reject(fn($f) => $this->isSignaturePlaceholder((string) $f->field_key))
            ->map(function ($field) use ($acta, $manual) {
                $default = $manual[$field->field_key] ?? $this->resolveBaseFieldValue($acta, $field->field_key);
                return [
                    'key'        => $field->field_key,
                    'label'      => $field->field_label,
                    'value'      => $default,
                    'input_type' => $this->guessFieldInputType($field->field_key, $field->field_label),
                ];
            })
            ->values();

        $autoPreview = collect($template?->fields ?? [])
            ->where('is_iterable', false)
            ->filter(fn($f) => $f->is_auto)
            ->map(fn($f) => [
                'label' => $f->field_label,
                'value' => $this->resolveBaseFieldValue($acta, $f->field_key),
            ])
            ->values();

        $mySignature = $acta->signatures->where('signer_user_id', auth()->id())->first()
            ?? $acta->signatures->where('signer_role', 'responsible')->where('signed_at', null)->first();

        return view('documents.actas.show', compact(
            'acta',
            'template',
            'actaAssets',
            'editableFields',
            'autoPreview',
            'mySignature'
        ));
    }

    /**
     * Genera (o reutiliza) un acta de entrega para una asignación dada.
     */
    public function generate(Request $request, Assignment $assignment)
    {
        $category = strtoupper($request->input('category', 'TI'));
        if (!in_array($category, ['TI', 'OTRO', 'ALL'])) $category = 'TI';

        $acta = Acta::generateDeliveryForAssignment($assignment, $category, auth()->user());

        if (!$acta) {
            return back()->with('error', "Esta asignación no tiene activos compatibles para el tipo de acta {$category}.");
        }

        if (!$acta->wasRecentlyCreated) {
            return redirect()
                ->route('actas.show', $acta)
                ->with('info', 'Ya existe un acta activa para esta asignación.');
        }

        return redirect()
            ->route('actas.show', $acta)
            ->with('success', 'Acta generada correctamente. Puede enviarla para firma.');
    }

    /**
     * Genera (o reutiliza) un Acta de Préstamo para un Loan dado.
     */
    public function generateFromLoan(Loan $loan)
    {
        $loan->load(['asset.type', 'collaborator', 'destinationBranch']);

        $acta = Acta::generateForLoan($loan, auth()->user());

        $message = $acta->wasRecentlyCreated
            ? 'Carta de préstamo generada correctamente.'
            : 'Ya existe una carta de préstamo activa para este préstamo.';

        return redirect()->route('actas.show', $acta)->with('success', $message);
    }

    /**
     * Guarda los valores de los campos editables del formulario web
     * y delega la regeneración del Excel borrador a ActaController.
     */
    public function updateWebFields(Request $request, Acta $acta)
    {
        if (in_array($acta->status, [Acta::STATUS_COMPLETADA, Acta::STATUS_ANULADA], true)) {
            return back()->with('error', 'No se pueden editar campos en una acta completada o anulada.');
        }

        $template = $acta->activeExcelTemplate();
        if (!$template) {
            return back()->with('error', 'No existe una plantilla activa para editar esta acta desde la web.');
        }

        $template->load('fields');

        $allowedKeys = $template->fields
            ->where('is_iterable', false)
            ->reject(fn($f) => $this->isSignaturePlaceholder((string) $f->field_key))
            ->pluck('field_key')
            ->all();

        $data = $request->input('fields', []);

        foreach ($allowedKeys as $key) {
            ActaFieldValue::updateOrCreate(
                ['acta_id' => $acta->id, 'field_key' => $key],
                [
                    'value'      => $data[$key] ?? null,
                    'updated_by' => auth()->id(),
                ]
            );
        }

        $this->resetGeneratedDocuments($acta);

        // Regeneramos de inmediato el Excel borrador delegando en ActaController,
        // que conserva la lógica original de generación.
        return app(ActaController::class)->generateExcelDraft($request, $acta);
    }

    /**
     * Anula un acta (siempre que no esté completada).
     */
    public function void(Acta $acta)
    {
        if ($acta->status === Acta::STATUS_COMPLETADA) {
            return back()->with('error', 'No se puede anular un acta completada.');
        }

        $acta->update(['status' => Acta::STATUS_ANULADA]);

        return back()->with('success', 'Acta anulada correctamente.');
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS DUPLICADOS
    |--------------------------------------------------------------------------
    | Los siguientes helpers se mantienen duplicados aquí y en ActaController
    | porque también son usados por métodos que aún viven en ActaController.
    | Mantener sincronizados ante cambios.
    */

    private function isSignaturePlaceholder(string $key): bool
    {
        return in_array(strtolower(trim($key)), ['recipient_firma', 'responsible_firma'], true);
    }

    private function guessFieldInputType(string $key, string $label): string
    {
        $haystack = strtolower($key . ' ' . $label);

        if (str_contains($haystack, 'fecha') || str_contains($haystack, '_date') || str_contains($haystack, 'date_')) {
            return 'date';
        }

        if (str_contains($haystack, 'nota') || str_contains($haystack, 'observ') || str_contains($haystack, 'claus') || str_contains($haystack, 'footer') || str_contains($haystack, 'header')) {
            return 'textarea';
        }

        if (str_contains($haystack, 'email') || str_contains($haystack, 'correo')) {
            return 'email';
        }

        return 'text';
    }

    private function deriveUserDomain(?string $email): string
    {
        if (!$email || !str_contains($email, '@')) {
            return '';
        }

        [$user] = explode('@', $email, 2);
        return trim($user);
    }

    private function resolveActaUserDomain(Acta $acta, $collaborator = null, $assets = null): string
    {
        $assetsCollection = $assets ?? $acta->scopedAssignmentAssets();
        $assetDomainUser = trim((string) (
            $assetsCollection->first()?->asset?->domain_user
            ?? $acta->loan?->asset?->domain_user
            ?? ''
        ));

        if ($assetDomainUser !== '') {
            return $assetDomainUser;
        }

        return $this->deriveUserDomain($collaborator?->email);
    }

    private function resolveBaseFieldValue(Acta $acta, string $key): string
    {
        $acta->loadMissing([
            'assignment.collaborator',
            'assignment.area',
            'loan.collaborator',
            'generatedBy',
        ]);

        $collaborator  = $acta->assignment?->collaborator ?? $acta->loan?->collaborator;
        $recipientName = $collaborator?->full_name
            ?? ($acta->assignment?->area ? ('Área: ' . $acta->assignment->area->name) : '—');
        $baseDate = $acta->assignment?->assignment_date ?? $acta->loan?->start_date;

        $branchName = $collaborator?->branch?->name
            ?? $acta->loan?->asset?->branch?->name
            ?? '';
        $cityName = $collaborator?->branch?->city
            ?? $acta->loan?->asset?->branch?->city
            ?? '';
        $userDomain = $this->resolveActaUserDomain($acta, $collaborator);

        return (string) match ($key) {
            'acta_number'           => $acta->acta_number,
            'acta_type'             => $acta->type_label,
            'asset_category'        => $acta->asset_category_label,
            'collaborator_name'     => $collaborator?->full_name ?? '',
            'collaborator_document' => $collaborator?->document ?? '',
            'collaborator_position' => $collaborator?->position ?? '',
            'collaborator_email'    => $collaborator?->email ?? '',
            'user_domain'           => $userDomain,
            'username_domain'       => $userDomain,
            'area_name'             => $acta->assignment?->area?->name ?? '',
            'branch_name'           => $branchName,
            'city_name'             => $cityName,
            'city'                  => $cityName,
            'recipient_name'        => $recipientName,
            'assignment_date'       => optional($baseDate)->format('Y-m-d') ?? '',
            'delivery_date'         => now()->format('Y-m-d'),
            'responsible_name'      => $acta->generatedBy?->name ?? '',
            'responsible_email'     => $acta->generatedBy?->email ?? '',
            default                 => '',
        };
    }

    private function deleteStoredFilePaths(array $paths): void
    {
        foreach (array_filter(array_unique($paths)) as $path) {
            if (Storage::exists($path)) {
                Storage::delete($path);
            }
        }
    }

    private function resetGeneratedDocuments(Acta $acta): void
    {
        $this->deleteStoredFilePaths([
            $acta->xlsx_draft_path,
            $acta->xlsx_final_path,
            $acta->pdf_path,
        ]);

        $acta->update([
            'xlsx_draft_path' => null,
            'xlsx_final_path' => null,
            'pdf_path'        => null,
        ]);
    }
}

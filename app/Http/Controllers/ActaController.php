<?php

namespace App\Http\Controllers;

use App\Events\ActaStatusChanged;
use App\Mail\ActaPdfFinalMail;
use App\Models\Acta;
use App\Models\ActaFieldValue;
use App\Models\ActaSignature;
use App\Models\Assignment;
use App\Models\Loan;
use App\Services\Acta\ActaService;
use App\Support\SafeHttp;
use App\Utils\CorporatePdfConverter;
use App\Utils\SafeXlsxReader;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\Process\Process;
use App\Rules\SafeOfficeFile;

class ActaController extends Controller
{

    /*
    |--------------------------------------------------------------------------
    | EXCEL (plantilla configurable)
    |--------------------------------------------------------------------------
    */

    public function generateExcelDraft(Request $request, Acta $acta)
    {
        $acta->load([
            'assignment.collaborator',
            'assignment.area',
            'assignment.assignmentAssets.asset.type',
            'assignment.assignmentAssets.asset.branch',
            'loan.asset.type',
            'loan.asset.branch',
            'loan.collaborator',
            'generatedBy',
            'fieldValues',
        ]);

        $template = $acta->activeExcelTemplate();
        if (!$template) {
            return back()->with('error', 'No hay una plantilla activa para este tipo/categorÃ­a de acta. SÃºbela en Admin â†’ Plantillas.');
        }

        $template->load('fields');

        $assets = $acta->scopedAssignmentAssets()->values();
        if ($assets->isEmpty()) {
            return back()->with('error', 'Esta acta no tiene activos de la categorÃ­a correspondiente.');
        }

        // Resolver colaborador (prÃ©stamo no tiene assignment)
        $collaborator  = $acta->assignment?->collaborator ?? $acta->loan?->collaborator;
        $baseDate      = $acta->assignment?->assignment_date ?? $acta->loan?->start_date;
        $recipientName = $collaborator?->full_name
            ?? ($acta->assignment?->area ? 'Ãrea: ' . $acta->assignment->area->name : 'â€”');
        $branchName    = $collaborator?->branch?->name
            ?? $acta->assignment?->assignmentAssets->first()?->asset?->branch?->name
            ?? $acta->loan?->asset?->branch?->name
            ?? '';
        $cityName      = $collaborator?->branch?->city
            ?? $acta->assignment?->assignmentAssets->first()?->asset?->branch?->city
            ?? $acta->loan?->asset?->branch?->city
            ?? '';
        $userDomain    = $this->resolveActaUserDomain($acta, $collaborator, $assets);

        // Mapa de valores base: todos los campos que AXVOS conoce
        $base = [
            'acta_number'           => $acta->acta_number,
            'acta_type'             => $acta->type_label,
            'asset_category'        => strtoupper($acta->asset_category ?? 'TI'),
            'delivery_date'         => now()->format('d/m/Y'),
            'assignment_date'       => optional($baseDate)->format('d/m/Y') ?? '',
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
            'responsible_name'      => $acta->generatedBy?->name ?? '',
            'responsible_email'     => $acta->generatedBy?->email ?? '',
        ];

        // Valores manuales guardados desde la ediciÃ³n web
        $manual = $acta->fieldValues->pluck('value', 'field_key')->toArray();

        // Combinar: manual tiene prioridad sobre base
        $allValues = array_merge($base, $manual);

        $ext = strtolower($template->template_type ?? 'xlsx');
        $openEditor = $request->boolean('open_editor');

        if ($ext === 'docx') {
            return $this->generateDocxDraft($acta, $template, $allValues, $assets, $openEditor);
        }

        return $this->generateXlsxDraft($acta, $template, $allValues, $assets, $openEditor);
    }

    // â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    // GeneraciÃ³n XLSX â€” bÃºsqueda y reemplazo de {{marcadores}}
    // â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

    private function generateXlsxDraft(Acta $acta, $template, array $allValues, $assets, bool $openEditor = false)
    {
        Log::info('generateXlsxDraft: INICIO', ['acta_id' => $acta->id, 'open_editor' => $openEditor]);
        
        // Cargar plantilla PRESERVANDO estilos (no usar SafeXlsxReader que ignora estilos)
        $templatePath = Storage::disk(config('filesystems.default'))->path($template->file_path);
        
        try {
            $reader = IOFactory::createReader('Xlsx');
            // NO usar setReadDataOnly(true) - queremos preservar colores, bordes, imÃ¡genes
            $spreadsheet = $reader->load($templatePath);
        } catch (\Throwable $e) {
            // Si falla la carga directa (plantilla corrupta), intentar con SafeXlsxReader
            Log::warning('generateXlsxDraft: IOFactory::load fallÃ³, intentando SafeXlsxReader', [
                'acta_id' => $acta->id,
                'error' => $e->getMessage(),
            ]);
            $spreadsheet = SafeXlsxReader::load($templatePath);
        }
        
        $sheet = $spreadsheet->getActiveSheet();

        // â”€â”€ Paso 1: Detectar la fila de la tabla de activos â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $iterRowIndex = null;
        $iterColMap   = []; // 'B' => 'asset_serial', etc.

        foreach ($sheet->getRowIterator() as $rowIndex => $row) {
            $cellIter = $row->getCellIterator();
            $cellIter->setIterateOnlyExistingCells(true);
            $rowColMap = [];

            foreach ($cellIter as $cell) {
                $val = trim((string) ($cell->getValue() ?? ''));
                if (preg_match('/^\{\{(\w+)\}\}$/', $val, $m)) {
                    $info = \App\Models\ActaExcelTemplate::KNOWN_FIELDS[$m[1]] ?? null;
                    if ($info && ($info['iterable'] ?? false)) {
                        $rowColMap[$cell->getColumn()] = $m[1];
                    }
                }
            }

            if (!empty($rowColMap)) {
                $iterRowIndex = $rowIndex;
                $iterColMap   = $rowColMap;
                break;
            }
        }

        // â”€â”€ Paso 2: Reemplazar {{marcadores}} no iterables en todas las celdas â”€
        foreach ($sheet->getRowIterator() as $rowIndex => $row) {
            if ($rowIndex === $iterRowIndex) {
                continue; // la fila de activos se trata aparte
            }

            $cellIter = $row->getCellIterator();
            $cellIter->setIterateOnlyExistingCells(true);

            foreach ($cellIter as $cell) {
                $val = (string) ($cell->getValue() ?? '');
                if (!str_contains($val, '{{')) {
                    continue;
                }

                $newVal = preg_replace_callback('/\{\{(\w+)\}\}/', function ($m) use ($allValues) {
                    $key = (string) ($m[1] ?? '');
                    if ($this->isSignaturePlaceholder($key)) {
                        // Se conserva para ubicar firma por marcador al generar PDF final.
                        return $m[0];
                    }
                    return $allValues[$key] ?? '';
                }, $val);

                if ($newVal !== $val) {
                    // PRESERVAR FORMATO: setValueExplicit con TYPE_STRING evita reformato automÃ¡tico
                    $cell->setValueExplicit($newVal, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
            }
        }

        // â”€â”€ Paso 3: Llenar tabla de activos â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        if ($iterRowIndex !== null) {
            foreach ($assets as $idx => $aa) {
                $targetRow = $iterRowIndex + $idx;
                foreach ($iterColMap as $col => $key) {
                    $sheet->setCellValue($col . $targetRow, $this->resolveIterableValue($key, $aa));
                }
            }
        } elseif ($template->assets_start_row) {
            // Fallback: usar el mapeo clÃ¡sico de la BD (cell_ref = "B{row}")
            $startRow = $template->assets_start_row;
            foreach ($template->fields->where('is_iterable', true) as $field) {
                foreach ($assets as $idx => $aa) {
                    $row  = $startRow + $idx;
                    $cell = str_replace('{row}', (string) $row, $field->cell_ref);
                    $sheet->setCellValue($cell, $this->resolveIterableValue($field->field_key, $aa));
                }
            }
        }

        // â”€â”€ Guardar â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        // Autodiligenciado inteligente por etiquetas visibles (sin marcadores).
        $this->fillXlsxByLabelHeuristics($sheet, $allValues, $assets);

        // â”€â”€ NO insertar firmas en Excel (solo en PDF final) â”€â”€
        // Las firmas se insertarÃ¡n despuÃ©s de que LibreOffice genere el PDF
        // usando FPDI para superponer imÃ¡genes sin romper el formato
        
        // â”€â”€ LIMPIAR MARCADORES de firma del Excel para que no aparezcan en PDF â”€â”€
        Log::info('generateXlsxDraft: LLAMANDO cleanSignatureMarkersFromExcel', ['acta_id' => $acta->id]);
        $this->cleanSignatureMarkersFromExcel($sheet, $acta);

        // â”€â”€ DESBLOQUEAR hojas protegidas y estructura del libro para que
        // ONLYOFFICE abra el borrador en modo ediciÃ³n.
        $this->unprotectSpreadsheet($spreadsheet);

        $filename = $acta->acta_number . '-draft.xlsx';
        $path     = 'actas/excel-drafts/' . $filename;

        Storage::makeDirectory('actas/excel-drafts');
        $tmp    = tempnam(sys_get_temp_dir(), 'acta_xlsx_');
        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save($tmp);
        // Reinject VML form controls (checkboxes) lost by PhpSpreadsheet
        $this->preserveVmlObjects($templatePath, $tmp);
        Storage::put($path, file_get_contents($tmp));
        @unlink($tmp);

        $acta->update(['xlsx_draft_path' => $path]);

        if ($openEditor) {
            $serverUrl = rtrim((string) config('onlyoffice.document_server_url', ''), '/');
            if ($serverUrl !== '') {
                return redirect()->route('actas.excel.onlyoffice', $acta)
                    ->with('success', 'Excel generado con formato original. Edita y guarda tus cambios.');
            }
            return redirect()->route('actas.excel.draft.edit', $acta)
                ->with('success', 'Excel generado. Ahora puedes editarlo en lÃ­nea.');
        }

        return redirect()->route('actas.show', $acta)->with('success', 'Documento generado correctamente.');
    }

    private function unprotectSpreadsheet(\PhpOffice\PhpSpreadsheet\Spreadsheet $spreadsheet): void
    {
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $protection = $sheet->getProtection();
            $protection->setSheet(false);
            $protection->setPassword('');
        }

        $workbookProtection = $spreadsheet->getSecurity();
        $workbookProtection->setLockWindows(false);
        $workbookProtection->setLockStructure(false);
        $workbookProtection->setWorkbookPassword('');
    }

    /**
     * Reinjects VML form controls (checkboxes, option buttons) from the original
     * template into the PhpSpreadsheet-generated output, which silently drops them.
     */
    private function preserveVmlObjects(string $templatePath, string $outputPath): void
    {
        try {
            $tplZip = new \ZipArchive();
            if ($tplZip->open($templatePath) !== true) {
                return;
            }

            $vmlEntries      = [];
            $relsWithVml     = [];
            $sheetLegacyTags = [];

            for ($i = 0; $i < $tplZip->numFiles; $i++) {
                $name = $tplZip->getNameIndex($i);

                if (preg_match('|xl/drawings/vmlDrawing\d+\.vml$|', $name)) {
                    $vmlEntries[$name] = $tplZip->getFromIndex($i);
                }

                if (preg_match('|xl/worksheets/_rels/sheet\d+\.xml\.rels$|', $name)) {
                    $content = $tplZip->getFromIndex($i);
                    if (str_contains($content, 'vmlDrawing')) {
                        $relsWithVml[$name] = $content;
                    }
                }

                if (preg_match('|xl/worksheets/sheet\d+\.xml$|', $name)) {
                    $sheetXml = $tplZip->getFromIndex($i);
                    if (preg_match('/<legacyDrawing\b[^\/]*\/>/i', $sheetXml, $m)) {
                        $sheetLegacyTags[$name] = $m[0];
                    }
                }
            }
            $tplZip->close();

            if (empty($vmlEntries)) {
                return;
            }

            $outZip = new \ZipArchive();
            if ($outZip->open($outputPath) !== true) {
                return;
            }

            foreach ($vmlEntries as $name => $content) {
                if ($outZip->locateName($name) !== false) {
                    $outZip->deleteName($name);
                }
                $outZip->addFromString($name, $content);
            }

            foreach ($relsWithVml as $name => $content) {
                if ($outZip->locateName($name) !== false) {
                    $outZip->deleteName($name);
                }
                $outZip->addFromString($name, $content);
            }

            foreach ($sheetLegacyTags as $sheetName => $tag) {
                $current = $outZip->getFromName($sheetName);
                if ($current !== false && !str_contains($current, '<legacyDrawing')) {
                    $patched = str_replace('</worksheet>', $tag . '</worksheet>', $current);
                    $outZip->deleteName($sheetName);
                    $outZip->addFromString($sheetName, $patched);
                }
            }

            // Register .vml content type if missing
            $ctypes = $outZip->getFromName('[Content_Types].xml');
            if ($ctypes !== false && !str_contains($ctypes, 'vmlDrawing')) {
                $vmlType = '<Default Extension=”vml” ContentType=”application/vnd.openxmlformats-officedocument.vmlDrawing”/>';
                $ctypes  = str_replace('</Types>', $vmlType . '</Types>', $ctypes);
                $outZip->deleteName('[Content_Types].xml');
                $outZip->addFromString('[Content_Types].xml', $ctypes);
            }

            $outZip->close();

            Log::info('generateXlsxDraft: VML objects preserved', ['vml_files' => array_keys($vmlEntries)]);
        } catch (\Throwable $e) {
            Log::warning('generateXlsxDraft: Could not preserve VML objects', ['error' => $e->getMessage()]);
        }
    }

    // â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    // GeneraciÃ³n DOCX â€” bÃºsqueda y reemplazo de {{marcadores}}
    // â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

    private function generateDocxDraft(Acta $acta, $template, array $allValues, $assets, bool $openEditor = false)
    {
        if (!class_exists(\PhpOffice\PhpWord\IOFactory::class)) {
            return back()->with('error', 'Soporte para .docx no disponible. Ejecuta: composer require phpoffice/phpword');
        }

        $phpWord = \PhpOffice\PhpWord\IOFactory::load(Storage::disk(config('filesystems.default'))->path($template->file_path));

        // Reemplazos simples en todo el documento
        $replacements = [];
        foreach ($allValues as $key => $value) {
            $replacements['{{' . $key . '}}'] = (string) $value;
        }

        // Reemplazar en secciones/pÃ¡rrafos/tablas
        foreach ($phpWord->getSections() as $section) {
            $this->replaceDocxSection($section, $replacements, $assets);
        }

        $filename = $acta->acta_number . '-draft.docx';
        $path     = 'actas/excel-drafts/' . $filename;

        Storage::makeDirectory('actas/excel-drafts');
        $tmp    = tempnam(sys_get_temp_dir(), 'acta_docx_');
        $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($tmp);
        Storage::put($path, file_get_contents($tmp));
        @unlink($tmp);

        $acta->update(['xlsx_draft_path' => $path]);

        if ($openEditor) {
            return redirect()->route('actas.show', $acta)->with('info', 'Se generÃ³ un borrador Word. La ediciÃ³n en lÃ­nea aplica para plantillas Excel.');
        }

        return redirect()->route('actas.show', $acta)->with('success', 'Documento Word generado correctamente.');
    }

    private function replaceDocxSection($section, array $replacements, $assets): void
    {
        foreach ($section->getElements() as $element) {
            if ($element instanceof \PhpOffice\PhpWord\Element\Table) {
                foreach ($element->getRows() as $rowIdx => $row) {
                    $isAssetRow = false;
                    // Detectar si la fila tiene marcadores iterables
                    foreach ($row->getCells() as $cell) {
                        foreach ($cell->getElements() as $par) {
                            $text = $this->docxElementText($par);
                            foreach (\App\Models\ActaExcelTemplate::KNOWN_FIELDS as $key => $info) {
                                if (($info['iterable'] ?? false) && str_contains($text, '{{' . $key . '}}')) {
                                    $isAssetRow = true;
                                    break 3;
                                }
                            }
                        }
                    }

                    if ($isAssetRow) {
                        // Llenar la primera fila con activo 0, y simplemente reemplazar
                        $firstAsset = $assets->first();
                        if ($firstAsset) {
                            $assetRepl = [];
                            foreach (\App\Models\ActaExcelTemplate::KNOWN_FIELDS as $key => $info) {
                                if ($info['iterable'] ?? false) {
                                    $assetRepl['{{' . $key . '}}'] = $this->resolveIterableValue($key, $firstAsset);
                                }
                            }
                            $this->replaceDocxRow($row, array_merge($replacements, $assetRepl));
                        }
                    } else {
                        $this->replaceDocxRow($row, $replacements);
                    }
                }
            } elseif ($element instanceof \PhpOffice\PhpWord\Element\TextRun ||
                      $element instanceof \PhpOffice\PhpWord\Element\Paragraph) {
                $this->replaceDocxParagraph($element, $replacements);
            }
        }
    }

    private function replaceDocxRow($row, array $replacements): void
    {
        foreach ($row->getCells() as $cell) {
            foreach ($cell->getElements() as $par) {
                $this->replaceDocxParagraph($par, $replacements);
            }
        }
    }

    private function replaceDocxParagraph($element, array $replacements): void
    {
        if (!method_exists($element, 'getElements')) {
            return;
        }
        foreach ($element->getElements() as $child) {
            if ($child instanceof \PhpOffice\PhpWord\Element\Text) {
                $text    = $child->getText();
                $newText = strtr($text, $replacements);
                if ($newText !== $text) {
                    $child->setText($newText);
                }
            }
        }
    }

    private function docxElementText($element): string
    {
        $text = '';
        if (!method_exists($element, 'getElements')) {
            return $text;
        }
        foreach ($element->getElements() as $child) {
            if ($child instanceof \PhpOffice\PhpWord\Element\Text) {
                $text .= $child->getText();
            }
        }
        return $text;
    }

    public function downloadExcelDraft(Acta $acta)
    {
        if (!$acta->xlsx_draft_path || !Storage::exists($acta->xlsx_draft_path)) {
            return back()->with('error', 'No hay Excel borrador generado para esta acta.');
        }

        return response()->download(
            Storage::disk(config('filesystems.default'))->path($acta->xlsx_draft_path),
            basename($acta->xlsx_draft_path)
        );
    }

    public function editExcelDraft(Acta $acta)
    {
        // SOLUCIÃ“N DEFINITIVA: Siempre redirigir a OnlyOffice para ver el Excel REAL con formato
        Log::info('editExcelDraft: Redirigiendo a OnlyOffice (Excel real)', ['acta_id' => $acta->id]);
        
        if (!$acta->xlsx_draft_path || !Storage::exists($acta->xlsx_draft_path)) {
            return redirect()
                ->route('actas.show', $acta)
                ->with('error', 'Primero genere el Excel borrador para editarlo.');
        }
        
        // Redirigir directamente a OnlyOffice (archivo real, no reconstrucciÃ³n HTML)
        return redirect()->route('actas.excel.onlyoffice', $acta);
    }

    public function updateExcelDraftInline(Request $request, Acta $acta)
    {
        if (in_array($acta->status, [Acta::STATUS_COMPLETADA, Acta::STATUS_ANULADA], true)) {
            return back()->with('error', 'No se puede editar el Excel de un acta completada o anulada.');
        }

        if (!$acta->xlsx_draft_path || !Storage::exists($acta->xlsx_draft_path)) {
            return back()->with('error', 'No existe Excel borrador para editar.');
        }

        $request->validate([
            'cells' => 'required|array',
        ]);

        $cells = $request->input('cells', []);
        $path = Storage::disk(config('filesystems.default'))->path($acta->xlsx_draft_path);
        $spreadsheet = SafeXlsxReader::load($path);
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($cells as $coord => $value) {
            if (!is_string($coord) || !preg_match('/^[A-Z]{1,3}[1-9][0-9]{0,4}$/', $coord)) {
                continue;
            }

            $sheet->setCellValue($coord, (string) $value);
        }

        $tmp = tempnam(sys_get_temp_dir(), 'acta_xlsx_edit_');
        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save($tmp);
        Storage::put($acta->xlsx_draft_path, file_get_contents($tmp));
        @unlink($tmp);

        // Si habÃ­a final/PDF previo, invalidarlo para forzar regeneraciÃ³n con los nuevos cambios.
        $this->deleteStoredFilePaths([$acta->xlsx_final_path, $acta->pdf_path]);
        $acta->update([
            'xlsx_final_path' => null,
            'pdf_path'        => null,
        ]);

        return redirect()
            ->route('actas.excel.draft.edit', $acta)
            ->with('success', 'Cambios guardados en el Excel borrador.');
    }

    /**
     * Subida manual de archivo XLSX/DOCX editado localmente (fallback cuando
     * OnlyOffice no puede comunicarse con el servidor).
     */
    public function uploadDraftFile(Request $request, Acta $acta)
    {
        if (in_array($acta->status, [Acta::STATUS_COMPLETADA, Acta::STATUS_ANULADA], true)) {
            return response()->json(['success' => false, 'message' => 'No se puede editar un acta completada o anulada.'], 422);
        }

        $request->validate([
            'draft_file' => ['required', 'file', 'mimes:xlsx,docx,ods', 'max:20480', new SafeOfficeFile()],
        ]);

        $file     = $request->file('draft_file');
        $ext      = strtolower($file->getClientOriginalExtension() ?: 'xlsx');
        $filename = $acta->acta_number . '-draft.' . $ext;
        $path     = 'actas/excel-drafts/' . $filename;

        $this->deleteStoredFilePaths([$acta->xlsx_final_path, $acta->pdf_path]);
        Storage::put($path, file_get_contents($file->getRealPath()));

        $acta->update([
            'xlsx_draft_path' => $path,
            'xlsx_final_path' => null,
            'pdf_path'        => null,
        ]);

        return response()->json([
            'success'  => true,
            'message'  => 'Archivo subido correctamente.',
            'saved_at' => now()->format('H:i:s'),
        ]);
    }

    public function uploadExcelFinal(Request $request, Acta $acta)
    {
        if (in_array($acta->status, [Acta::STATUS_COMPLETADA, Acta::STATUS_ANULADA], true)) {
            return back()->with('error', 'No se puede reemplazar el Excel de un acta completada o anulada.');
        }

        $request->validate([
            'excel_final' => ['required', 'file', 'mimes:xlsx', 'max:10240', new SafeOfficeFile()],
        ]);

        $this->deleteStoredFilePaths([$acta->xlsx_final_path, $acta->pdf_path]);

        $filename = $acta->acta_number . '-final.xlsx';
        $path = $request->file('excel_final')->storeAs('actas/excel-final', $filename);

        $acta->update([
            'xlsx_final_path' => $path,
            'pdf_path'        => null,
        ]);

        return redirect()
            ->route('actas.show', $acta)
            ->with('success', 'Excel final subido correctamente.');
    }

    public function downloadExcelFinal(Acta $acta)
    {
        if (!$acta->xlsx_final_path || !Storage::exists($acta->xlsx_final_path)) {
            return back()->with('error', 'No hay Excel final subido para esta acta.');
        }

        return response()->download(
            Storage::disk(config('filesystems.default'))->path($acta->xlsx_final_path),
            basename($acta->xlsx_final_path)
        );
    }


    private function fillXlsxByLabelHeuristics($sheet, array $allValues, $assets): void
    {
        $maxRow      = (int) $sheet->getHighestRow();
        $maxColIndex = Coordinate::columnIndexFromString($sheet->getHighestColumn());

        // 1) Cabecera: buscar etiquetas visibles y escribir el dato a la derecha.
        for ($row = 1; $row <= $maxRow; $row++) {
            for ($col = 1; $col <= $maxColIndex; $col++) {
                $raw = trim((string) ($sheet->getCell(Coordinate::stringFromColumnIndex($col) . $row)->getValue() ?? ''));
                if ($raw === '' || strlen($raw) > 70) {
                    continue;
                }

                $label = $this->normalizeTemplateLabel($raw);
                $value = null;

                if (str_contains($label, 'nombre completo') && str_contains($label, 'recibe')) {
                    $value = $allValues['recipient_name'] ?? null;
                } elseif (str_contains($label, 'nombre completo') && str_contains($label, 'entrega')) {
                    $value = $allValues['responsible_name'] ?? null;
                } elseif (str_contains($label, 'nombre completo')) {
                    $value = $allValues['collaborator_name'] ?? null;
                } elseif (str_contains($label, 'documento')) {
                    $value = $allValues['collaborator_document'] ?? null;
                } elseif (str_contains($label, 'correo')) {
                    $value = $allValues['collaborator_email'] ?? null;
                } elseif (str_contains($label, 'usuario dominio') || str_contains($label, 'usuario - dominio')) {
                    $value = $allValues['user_domain'] ?? null;
                } elseif ($label === 'area' || str_contains($label, ' area')) {
                    $value = $allValues['area_name'] ?? null;
                } elseif (str_contains($label, 'cargo')) {
                    $value = $allValues['collaborator_position'] ?? null;
                } elseif (str_contains($label, 'ciudad')) {
                    $value = $allValues['city_name'] ?? null;
                } elseif (str_contains($label, 'sucursal') || str_contains($label, 'sede')) {
                    $value = $allValues['branch_name'] ?? null;
                } elseif (str_starts_with($label, 'fecha')) {
                    $value = $allValues['delivery_date'] ?? null;
                }

                if ($value !== null && $value !== '') {
                    $this->writeValueToRightEmptyCellPreservingFormat($sheet, $row, $col, (string) $value, $maxColIndex);
                }
            }
        }

        // 2) Tabla de activos: detectar encabezados y llenar filas.
        $headerAliases = [
            'asset_type'        => ['descripcion', 'tipo'],
            'asset_brand_model' => ['marca y modelo', 'marca modelo'],
            'asset_serial'      => ['serial', 'serie'],
            'asset_hostname'    => ['nombre de equipo', 'nombre del equipo', 'nombre equipo'],
            'fixed_asset_code'  => ['activo fijo', 'placa'],
            'asset_status'      => ['estado'],
        ];

        $headerRow = null;
        $colMap    = [];
        for ($row = 1; $row <= $maxRow; $row++) {
            $rowMap = [];
            for ($col = 1; $col <= $maxColIndex; $col++) {
                $label = $this->normalizeTemplateLabel((string) ($sheet->getCell(Coordinate::stringFromColumnIndex($col) . $row)->getValue() ?? ''));
                if ($label === '') {
                    continue;
                }
                foreach ($headerAliases as $field => $aliases) {
                    foreach ($aliases as $alias) {
                        if ($label === $alias || str_contains($label, $alias)) {
                            $rowMap[$col] = $field;
                            break 2;
                        }
                    }
                }
            }

            $fieldsFound = array_values(array_unique(array_values($rowMap)));
            if (count($fieldsFound) >= 3 && in_array('asset_serial', $fieldsFound, true)) {
                $headerRow = $row;
                $colMap    = $rowMap;
                break;
            }
        }

        if ($headerRow !== null && !empty($colMap)) {
            foreach ($assets as $idx => $assignmentAsset) {
                $targetRow = $headerRow + 1 + $idx;
                foreach ($colMap as $col => $fieldKey) {
                    $coordinate = Coordinate::stringFromColumnIndex((int) $col) . $targetRow;
                    $value      = $this->resolveIterableValue($fieldKey, $assignmentAsset);
                    if ($value === '') {
                        continue;
                    }
                    $existing = trim((string) ($sheet->getCell($coordinate)->getValue() ?? ''));
                    if ($existing === '') {
                        // PRESERVAR FORMATO: usar setCellValueExplicit en lugar de setCellValue
                        $sheet->getCell($coordinate)->setValueExplicit($value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    }
                }
            }
        }
    }

    private function writeValueToRightEmptyCellPreservingFormat($sheet, int $row, int $labelCol, string $value, int $maxColIndex): void
    {
        for ($col = $labelCol + 1; $col <= $maxColIndex; $col++) {
            $coord = Coordinate::stringFromColumnIndex($col) . $row;
            $current = trim((string) ($sheet->getCell($coord)->getValue() ?? ''));
            if ($current !== '') {
                continue;
            }
            // PRESERVAR FORMATO: usar setValueExplicit
            $sheet->getCell($coord)->setValueExplicit($value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            return;
        }
    }

    private function writeValueToRightEmptyCell($sheet, int $row, int $labelCol, string $value, int $maxColIndex): void
    {
        // MÃ©todo legacy - ahora delega al nuevo que preserva formato
        $this->writeValueToRightEmptyCellPreservingFormat($sheet, $row, $labelCol, $value, $maxColIndex);
    }

    private function normalizeTemplateLabel(string $text): string
    {
        $normalized = strtolower(trim($text));
        $normalized = str_replace(
            ['Ã¡', 'Ã©', 'Ã­', 'Ã³', 'Ãº', 'Ã±', 'Ã', 'Ã‰', 'Ã', 'Ã“', 'Ãš', 'Ã‘'],
            ['a', 'e', 'i', 'o', 'u', 'n', 'a', 'e', 'i', 'o', 'u', 'n'],
            $normalized
        );
        $normalized = preg_replace('/[^a-z0-9]+/i', ' ', $normalized) ?? '';
        return trim(preg_replace('/\s+/', ' ', $normalized) ?? '');
    }

    /**
     * Token HMAC estable para autenticar peticiones de OnlyOffice al servidor.
     * No expira â€” es determinista por acta. Funciona con cualquier dominio/host.
     */
    private function actaService(): ActaService
    {
        return app(ActaService::class);
    }

    private function generateOoToken(int $actaId): string
    {
        return $this->actaService()->generateOoToken($actaId);
    }

    /**
     * Sprint 1: verifica un JWT HS256 emitido por ONLYOFFICE.
     * Devuelve true si la firma es vÃ¡lida y el exp (si existe) no expirÃ³.
     *
     * Delegado a ActaService â€” comportamiento idÃ©ntico.
     */
    private function verifyOnlyOfficeJwt(string $jwt, string $secret): bool
    {
        return $this->actaService()->verifyOnlyOfficeJwt($jwt, $secret);
    }

    private function encodeOnlyOfficeJwt(array $payload, string $secret): string
    {
        return $this->actaService()->encodeOnlyOfficeJwt($payload, $secret);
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

    private function resolveIterableValue(string $key, $assignmentAsset): string
    {
        $asset = $assignmentAsset->asset;
        return match ($key) {
            'asset_internal_code', 'asset_code'
                                    => (string) ($asset?->internal_code ?? ''),
            'asset_category_col'    => (string) ($asset?->type?->category ?? ''),
            'asset_category'        => (string) ($asset?->type?->category ?? ''),
            'asset_type'            => (string) ($asset?->type?->name ?? ''),
            'asset_brand'           => (string) ($asset?->brand ?? ''),
            'asset_model'           => (string) ($asset?->model ?? ''),
            'asset_brand_model'     => trim(($asset?->brand ?? '') . ' ' . ($asset?->model ?? '')),
            'asset_serial'          => (string) ($asset?->serial ?? ''),
            'asset_hostname'        => (string) ($asset?->hostname ?? ''),
            'asset_domain_user'     => (string) ($asset?->domain_user ?? ''),
            'asset_tag', 'inventory_tag'
                                    => (string) ($asset?->asset_tag ?? ''),
            'fixed_asset_code'      => (string) ($asset?->fixed_asset_code ?? ''),
            'asset_status'          => (string) ($asset?->status?->name ?? ''),
            'asset_quantity'        => '1',
            default                 => '',
        };
    }

    private function resolveBaseFieldValue(Acta $acta, string $key): string
    {
        $acta->loadMissing([
            'assignment.collaborator',
            'assignment.area',
            'loan.collaborator',
            'generatedBy',
        ]);

        // Actas de prÃ©stamo no tienen assignment â€” resolver desde loan
        $collaborator  = $acta->assignment?->collaborator ?? $acta->loan?->collaborator;
        $recipientName = $collaborator?->full_name
            ?? ($acta->assignment?->area ? ('Ãrea: ' . $acta->assignment->area->name) : 'â€”');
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

    private function deleteStoredFilePaths(array $paths): void
    {
        foreach (array_filter(array_unique($paths)) as $path) {
            if (Storage::exists($path)) {
                Storage::delete($path);
            }
        }
    }


    /*
    |--------------------------------------------------------------------------
    | ENVIAR PARA FIRMA
    |--------------------------------------------------------------------------
    */

    /**
     * EnvÃ­a el email de firma al colaborador (y opcionalmente al responsable)
     */
    public function send(Request $request, Acta $acta)
    {
        if ($acta->status === Acta::STATUS_ANULADA) {
            return back()->with('error', 'No se puede enviar un acta anulada.');
        }

        // Requerimos PDF final para adjuntar
        if (!$acta->pdf_path || !Storage::exists($acta->pdf_path)) {
            return back()->with('error', 'Primero genera el PDF final para poder enviarlo por correo.');
        }

        // Validar emails ingresados
        $request->validate([
            'emails'   => ['required', 'array'],
            'emails.*' => ['required', 'email'],
            'third_email' => ['nullable', 'email'],
        ], [
            'emails.*.required' => 'Todos los correos son obligatorios.',
            'emails.*.email'    => 'Ingresa un correo vÃ¡lido.',
        ]);

        $customEmails = $request->input('emails', []);
        $thirdEmail   = $request->input('third_email');

        $recipients = [];
        foreach ($acta->signatures as $signature) {
            if ($signature->isSigned()) continue;

            // Usar el email del formulario si fue enviado para este firmante
            $email = $customEmails[$signature->id] ?? $signature->signer_email;

            if (!$email) continue;

            // Actualizar el email en la firma si fue cambiado
            if ($email !== $signature->signer_email) {
                $signature->update(['signer_email' => $email]);
            }

            $recipients[] = $email;
        }

        if ($thirdEmail) {
            $recipients[] = $thirdEmail;
        }

        $recipients = array_values(array_unique(array_filter($recipients)));
        if (empty($recipients)) {
            return back()->with('error', 'No hay correos destino para enviar.');
        }

        $pdfAbsolutePath = Storage::disk(config('filesystems.default'))->path($acta->pdf_path);
        Mail::to($recipients)->send(new ActaPdfFinalMail($acta, $pdfAbsolutePath));

        $acta->update([
            'status'  => Acta::STATUS_ENVIADA,
            'sent_at' => now(),
        ]);

        // Despachar evento de cambio de estado
        event(new ActaStatusChanged($acta, Acta::STATUS_ENVIADA, auth()->id()));

        return back()->with('success', 'Acta enviada por correo con el PDF adjunto.');
    }

    /*
    |--------------------------------------------------------------------------
    | FIRMA â€” extraÃ­da a App\Http\Controllers\Acta\ActaSignController
    |--------------------------------------------------------------------------
    | Los mÃ©todos signPage, submitSign y signInternal viven ahora en
    | ActaSignController. Las rutas en routes/web.php apuntan directamente a
    | dicho controlador.
    */

    /*
    |--------------------------------------------------------------------------
    | PDF
    |--------------------------------------------------------------------------
    */

    /**
     * Descarga el PDF en formato AXVOS (estÃ¡ndar del sistema)
     * Este mÃ©todo SIEMPRE usa el formato AXVOS, independientemente de plantillas
     */
    public function downloadPdf(Acta $acta)
    {
        Log::info('downloadPdf: Generando PDF AXVOS', ['acta_id' => $acta->id]);
        return $this->downloadInternalPdf($acta);
    }

    /**
     * Descarga el PDF generado desde la plantilla de empresa.
     */
    public function downloadTemplatePdf(Acta $acta)
    {
        if (!$acta->pdf_path || !Storage::exists($acta->pdf_path)) {
            return back()->with('error', 'TodavÃ­a no se ha generado el PDF con plantilla.');
        }

        return response()->download(
            Storage::disk(config('filesystems.default'))->path($acta->pdf_path),
            basename($acta->pdf_path)
        );
    }

    /**
     * Vista previa del PDF en formato AXVOS (estÃ¡ndar del sistema)
     * Este mÃ©todo SIEMPRE usa el formato AXVOS, independientemente de plantillas
     */
    public function previewPdf(Acta $acta)
    {
        Log::info('previewPdf: Generando vista previa AXVOS', ['acta_id' => $acta->id]);
        return $this->previewInternalPdf($acta);
    }

    /**
     * Vista previa en el navegador del PDF generado desde plantilla empresa.
     */
    public function previewTemplatePdf(Acta $acta)
    {
        if (!$acta->pdf_path || !Storage::exists($acta->pdf_path)) {
            return back()->with('error', 'TodavÃ­a no se ha generado el PDF con plantilla.');
        }

        return response()->file(
            Storage::disk(config('filesystems.default'))->path($acta->pdf_path)
        );
    }

    /**
     * Alias legacy (ruta pdf.final.generate) â€” delega en generatePdfFromTemplate.
     */
    public function generatePdfFinal(Request $request, Acta $acta)
    {
        return $this->generatePdfFromTemplate($request, $acta);
    }

    /**
     * Genera el PDF desde la plantilla xlsx de la empresa.
     * Estrategia 1 (preferida): LibreOffice headless â€” fidelidad mÃ¡xima.
     * Estrategia 2 (fallback):  HTML â†’ Laravel DomPDF â€” sin dependencias externas,
     *                           escala el ancho proporcionalmente para que quepa en 1 pÃ¡gina.
     */
    public function generatePdfFromTemplate(Request $request, Acta $acta)
    {
        $result = $this->ensureTemplatePdfGenerated($acta, true);

        if (!$result['ok']) {
            return redirect()->route('actas.show', $acta)
                ->with('error', $result['message']);
        }

        return redirect()->route('actas.show', $acta)
            ->with('success', 'PDF con plantilla generado correctamente.');
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS PRIVADOS
    |--------------------------------------------------------------------------
    */

    /**
     * Ubica las imÃ¡genes de firma en las celdas "Firma:" de la plantilla.
     *
     * Reglas de matching:
     *  - Busca todas las celdas cuyo texto contenga la palabra "firma" (sin importar
     *    mayÃºsculas ni contenido adicional como "Firma:", "Firma del colaborador", etc.).
     *  - Ordena las celdas encontradas de izquierda a derecha, de arriba a abajo.
     *  - Asocia firma[0] â†’ celda[0], firma[1] â†’ celda[1], etc. (orden de apariciÃ³n).
     *  - Coloca la imagen en la MISMA celda donde estÃ¡ el texto "Firma:" (sobreescribiendo
     *    el label con la imagen), o en la celda de la fila siguiente si la celda siguiente
     *    estÃ¡ vacÃ­a (comportamiento natural de las plantillas de RRHH/TI).
     *  - Si la plantilla no tiene ninguna celda "Firma", agrega las firmas al final.
     *
     * @param  \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet
     * @param  Acta   $acta        Acta con 'signatures' ya cargadas
     * @param  array &$tmpFiles    Archivos PNG temporales creados (caller debe unlink)
     */
    private function placeSignaturesInFirmaCells(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        Acta $acta,
        array &$tmpFiles = []
    ): void {
        Log::info('placeSignaturesInFirmaCells: INICIO', ['acta_id' => $acta->id]);
        
        $signed = $acta->signatures->filter(fn($s) => $s->isSigned())->values();
        if ($signed->isEmpty()) {
            Log::info('placeSignaturesInFirmaCells: NO HAY FIRMAS FIRMADAS', ['acta_id' => $acta->id]);
            return;
        }
        
        Log::info('placeSignaturesInFirmaCells: FIRMAS DISPONIBLES', ['acta_id' => $acta->id, 'count' => $signed->count()]);

        $signedByRole = [
            'collaborator' => $signed->first(fn($s) => $s->signer_role === 'collaborator'),
            'responsible'  => $signed->first(fn($s) => $s->signer_role === 'responsible'),
        ];
        $usedSignatureIds = [];

        // â”€â”€ Encontrar todas las celdas "Firma" â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $firmaCells = [];
        Log::info('placeSignaturesInFirmaCells: INICIO BÃšSQUEDA DE CELDAS FIRMA', ['acta_id' => $acta->id]);
        foreach ($sheet->getRowIterator() as $row) {
            $iter = $row->getCellIterator();
            $iter->setIterateOnlyExistingCells(true);
            foreach ($iter as $cell) {
                $val = trim((string) ($cell->getValue() ?? ''));
                // Log TODAS las celdas que contengan "firma" o corchetes
                if ($val !== '' && (preg_match('/firma/i', $val) || str_contains($val, '{'))) {
                    Log::info('placeSignaturesInFirmaCells: CELDA CANDIDATA', [
                        'acta_id' => $acta->id,
                        'coordinate' => $cell->getCoordinate(),
                        'value' => $val,
                        'value_hex' => bin2hex($val),
                        'length' => strlen($val),
                        'has_recipient' => str_contains($val, 'recipient_firma'),
                        'has_responsible' => str_contains($val, 'responsible_firma'),
                    ]);
                }
                if ($val !== '' && preg_match('/firma/i', $val)) {
                    // Guardar Ã­ndice numÃ©rico de columna para ordenar correctamente
                    $firmaCells[] = [
                        'colIdx' => Coordinate::columnIndexFromString($cell->getColumn()),
                        'col'    => $cell->getColumn(),
                        'row'    => $cell->getRow(),
                        'role'   => $this->detectSignatureRoleFromMarker($val) ?: $this->detectFirmaCellRoleHint(
                            $sheet,
                            Coordinate::columnIndexFromString($cell->getColumn()),
                            (int) $cell->getRow()
                        ),
                    ];
                }
            }
        }
        Log::info('placeSignaturesInFirmaCells: CELDAS FIRMA ENCONTRADAS', [
            'acta_id' => $acta->id,
            'count' => count($firmaCells),
            'cells' => $firmaCells,
        ]);

        // Ordenar: primero por fila, luego por columna (izqâ†’der, arribaâ†’abajo)
        usort($firmaCells, fn($a, $b) => $a['row'] <=> $b['row'] ?: $a['colIdx'] <=> $b['colIdx']);

        if (empty($firmaCells)) {
            // Plantilla sin celdas "Firma" â†’ agregar secciÃ³n al final
            $this->appendSignaturesAtBottom($sheet, $acta, $tmpFiles);
            return;
        }

        // â”€â”€ Colocar cada firma en su celda â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        Log::info('placeSignaturesInFirmaCells: PROCESANDO CELDAS', ['acta_id' => $acta->id, 'total' => count($firmaCells)]);
        foreach ($firmaCells as $index => $coord) {
            $cellCoordinate = $coord['col'] . $coord['row'];
            $cell = $sheet->getCell($cellCoordinate);
            $cellValue = $cell->getValue() ?? '';
            
            Log::info('placeSignaturesInFirmaCells: PROCESANDO CELDA', [
                'acta_id' => $acta->id,
                'index' => $index,
                'coordinate' => $cellCoordinate,
                'original_value' => $cellValue,
                'role_hint' => $coord['role'],
            ]);
            
            /** @var \App\Models\ActaSignature|null $sig */
            $sig = null;

            $roleHint = $coord['role'] ?? null;
            if ($roleHint && isset($signedByRole[$roleHint]) && $signedByRole[$roleHint]) {
                $candidate = $signedByRole[$roleHint];
                if (!in_array($candidate->id, $usedSignatureIds, true)) {
                    $sig = $candidate;
                }
            }

            if (!$sig) {
                $sig = $signed->first(fn($s) => !in_array($s->id, $usedSignatureIds, true));
            }
            
            Log::info('placeSignaturesInFirmaCells: FIRMA SELECCIONADA', [
                'acta_id' => $acta->id,
                'coordinate' => $cellCoordinate,
                'has_sig' => $sig !== null,
                'sig_id' => $sig?->id,
                'has_signature_data' => $sig ? !empty($sig->signature_data) : false,
            ]);
            
            if (!$sig || !$sig->signature_data) {
                // Reemplazar solo el marcador, dejar el resto del texto (ej: "Firma:")
                $originalVal = $cell->getValue() ?? '';
                $cleanedVal = preg_replace('/\{+\s*(recipient_firma|responsible_firma)\s*\}+/i', '', (string) $originalVal);
                $sheet->setCellValue($cellCoordinate, $cleanedVal);
                Log::info('placeSignaturesInFirmaCells: MARCADOR LIMPIADO (sin firma)', [
                    'acta_id' => $acta->id,
                    'coordinate' => $cellCoordinate,
                    'original' => $originalVal,
                    'cleaned' => $cleanedVal,
                ]);
                continue;
            }

            $usedSignatureIds[] = $sig->id;

            $data = (string) $sig->signature_data;
            if (!preg_match('/^data:image\/(png|jpeg|jpg);base64,/i', $data, $fm)) {
                // Reemplazar solo el marcador si la firma no es vÃ¡lida
                $originalVal = $sheet->getCell($coord['col'] . $coord['row'])->getValue() ?? '';
                $cleanedVal = preg_replace('/\{+\s*(recipient_firma|responsible_firma)\s*\}+/i', '', (string) $originalVal);
                $sheet->setCellValue($coord['col'] . $coord['row'], $cleanedVal);
                continue;
            }

            $ext  = strtolower($fm[1]) === 'png' ? 'png' : 'jpg';
            $bin  = base64_decode(explode(',', $data, 2)[1] ?? '');
            $file = tempnam(sys_get_temp_dir(), 'sig_') . '.' . $ext;
            file_put_contents($file, $bin);
            $tmpFiles[] = $file;

            // Determinar fila destino:
            // Si la celda inmediatamente debajo estÃ¡ vacÃ­a, colocar ahÃ­ la imagen.
            // Si no, colocarla en la misma celda del label (con offset).
            $targetRow = $coord['row'];
            $belowVal  = trim((string) ($sheet->getCell($coord['col'] . ($coord['row'] + 1))->getValue() ?? ''));
            if ($belowVal === '') {
                $targetRow = $coord['row'] + 1;
            }

            // Calcular altura de la imagen segÃºn la altura de la fila destino
            $rowH = $sheet->getRowDimension($targetRow)->getRowHeight();
            // getRowHeight() devuelve -1 si usa la altura por defecto (~15 pt â‰ˆ 20 px)
            $imgH = $rowH > 5 ? (int) min(60, $rowH * 1.2) : 45;

            // Obtener dimensiones de la imagen
            [$imgW, $imgH] = getimagesize($file);
            
            Log::info('placeSignaturesInFirmaCells: INSERTANDO IMAGEN', [
                'acta_id' => $acta->id,
                'coordinate' => $coord['col'] . $coord['row'],
                'image_file' => $file,
                'image_exists' => file_exists($file),
                'image_size' => filesize($file),
                'image_dimensions' => [$imgW, $imgH],
                'signature_id' => $sig->id,
            ]);
            
            $drawing = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
            $drawing->setName('Firma_' . $sig->id);
            $drawing->setDescription('Firma de ' . $sig->signer_role);
            $drawing->setPath($file);
            $drawing->setCoordinates($coord['col'] . $coord['row']);
            $drawing->setOffsetX(4);
            $drawing->setOffsetY(2);
            
            // Ajustar tamaÃ±o si es muy grande
            $maxW = 120;
            $maxH = 60;
            if ($imgW > $maxW || $imgH > $maxH) {
                $scale = min($maxW / $imgW, $maxH / $imgH);
                $drawing->setWidth($imgW * $scale);
                $drawing->setHeight($imgH * $scale);
                Log::info('placeSignaturesInFirmaCells: IMAGEN REDIMENSIONADA', [
                    'acta_id' => $acta->id,
                    'original_size' => [$imgW, $imgH],
                    'new_size' => [$imgW * $scale, $imgH * $scale],
                    'scale' => $scale,
                ]);
            }
            
            $drawing->setWorksheet($sheet);
            
            Log::info('placeSignaturesInFirmaCells: IMAGEN INSERTADA', [
                'acta_id' => $acta->id,
                'drawing_name' => $drawing->getName(),
                'drawing_coordinates' => $drawing->getCoordinates(),
                'drawing_path' => $drawing->getPath(),
                'drawing_offset' => [$drawing->getOffsetX(), $drawing->getOffsetY()],
            ]);

            // REEMPLAZAR SOLO EL MARCADOR en la celda original, dejar "Firma:"
            $originalVal = $sheet->getCell($coord['col'] . $coord['row'])->getValue() ?? '';
            $cleanedVal = preg_replace('/\{+\s*(recipient_firma|responsible_firma)\s*\}+/i', '', (string) $originalVal);
            
            // TEMPORAL: Usar carÃ¡cter visual en lugar de imagen para probar
            $signatureChar = $sig->signer_role === 'collaborator' ? 'â˜‘ï¸' : 'âœ…';
            $finalVal = trim($cleanedVal) . ' ' . $signatureChar;
            
            $sheet->setCellValue($coord['col'] . $coord['row'], $finalVal);
            
            Log::info('placeSignaturesInFirmaCells: MARCADOR REEMPLAZADO (con carÃ¡cter visual)', [
                'acta_id' => $acta->id,
                'coordinate' => $coord['col'] . $coord['row'],
                'original' => $originalVal,
                'cleaned' => $cleanedVal,
                'final' => $finalVal,
                'signature_char' => $signatureChar,
            ]);
        }
    }

    /**
     * Limpia cualquier marcador de firma restante en el Excel borrador.
     * Este mÃ©todo se ejecuta DESPUÃ‰S de placeSignaturesInFirmaCells como paso de seguridad.
     */
    private function cleanRemainingSignatureMarkers(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        Acta $acta
    ): void {
        $cleanedCount = 0;
        $cellsChecked = 0;
        
        Log::info('cleanRemainingSignatureMarkers: INICIANDO LIMPIEZA EXHAUSTIVA', ['acta_id' => $acta->id]);
        
        foreach ($sheet->getRowIterator() as $rowIndex => $row) {
            $cellIter = $row->getCellIterator();
            $cellIter->setIterateOnlyExistingCells(true);
            
            foreach ($cellIter as $cell) {
                $cellsChecked++;
                $val = (string) ($cell->getValue() ?? '');
                
                // Detectar cualquier variaciÃ³n de marcadores de firma
                // Incluyendo caso donde no hay espacios: {{recipient_firma}}
                $hasMarker = preg_match('/\{+\s*(recipient_firma|responsible_firma)\s*\}+/i', $val);
                
                if ($hasMarker || str_contains($val, '{{recipient_firma}}') || str_contains($val, '{{responsible_firma}}')) {
                    $originalVal = $val;
                    // Reemplazar SOLO el marcador, mantener el resto del texto
                    $cleanedVal = preg_replace('/\{+\s*(recipient_firma|responsible_firma)\s*\}+/i', '', $val);
                    $cell->setValue($cleanedVal);
                    $cleanedCount++;
                    
                    Log::info('cleanRemainingSignatureMarkers: Marcador limpiado', [
                        'acta_id' => $acta->id,
                        'coordinate' => $cell->getCoordinate(),
                        'original' => $originalVal,
                        'cleaned' => $cleanedVal,
                        'regex_matched' => $hasMarker,
                        'str_contains_recipient' => str_contains($val, '{{recipient_firma}}'),
                        'str_contains_responsible' => str_contains($val, '{{responsible_firma}}'),
                    ]);
                }
            }
        }
        
        Log::info('cleanRemainingSignatureMarkers: LIMPIEZA COMPLETADA', [
            'acta_id' => $acta->id,
            'cells_checked' => $cellsChecked,
            'markers_cleaned' => $cleanedCount,
        ]);
    }

    /**
     * Agrega una secciÃ³n FIRMAS al final de la hoja cuando la plantilla
     * no tiene celdas con el label "Firma:".
     */
    private function isSignaturePlaceholder(string $key): bool
    {
        return in_array(strtolower(trim($key)), ['recipient_firma', 'responsible_firma'], true);
    }

    private function detectSignatureRoleFromMarker(string $raw): ?string
    {
        $normalized = strtolower(trim($raw));
        if (str_contains($normalized, '{{recipient_firma}}')) {
            return 'collaborator';
        }
        if (str_contains($normalized, '{{responsible_firma}}')) {
            return 'responsible';
        }
        return null;
    }

    private function detectFirmaCellRoleHint(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        int $colIdx,
        int $row
    ): ?string {
        $maxColIndex = Coordinate::columnIndexFromString($sheet->getHighestColumn());
        $scanRowFrom = max(1, $row - 3);
        $scanRowTo   = max(1, $row);
        $scanColFrom = max(1, $colIdx - 5);
        $scanColTo   = min($maxColIndex, $colIdx + 5);

        $context = '';
        for ($r = $scanRowFrom; $r <= $scanRowTo; $r++) {
            for ($c = $scanColFrom; $c <= $scanColTo; $c++) {
                $coord = Coordinate::stringFromColumnIndex($c) . $r;
                $text = trim((string) ($sheet->getCell($coord)->getValue() ?? ''));
                if ($text === '') {
                    continue;
                }
                $context .= ' ' . $this->normalizeTemplateLabel($text);
            }
        }

        if ($context === '') {
            return null;
        }

        if (
            str_contains($context, 'recibe')
            || str_contains($context, 'recipient')
            || str_contains($context, 'receptor')
            || str_contains($context, 'colaborador')
        ) {
            return 'collaborator';
        }

        if (
            str_contains($context, 'entrega')
            || str_contains($context, 'responsable')
            || str_contains($context, 'administrador')
            || str_contains($context, 'gestor')
        ) {
            return 'responsible';
        }

        return null;
    }

    private function appendSignaturesAtBottom(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        Acta $acta,
        array &$tmpFiles = []
    ): void {
        $signed = $acta->signatures->filter(fn($s) => $s->isSigned())->values();
        if ($signed->isEmpty()) {
            return;
        }

        $startRow = $sheet->getHighestDataRow() + 3;
        $sheet->setCellValue('A' . $startRow, 'FIRMAS');
        $sheet->getStyle('A' . $startRow)->getFont()->setBold(true)->setSize(11);
        $startRow++;

        $colOffset = 1;
        foreach ($signed as $sig) {
            $col = Coordinate::stringFromColumnIndex($colOffset);
            $sheet->setCellValue($col . $startRow,       $sig->signer_name ?? '');
            $sheet->setCellValue($col . ($startRow + 1), $sig->role_label ?? '');
            $sheet->setCellValue($col . ($startRow + 2), 'Firmado: ' . ($sig->signed_at?->format('d/m/Y H:i') ?? ''));
            $sheet->getStyle($col . $startRow)->getFont()->setBold(true);

            if ($sig->signature_data && preg_match('/^data:image\/(png|jpeg);base64,/i', (string) $sig->signature_data)) {
                $bin  = base64_decode(explode(',', $sig->signature_data, 2)[1] ?? '');
                $file = tempnam(sys_get_temp_dir(), 'sig_') . '.png';
                file_put_contents($file, $bin);
                $tmpFiles[] = $file;

                $drawing = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
                $drawing->setPath($file)
                        ->setCoordinates($col . ($startRow + 3))
                        ->setWidth(155)->setHeight(50)
                        ->setOffsetX(4)->setOffsetY(2)
                        ->setWorksheet($sheet);
            }

            $sheet->getRowDimension($startRow + 3)->setRowHeight(38);
            $colOffset += 4;
        }
    }

    /**
     * Convierte un xlsx a PDF usando HTML â†’ DomPDF (fallback cuando LibreOffice no estÃ¡ disponible).
     *
     * Estrategia de firmas: El escritor Html de PhpSpreadsheet NO renderiza objetos Drawing.
     * Por eso inyectamos las firmas directamente en el HTML como etiquetas <img src="data:...">
     * reemplazando los marcadores {{recipient_firma}} / {{responsible_firma}} que se preservaron
     * en el xlsx_draft para este propÃ³sito.
     *
     * Escalado: Se detecta el ancho total de las columnas desde el CSS generado y se calcula
     * un factor de zoom que garantiza que todo el contenido quepa en la hoja Letter.
     */
    private function buildPdfFromXlsx(string $xlsxPath, Acta $acta): string
    {
        // 1. Cargar spreadsheet con SafeXlsxReader para manejar archivos de OnlyOffice
        try {
            $spreadsheet = SafeXlsxReader::load($xlsxPath);
        } catch (\Throwable $e) {
            Log::error('buildPdfFromXlsx: SafeXlsxReader failed', [
                'acta_id' => $acta->id,
                'error' => $e->getMessage(),
            ]);
            throw new \Exception('No se pudo leer el archivo Excel: ' . $e->getMessage());
        }
        $sheet       = $spreadsheet->getActiveSheet();
        $isLandscape = $sheet->getPageSetup()->getOrientation()
            === \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE;
        $orientation = $isLandscape ? 'landscape' : 'portrait';

        // 2. Generar HTML desde PhpSpreadsheet (no renderiza Drawing objects)
        $tmpHtml    = tempnam(sys_get_temp_dir(), 'acta_html_') . '.html';
        $htmlWriter = IOFactory::createWriter($spreadsheet, 'Html');
        $htmlWriter->setSheetIndex(0);
        $htmlWriter->save($tmpHtml);
        $html = (string) file_get_contents($tmpHtml);
        @unlink($tmpHtml);

        // 3. Reemplazar marcadores {{recipient_firma}} / {{responsible_firma}} por <img> base64
        //    El escritor HTML escapa los { } como entidades HTML en algunos contextos; probamos ambas.
        $acta->loadMissing('signatures');
        $sigByRole = [];
        foreach ($acta->signatures->filter(fn($s) => $s->isSigned()) as $sig) {
            $role = in_array($sig->signer_role, ['responsible', 'admin', 'gestor'], true)
                ? 'responsible'
                : 'collaborator';
            $sigByRole[$role] = $sig;
        }

        $firmaMap = [
            'recipient_firma'  => $sigByRole['collaborator'] ?? null,
            'responsible_firma' => $sigByRole['responsible']  ?? null,
        ];

        foreach ($firmaMap as $key => $sig) {
            if (!$sig || !$sig->signature_data) {
                continue;
            }
            if (!preg_match('/^data:image\/(png|jpeg|jpg);base64,/i', (string) $sig->signature_data)) {
                continue;
            }
            $imgTag      = '<img src="' . $sig->signature_data . '" '
                         . 'style="max-height:48px;max-width:140px;display:block;vertical-align:middle;">';
            $placeholder = '{{' . $key . '}}';
            // Reemplazar tanto la versiÃ³n literal como posibles versiones HTML-encoded
            $html = str_replace(htmlspecialchars($placeholder, ENT_QUOTES), $imgTag, $html);
            $html = str_replace($placeholder, $imgTag, $html);
        }

        // 4. Escalar columnas para que quepan en hoja Letter (ajuste proporcional)
        //    Letter sin mÃ¡rgenes de 0.8cm â‰ˆ 735 px portrait, 980 px landscape
        $availPx = $isLandscape ? 980 : 735;
        $totalPx = 0;
        if (preg_match_all('/\.column\w+\s*\{[^}]*?width\s*:\s*([\d.]+)\s*px/i', $html, $wm)) {
            foreach ($wm[1] as $w) {
                $totalPx += (float) $w;
            }
        }
        $zoom = ($totalPx > 10 && $totalPx > $availPx) ? ($availPx / $totalPx) : 1.0;

        if ($zoom < 0.99) {
            // Escalar width/height en CSS inline y en bloques <style>
            $html = preg_replace_callback('/\bwidth\s*:\s*([\d.]+)\s*px/i', function ($m) use ($zoom) {
                return 'width:' . round((float) $m[1] * $zoom, 1) . 'px';
            }, $html);
            $html = preg_replace_callback('/\bheight\s*:\s*([\d.]+)\s*px/i', function ($m) use ($zoom) {
                return 'height:' . round((float) $m[1] * $zoom, 1) . 'px';
            }, $html);
            // Escalar atributos HTML width="N" height="N"
            $html = preg_replace_callback('/\b(width|height)="(\d+)"/', function ($m) use ($zoom) {
                return $m[1] . '="' . max(1, (int) round((float) $m[2] * $zoom)) . '"';
            }, $html);
            // Escalar tamaÃ±os de fuente
            $html = preg_replace_callback('/\bfont-size\s*:\s*([\d.]+)\s*(pt|px)/i', function ($m) use ($zoom) {
                return 'font-size:' . round((float) $m[1] * $zoom, 1) . $m[2];
            }, $html);
        }

        // 5. Inyectar CSS de pÃ¡gina
        $pageCss = "@page { size: letter {$orientation}; margin: 0.8cm; }\n"
                 . "body  { margin: 0; padding: 0; }\n"
                 . "table { border-collapse: collapse !important; }\n"
                 . "img   { display: inline-block; }\n";

        if (stripos($html, '</style>') !== false) {
            $html = preg_replace('/<\/style>/i', $pageCss . '</style>', $html, 1);
        } else {
            $html = preg_replace('/<head>/i', "<head>\n<style>\n{$pageCss}</style>\n", $html, 1);
        }

        // 6. Renderizar con DomPDF â€” aumentar lÃ­mites para plantillas complejas
        $prevMemory    = ini_get('memory_limit');
        $prevTimeLimit = (int) ini_get('max_execution_time');
        ini_set('memory_limit', '512M');
        set_time_limit(120);

        try {
            $output = Pdf::loadHTML($html)->setPaper('letter', $orientation)->output();
        } finally {
            ini_set('memory_limit', $prevMemory);
            if ($prevTimeLimit > 0) {
                set_time_limit($prevTimeLimit);
            }
        }

        return $output;
    }
    
    /**
     * Genera un PDF fallback usando la vista AXVOS cuando el Excel no se puede procesar
     */
    private function generateFallbackPdf(Acta $acta): string
    {
        try {
            $acta->load([
                'assignment.collaborator',
                'assignment.area',
                'assignment.assignmentAssets.asset.type',
                'loan.asset.type',
                'loan.asset.branch',
                'loan.collaborator',
                'loan.destinationBranch',
                'generatedBy',
                'signatures',
            ]);

            Log::info('buildPdfFromXlsx: Using fallback PDF generation', ['acta_id' => $acta->id]);

            $pdf = Pdf::loadView('documents.actas.pdf', compact('acta'))
                ->setPaper('letter', 'portrait');

            return $pdf->output();
        } catch (\Throwable $e) {
            Log::error('generateFallbackPdf error', [
                'acta_id' => $acta->id,
                'error' => $e->getMessage(),
            ]);
            throw new \Exception('No se pudo generar el PDF. El archivo Excel estÃ¡ corrupto y el fallback tambiÃ©n fallÃ³.');
        }
    }

    /**
     * Limpia el HTML generado por PhpSpreadsheet para que DomPDF pueda procesarlo
     * sin errores de CSS.
     */
    private function cleanHtmlForDomPdf(string $html): string
    {
        // 1. Eliminar atributos style problemÃ¡ticos de las tablas/celdas
        // DomPDF tiene problemas con ciertos estilos inline complejos
        $html = preg_replace_callback('/<td([^>]*)style="([^"]*)"([^>]*)>/i', function($matches) {
            $attrs = $matches[1] . $matches[3];
            $style = $matches[2];
            
            // Solo mantener estilos simples que DomPDF soporta bien
            $allowed = [];
            if (preg_match('/border[^;]*/i', $style, $m)) $allowed[] = $m[0];
            if (preg_match('/background-color[^;]*/i', $style, $m)) $allowed[] = $m[0];
            if (preg_match('/text-align[^;]*/i', $style, $m)) $allowed[] = $m[0];
            if (preg_match('/font-weight[^;]*/i', $style, $m)) $allowed[] = $m[0];
            
            if (empty($allowed)) {
                return '<td' . $attrs . '>';
            }
            return '<td' . $attrs . ' style="' . implode('; ', $allowed) . ';">';
        }, $html);

        // 2. Eliminar comentarios CSS que pueden causar problemas
        $html = preg_replace('/\/\*.*?\*\//s', '', $html);

        // 3. Simplificar estilos de columna - mantener solo width
        $html = preg_replace_callback('/\.column\w+\s*\{([^}]+)\}/', function($matches) {
            $styles = $matches[1];
            if (preg_match('/width\s*:\s*([\d.]+)\s*px/i', $styles, $w)) {
                return '.column' . preg_replace('/.*?column(\w+).*/', '$1', $matches[0]) . ' { width: ' . $w[1] . 'px; }';
            }
            return $matches[0];
        }, $html);

        Log::info('cleanHtmlForDomPdf: HTML cleaned');
        
        return $html;
    }

    private function ensureTemplatePdfGenerated(Acta $acta, bool $forceRebuild = false): array
    {
        $xlsxPath = $acta->xlsx_draft_path ?: $acta->xlsx_final_path;
        
        Log::info('ensureTemplatePdfGenerated: === INICIO CONVERSIÃ“N PDF ===', [
            'acta_id' => $acta->id,
            'acta_number' => $acta->acta_number,
            'xlsx_path' => $xlsxPath,
            'force_rebuild' => $forceRebuild,
        ]);
        
        // 1. Validar que existe Excel
        if (!$xlsxPath || !Storage::exists($xlsxPath)) {
            Log::error('ensureTemplatePdfGenerated: No hay archivo Excel', [
                'acta_id' => $acta->id,
                'xlsx_path' => $xlsxPath,
            ]);
            return ['ok' => false, 'message' => 'No hay archivo Excel. Genera el Excel borrador primero.'];
        }
        
        // 2. Si ya existe PDF y no se fuerza rebuild, retornar existente
        if (!$forceRebuild && $acta->pdf_path && Storage::exists($acta->pdf_path)) {
            Log::info('ensureTemplatePdfGenerated: PDF ya existe, no se regenera', [
                'acta_id' => $acta->id, 
                'pdf_path' => $acta->pdf_path
            ]);
            return ['ok' => true, 'path' => $acta->pdf_path, 'strategy' => 'existing'];
        }
        
        // 3. LOGGING EXHAUSTIVO: Archivo origen
        $disk = Storage::disk(config('filesystems.default'));
        $inputFileOriginal = $disk->path($xlsxPath);
        $finalPath = 'actas/pdf-final/' . $acta->acta_number . '.pdf';
        $finalPathAbsolute = $disk->path($finalPath);
        
        Log::info('ensureTemplatePdfGenerated: ARCHIVO ORIGEN', [
            'acta_id' => $acta->id,
            'input_file_original' => $inputFileOriginal,
            'file_exists' => file_exists($inputFileOriginal),
            'file_size' => file_exists($inputFileOriginal) ? filesize($inputFileOriginal) : 0,
            'file_mtime' => file_exists($inputFileOriginal) ? date('Y-m-d H:i:s', filemtime($inputFileOriginal)) : null,
            'output_path' => $finalPath,
            'output_absolute' => $finalPathAbsolute,
        ]);
        
        Storage::makeDirectory('actas/pdf-final');
        
        // 4. Invalidar PDF anterior en DB antes de generar
        $oldPdfPath = $acta->pdf_path;
        $acta->update(['pdf_path' => null]);
        if ($oldPdfPath && Storage::exists($oldPdfPath)) {
            Storage::delete($oldPdfPath);
            Log::info('ensureTemplatePdfGenerated: PDF anterior eliminado', ['old_path' => $oldPdfPath]);
        }
        
        // 5. COPIA TEMPORAL SEGURA - Evitar problemas de Windows
        $safeTmpDir = storage_path('app/private/actas/tmp-convert');
        if (!is_dir($safeTmpDir)) {
            mkdir($safeTmpDir, 0755, true);
        }
        
        // Nombre simple sin caracteres especiales: acta_{id}_{timestamp}.xlsx
        $safeFileName = 'acta_' . $acta->id . '_' . time() . '.xlsx';
        $safeInputFile = $safeTmpDir . DIRECTORY_SEPARATOR . $safeFileName;
        
        Log::info('ensureTemplatePdfGenerated: COPIA TEMPORAL', [
            'acta_id' => $acta->id,
            'safe_tmp_dir' => $safeTmpDir,
            'safe_file_name' => $safeFileName,
            'safe_input_file' => $safeInputFile,
        ]);
        
        // Copiar archivo a ubicaciÃ³n segura
        if (!copy($inputFileOriginal, $safeInputFile)) {
            Log::error('ensureTemplatePdfGenerated: Error copiando a temporal seguro', [
                'acta_id' => $acta->id,
                'from' => $inputFileOriginal,
                'to' => $safeInputFile,
            ]);
            return ['ok' => false, 'message' => 'Error preparando archivo para conversiÃ³n.'];
        }
        
        Log::info('ensureTemplatePdfGenerated: Archivo copiado a temporal seguro', [
            'acta_id' => $acta->id,
            'safe_file' => $safeInputFile,
            'original_size' => filesize($inputFileOriginal),
            'copied_size' => filesize($safeInputFile),
            'sizes_match' => filesize($inputFileOriginal) === filesize($safeInputFile),
        ]);
        
        // 6a. PRE-PROCESAR checkboxes: inyectar Unicode â˜‘/â˜ en las celdas de controles de formulario
        // Solo modifica la copia temporal (safeInputFile), nunca el draft original.
        $this->preprocessXlsxFormControls($safeInputFile);

        // 6b. Calcular posiciones de firma leyendo el Excel ORIGINAL en modo solo-lectura (sin rescribir)
        $signaturePositions = $this->calculateSignaturePositionsFromXlsx($inputFileOriginal, $acta);

        $libreOfficeResult = $this->generatePdfWithLibreOffice($acta, $safeInputFile, $finalPath, $finalPathAbsolute);

        if (!$libreOfficeResult['ok']) {
            return $libreOfficeResult;
        }

        // 7. INSERTAR FIRMAS EN PDF USANDO FPDI con coordenadas calculadas desde el Excel
        Log::info('ensureTemplatePdfGenerated: INICIANDO INSERCIÃ“N DE FIRMAS EN PDF', ['acta_id' => $acta->id]);
        $signatureResult = $this->addSignaturesToPdf($acta, $finalPathAbsolute, $signaturePositions);

        if (!$signatureResult['ok']) {
            Log::warning('ensureTemplatePdfGenerated: No se pudieron insertar firmas en PDF', [
                'acta_id' => $acta->id,
                'error' => $signatureResult['message'] ?? 'Unknown error',
            ]);
            // Continuar sin firmas - el PDF ya es vÃ¡lido
        }

        return $libreOfficeResult;
    }

    /**
     * Generar PDF usando LibreOffice (preserva mejor el formato del Excel)
     * SIN fallback a DomPDF - si LibreOffice falla, retorna error claro.
     */
    private function generatePdfWithLibreOffice(Acta $acta, string $safeInputFile, string $finalPath, string $finalPathAbsolute): array
    {
        Log::info('=== LIBREOFFICE PDF CONVERSION START ===', [
            'acta_id' => $acta->id,
            'input_xlsx' => $safeInputFile,
            'output_pdf' => $finalPath,
        ]);
        
        $safeTmpDir = storage_path('app/private/actas/tmp-convert');
        $sofficePath = $this->locateLibreOfficeExecutable();
        
        // 1. Validar que LibreOffice existe
        if (!$sofficePath || !file_exists($sofficePath)) {
            Log::error('LibreOffice no encontrado', [
                'acta_id' => $acta->id,
                'expected_path' => $sofficePath,
            ]);
            @unlink($safeInputFile);
            return ['ok' => false, 'message' => 'LibreOffice no estÃ¡ instalado en el sistema.'];
        }
        
        Log::info('LibreOffice executable found', [
            'acta_id' => $acta->id,
            'soffice_path' => $sofficePath,
            'soffice_size' => filesize($sofficePath),
        ]);
        
        $expectedPdfName = pathinfo($safeInputFile, PATHINFO_FILENAME) . '.pdf';
        $expectedPdfPath = $safeTmpDir . DIRECTORY_SEPARATOR . $expectedPdfName;
        
        // 2. Crear archivo batch con rutas absolutas directas
        $batchFile = $safeTmpDir . '\convert_' . $acta->id . '_' . time() . '.bat';
        $outputLog = $safeTmpDir . '\convert_' . $acta->id . '_output.log';
        $errorLog = $safeTmpDir . '\convert_' . $acta->id . '_error.log';
        
        // Usar rutas absolutas directamente - SIN variables de batch
        // El filtro calc_pdf_Export:ExportFormFields=true hace que LibreOffice
        // incluya los campos de formulario (checkboxes) como campos PDF interactivos.
        $batchContent = "@echo off
\"{$sofficePath}\" --headless --nologo --nofirststartwizard --norestore --convert-to \"pdf:calc_pdf_Export:ExportFormFields=true\" --outdir \"{$safeTmpDir}\" \"{$safeInputFile}\" > \"{$outputLog}\" 2> \"{$errorLog}\"
exit /b %ERRORLEVEL%
";
        
        file_put_contents($batchFile, $batchContent);
        
        // LOG: Contenido exacto del batch generado
        Log::info('BATCH FILE CREATED', [
            'acta_id' => $acta->id,
            'batch_file' => $batchFile,
            'batch_content' => $batchContent,
            'input_xlsx_exists' => file_exists($safeInputFile),
            'input_xlsx_size' => file_exists($safeInputFile) ? filesize($safeInputFile) : 0,
        ]);
        
        // 3. Ejecutar el batch
        $cmd = 'cmd /c "' . $batchFile . '"';
        $output = [];
        $exitCode = 0;
        
        Log::info('EXECUTING LIBREOFFICE COMMAND', [
            'acta_id' => $acta->id,
            'command' => $cmd,
            'start_time' => now()->toDateTimeString(),
        ]);
        
        $startTime = microtime(true);
        exec($cmd, $output, $exitCode);
        $duration = round(microtime(true) - $startTime, 2);
        
        // Leer logs de salida
        $stdout = file_exists($outputLog) ? file_get_contents($outputLog) : '';
        $stderr = file_exists($errorLog) ? file_get_contents($errorLog) : '';
        
        // LOG: Resultado de la ejecuciÃ³n
        Log::info('LIBREOFFICE EXECUTION RESULT', [
            'acta_id' => $acta->id,
            'exit_code' => $exitCode,
            'duration_seconds' => $duration,
            'stdout' => $stdout,
            'stderr' => $stderr,
            'pdf_expected_path' => $expectedPdfPath,
            'pdf_exists' => file_exists($expectedPdfPath),
        ]);
        
        // Limpiar archivos temporales del batch
        @unlink($batchFile);
        @unlink($outputLog);
        @unlink($errorLog);
        
        // 4. Verificar resultado - SIN fallback a DomPDF
        if ($exitCode !== 0) {
            @unlink($safeInputFile);
            Log::error('LibreOffice conversion failed', [
                'acta_id' => $acta->id,
                'exit_code' => $exitCode,
                'stderr' => $stderr,
            ]);
            return ['ok' => false, 'message' => 'LibreOffice no ejecutÃ³ correctamente la conversiÃ³n. Error: ' . $stderr];
        }
        
        if (!file_exists($expectedPdfPath)) {
            @unlink($safeInputFile);
            Log::error('PDF file not created after LibreOffice execution', [
                'acta_id' => $acta->id,
                'expected_path' => $expectedPdfPath,
            ]);
            return ['ok' => false, 'message' => 'LibreOffice no generÃ³ el archivo PDF.'];
        }
        
        $pdfSize = filesize($expectedPdfPath);
        Log::info('PDF generated by LibreOffice', [
            'acta_id' => $acta->id,
            'pdf_path' => $expectedPdfPath,
            'pdf_size_bytes' => $pdfSize,
            'pdf_size_kb' => round($pdfSize / 1024, 2),
        ]);
        
        // 5. Mover PDF al storage final
        @unlink($safeInputFile);
        
        if (!copy($expectedPdfPath, $finalPathAbsolute)) {
            @unlink($expectedPdfPath);
            Log::error('Failed to copy PDF to final storage', [
                'acta_id' => $acta->id,
                'from' => $expectedPdfPath,
                'to' => $finalPathAbsolute,
            ]);
            return ['ok' => false, 'message' => 'Error copiando PDF al storage final.'];
        }
        
        @unlink($expectedPdfPath);
        
        if (!Storage::exists($finalPath)) {
            Log::error('PDF not found in storage after copy', [
                'acta_id' => $acta->id,
                'path' => $finalPath,
            ]);
            return ['ok' => false, 'message' => 'Error verificando PDF en storage.'];
        }
        
        // 6. Actualizar base de datos
        $acta->update(['pdf_path' => $finalPath]);
        
        $finalSize = Storage::size($finalPath);
        Log::info('=== LIBREOFFICE PDF CONVERSION SUCCESS ===', [
            'acta_id' => $acta->id,
            'pdf_path' => $finalPath,
            'pdf_final_size_bytes' => $finalSize,
            'pdf_final_size_kb' => round($finalSize / 1024, 2),
            'strategy' => 'libreoffice_real',
        ]);
        
        return [
            'ok' => true, 
            'path' => $finalPath,
            'strategy' => 'libreoffice_real',
        ];
    }

    private function locateLibreOfficeExecutable(): ?string
    {
        $candidates = [
            'C:\Program Files\LibreOffice\program\soffice.com',
            'C:\Program Files\LibreOffice\program\soffice.exe',
            'C:\Program Files (x86)\LibreOffice\program\soffice.com',
            'C:\Program Files (x86)\LibreOffice\program\soffice.exe',
        ];

        foreach ($candidates as $candidate) {
            if (file_exists($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function onlyOfficeRequestHeaders(): array
    {
        $secret = (string) config('onlyoffice.jwt_secret', '');
        if ($secret === '') {
            return [];
        }

        $header = (string) config('onlyoffice.jwt_header', 'Authorization');
        $prefix = (string) config('onlyoffice.jwt_prefix', 'Bearer ');
        $token = $this->encodeOnlyOfficeJwt([
            'iat' => time(),
            'exp' => time() + 120,
            'iss' => 'axvos',
        ], $secret);

        return [$header => $prefix . $token];
    }

    private function downloadInternalPdf(Acta $acta)
    {
        try {
            $acta->load([
                'assignment.collaborator',
                'assignment.area',
                'assignment.assignmentAssets.asset.type',
                'loan.asset.type',
                'loan.asset.branch',
                'loan.collaborator',
                'loan.destinationBranch',
                'generatedBy',
                'signatures',
            ]);

            $pdf = Pdf::loadView('documents.actas.pdf', compact('acta'))
                ->setPaper('letter', 'portrait');

            return $pdf->download($acta->acta_number . '.pdf');
        } catch (\Throwable $e) {
            Log::error('downloadInternalPdf error', [
                'acta_id' => $acta->id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return back()->with('error', 'Error al generar PDF AXVOS: ' . $e->getMessage());
        }
    }

    private function previewInternalPdf(Acta $acta)
    {
        $acta->load([
            'assignment.collaborator',
            'assignment.area',
            'assignment.assignmentAssets.asset.type',
            'loan.asset.type',
            'loan.asset.branch',
            'loan.collaborator',
            'loan.destinationBranch',
            'generatedBy',
            'signatures',
        ]);

        $pdf = Pdf::loadView('documents.actas.pdf', compact('acta'))
            ->setPaper('letter', 'portrait');

        return $pdf->stream($acta->acta_number . '.pdf');
    }


    /**
     * Inserta firmas en el PDF generado por LibreOffice usando FPDI
     * 
     * @param Acta $acta
     * @param string $pdfPath Ruta absoluta del PDF generado por LibreOffice
     * @return array
     */
    private function addSignaturesToPdf(Acta $acta, string $pdfPath, array $signaturePositions = []): array
    {
        try {
            // Cargar firmas del acta
            $acta->loadMissing('signatures');
            $signedSignatures = $acta->signatures->filter(fn($s) => $s->isSigned());

            if ($signedSignatures->isEmpty()) {
                Log::info('addSignaturesToPdf: No hay firmas para insertar', ['acta_id' => $acta->id]);
                return ['ok' => true, 'message' => 'No hay firmas para insertar'];
            }

            // Usar posiciones pre-calculadas (desde el Excel) o fallback a configuraciÃ³n de plantilla
            if (empty($signaturePositions)) {
                $template = $acta->activeExcelTemplate();
                $signaturePositions = $this->getSignaturePositions($template);
            }
            
            Log::info('addSignaturesToPdf: ConfiguraciÃ³n de posiciones', [
                'acta_id' => $acta->id,
                'positions' => $signaturePositions,
                'signatures_count' => $signedSignatures->count()
            ]);
            
            // Verificar si FPDI y FPDF estÃ¡n disponibles
            if (!class_exists('\setasign\Fpdi\Fpdi')) {
                return ['ok' => false, 'message' => 'FPDI no estÃ¡ instalado. Ejecute: composer require setasign/fpdi'];
            }
            
            if (!class_exists('FPDF')) {
                return ['ok' => false, 'message' => 'FPDF no estÃ¡ instalado. Ejecute: composer require setasign/fpdf'];
            }
            
            // Crear instancia de FPDI con FPDF
            $pdf = new \setasign\Fpdi\Fpdi();
            
            // Importar la pÃ¡gina del PDF existente
            $pageCount = $pdf->setSourceFile($pdfPath);
            if ($pageCount === 0) {
                return ['ok' => false, 'message' => 'No se pudo leer el PDF generado por LibreOffice'];
            }
            
            // Importar primera pÃ¡gina (asumimos que las firmas estÃ¡n en la primera pÃ¡gina)
            $templateId = $pdf->importPage(1);
            $pdf->AddPage();
            $pdf->useTemplate($templateId);
            
            // Insertar cada firma
            $signaturesInserted = 0;
            foreach ($signedSignatures as $signature) {
                $role = in_array($signature->signer_role, ['responsible', 'admin', 'gestor'], true) 
                    ? 'responsible' 
                    : 'collaborator';
                
                if (!isset($signaturePositions[$role])) {
                    Log::warning('addSignaturesToPdf: No hay configuraciÃ³n de posiciÃ³n para rol', [
                        'acta_id' => $acta->id,
                        'role' => $role,
                        'signature_id' => $signature->id
                    ]);
                    continue;
                }
                
                $position = $signaturePositions[$role];
                
                // Validar datos de firma
                if (!$signature->signature_data || !preg_match('/^data:image\/(png|jpeg|jpg);base64,/i', $signature->signature_data)) {
                    Log::warning('addSignaturesToPdf: Firma sin datos vÃ¡lidos', [
                        'acta_id' => $acta->id,
                        'signature_id' => $signature->id,
                        'has_data' => !empty($signature->signature_data)
                    ]);
                    continue;
                }
                
                // Extraer imagen base64
                $imageData = base64_decode(explode(',', $signature->signature_data, 2)[1]);
                $tempImageFile = tempnam(sys_get_temp_dir(), 'signature_') . '.png';
                file_put_contents($tempImageFile, $imageData);
                
                try {
                    // Insertar imagen en el PDF
                    $pdf->Image(
                        $tempImageFile,
                        $position['x'],      // PosiciÃ³n X
                        $position['y'],      // PosiciÃ³n Y
                        $position['width'],  // Ancho
                        0,                   // Alto (auto proporcional)
                        '',                  // Tipo
                        '',                  // Link
                        '',                  // Align
                        false,               // Resize
                        300,                 // DPI
                        '',                  // Alt
                        false,               // IsMask
                        false                // ImgMask
                    );
                    
                    $signaturesInserted++;
                    
                    Log::info('addSignaturesToPdf: Firma insertada correctamente', [
                        'acta_id' => $acta->id,
                        'signature_id' => $signature->id,
                        'role' => $role,
                        'position' => $position,
                        'temp_file' => $tempImageFile
                    ]);
                    
                } catch (\Exception $e) {
                    Log::error('addSignaturesToPdf: Error insertando firma', [
                        'acta_id' => $acta->id,
                        'signature_id' => $signature->id,
                        'error' => $e->getMessage()
                    ]);
                } finally {
                    @unlink($tempImageFile);
                }
            }
            
            if ($signaturesInserted > 0) {
                // Guardar PDF con firmas (sobrescribir el original)
                $pdf->Output($pdfPath, 'F');
                
                Log::info('addSignaturesToPdf: PDF con firmas guardado correctamente', [
                    'acta_id' => $acta->id,
                    'signatures_inserted' => $signaturesInserted,
                    'pdf_path' => $pdfPath
                ]);
                
                return ['ok' => true, 'message' => "Se insertaron {$signaturesInserted} firmas en el PDF"];
            } else {
                return ['ok' => false, 'message' => 'No se pudo insertar ninguna firma'];
            }
            
        } catch (\Exception $e) {
            Log::error('addSignaturesToPdf: Error general', [
                'acta_id' => $acta->id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            return ['ok' => false, 'message' => 'Error insertando firmas: ' . $e->getMessage()];
        }
    }
    
    /**
     * Lee el Excel en modo solo-lectura y calcula las coordenadas PDF (en mm) de las celdas
     * "Firma:" acumulando alturas de fila y anchos de columna.
     * No rescribe el archivo, por lo que el contenido guardado por OnlyOffice queda intacto.
     *
     * @param string $xlsxPath  Ruta absoluta al XLSX original (sin modificar)
     * @param Acta   $acta
     * @return array  ['collaborator' => ['x'=>â€¦,'y'=>â€¦,'width'=>â€¦], 'responsible' => [â€¦]]
     */

    // â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    // PREPROCESADO DE CHECKBOXES PARA PDF
    // â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

    /**
     * Lee los controles de formulario Checkbox del VML embebido en el XLSX,
     * determina su estado (marcado/desmarcado) y lo inyecta como Unicode â˜‘/â˜
     * directamente en la celda de la hoja de cÃ¡lculo.
     *
     * Opera solo sobre la copia temporal ($xlsxPath = safeInputFile), nunca sobre
     * el draft original. LibreOffice luego convierte ese archivo y el PDF muestra
     * los checkboxes correctamente como texto Unicode.
     *
     * @param string $xlsxPath  Ruta absoluta al archivo XLSX temporal (se modifica in-place)
     */
    private function preprocessXlsxFormControls(string $xlsxPath): void
    {
        if (!file_exists($xlsxPath)) return;

        $zip = new \ZipArchive();
        if ($zip->open($xlsxPath) !== true) return;

        try {
            // 1. Encontrar archivo VML (controles de formulario legacy de Excel)
            $vmlContent = '';
            $vmlName    = '';
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (preg_match('#^xl/drawings/vmlDrawing\d+\.vml$#i', $name)) {
                    $vmlContent = (string)($zip->getFromName($name) ?: '');
                    $vmlName    = $name;
                    break; // procesar el primero (hoja activa normalmente)
                }
            }

            // 2. Leer hoja principal
            $sheetXml = (string)($zip->getFromName('xl/worksheets/sheet1.xml') ?: '');

            if (!$vmlContent || !$sheetXml) {
                $zip->close();
                return;
            }

            // 3. Parsear cada shape tipo Checkbox del VML
            $checkboxes = [];
            preg_match_all('/<v:shape\b[^>]*>(.*?)<\/v:shape>/si', $vmlContent, $shapes);
            foreach ($shapes[1] as $body) {
                if (!preg_match('/ObjectType\s*=\s*"Checkbox"/i', $body)) continue;

                // Anchor: col0, dxL, row0, dyT, ... (todos 0-indexed)
                $col = 0; $row = 0;
                if (preg_match('/<x:Anchor>\s*(\d+)\s*,\s*\d+\s*,\s*(\d+)\s*,/i', $body, $m)) {
                    $col = (int)$m[1];
                    $row = (int)$m[2];
                }

                // Celda vinculada (FmlaLink) â†’ su valor TRUE/FALSE refleja interacciÃ³n del usuario
                $linkedRef = null;
                if (preg_match('/<x:FmlaLink>\$?([A-Z]+)\$?(\d+)<\/x:FmlaLink>/i', $body, $m)) {
                    $linkedRef = strtoupper($m[1]) . $m[2];
                }

                // Estado segÃºn el VML (fallback si no hay celda vinculada)
                $vmlChecked = (bool)preg_match('/<x:Checked>\s*[1-9]\s*<\/x:Checked>/i', $body);

                $checkboxes[] = compact('col', 'row', 'linkedRef', 'vmlChecked');
            }

            if (empty($checkboxes)) {
                $zip->close();
                return;
            }

            // 4. Leer valores de celdas vinculadas desde sheet1.xml
            // Formato: <c r="C3" ...><v>1</v></c>  (1=TRUE, 0/vacÃ­o=FALSE)
            $cellValues = [];
            preg_match_all('/<c\b[^>]*\br="([A-Z]+\d+)"[^>]*>.*?<v>([^<]*)<\/v>.*?<\/c>/si', $sheetXml, $cv);
            foreach ($cv[1] as $i => $ref) {
                $cellValues[strtoupper($ref)] = trim($cv[2][$i]);
            }

            // 5. Construir mapa de inyecciones: solo celdas vacÃ­as (no existentes en el XML)
            // NO usamos la etiqueta VML porque suele estar truncada; el texto del template
            // ya existe en celdas adyacentes. Solo inyectamos el carÃ¡cter â˜‘/â˜.
            $injections = [];
            foreach ($checkboxes as $cb) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cb['col'] + 1);
                $cellRef   = $colLetter . ($cb['row'] + 1);

                // Saltar si la celda ya tiene contenido en el XML â€” no sobreescribir
                $cellExists = (bool)preg_match(
                    '/<c\b[^>]*\br="' . preg_quote($cellRef, '/') . '"[^>]*>/i',
                    $sheetXml
                );
                if ($cellExists) continue;

                // Prioridad: valor de celda vinculada (refleja clic del usuario en OO)
                if ($cb['linkedRef'] !== null && array_key_exists($cb['linkedRef'], $cellValues)) {
                    $v = strtolower($cellValues[$cb['linkedRef']]);
                    $isChecked = in_array($v, ['1', 'true', '-1'], true);
                } else {
                    $isChecked = $cb['vmlChecked'];
                }

                $injections[$cellRef] = $isChecked ? 'â˜‘' : 'â˜';
            }

            if (empty($injections)) {
                $zip->close();
                return;
            }

            // 6. Inyectar en el XML de la hoja: solo crear celdas nuevas (no existentes)
            $sheet = $sheetXml;
            foreach ($injections as $ref => $text) {
                $xmlText = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                preg_match('/^([A-Z]+)(\d+)$/', $ref, $rp);
                $rowNum = (int)($rp[2] ?? 0);
                if ($rowNum <= 0) continue;

                $newCell = '<c r="' . $ref . '" t="inlineStr"><is><t>' . $xmlText . '</t></is></c>';

                // Insertar al inicio de la fila (la celda no existe, segÃºn verificaciÃ³n anterior)
                $sheet = preg_replace(
                    '/(<row\b[^>]*\br="' . preg_quote((string)$rowNum, '/') . '"[^>]*>)/i',
                    '$1' . $newCell,
                    $sheet, 1
                );
            }

            // 7. Guardar hoja modificada de vuelta en el ZIP
            $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
            $zip->close();

            Log::info('preprocessXlsxFormControls: checkboxes Unicode inyectados', [
                'file'       => basename($xlsxPath),
                'injections' => $injections,
            ]);

        } catch (\Throwable $e) {
            Log::warning('preprocessXlsxFormControls: error (se ignora, PDF continuarÃ¡ sin checkboxes)', [
                'error' => $e->getMessage(),
                'line'  => $e->getLine(),
            ]);
            try { $zip->close(); } catch (\Throwable $_) {}
        }
    }

    private function calculateSignaturePositionsFromXlsx(string $xlsxPath, Acta $acta): array
    {
        $default = [
            'collaborator' => ['x' => 20,  'y' => 210, 'width' => 60],
            'responsible'  => ['x' => 120, 'y' => 210, 'width' => 60],
        ];

        if (!file_exists($xlsxPath)) {
            return $default;
        }

        try {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true); // solo lectura, no carga estilos pesados
            $spreadsheet = $reader->load($xlsxPath);
            $sheet = $spreadsheet->getActiveSheet();

            // 1. Encontrar celdas "Firma:" (igual que placeSignaturesInFirmaCells)
            $firmaCells = [];
            foreach ($sheet->getRowIterator() as $row) {
                $iter = $row->getCellIterator();
                $iter->setIterateOnlyExistingCells(true);
                foreach ($iter as $cell) {
                    $val = trim((string) ($cell->getValue() ?? ''));
                    if ($val !== '' && preg_match('/firma/i', $val)) {
                        $colIdx = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($cell->getColumn());
                        $firmaCells[] = [
                            'col'    => $cell->getColumn(),
                            'colIdx' => $colIdx,
                            'row'    => (int) $cell->getRow(),
                            'value'  => $val,
                            'role'   => $this->detectSignatureRoleFromMarker($val)
                                        ?: $this->detectFirmaCellRoleHint($sheet, $colIdx, (int) $cell->getRow()),
                        ];
                    }
                }
            }

            if (empty($firmaCells)) {
                $spreadsheet->disconnectWorksheets();
                return $default;
            }

            usort($firmaCells, fn($a, $b) => $a['row'] <=> $b['row'] ?: $a['colIdx'] <=> $b['colIdx']);

            // 2. Acumular alturas de fila (pt â†’ mm). Default ~15pt â‰ˆ 5.3mm
            $maxRow = max(array_column($firmaCells, 'row')) + 3;
            $yAcum = []; // yAcum[r] = mm desde el tope hasta el inicio de la fila r
            $cumY  = 0.0;
            for ($r = 1; $r <= $maxRow; $r++) {
                $yAcum[$r] = $cumY;
                $h = $sheet->getRowDimension($r)->getRowHeight();
                $cumY += ($h > 0 ? $h : 15.0) * 0.353; // pt â†’ mm
            }

            // 3. Acumular anchos de columna (chars â†’ mm). Default ~8.43 chars â‰ˆ 15.6mm
            $maxColIdx = max(array_column($firmaCells, 'colIdx')) + 3;
            $xAcum = []; // xAcum[c] = mm desde el borde izq hasta inicio de columna c
            $cumX  = 0.0;
            for ($c = 1; $c <= $maxColIdx; $c++) {
                $xAcum[$c] = $cumX;
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
                $w = $sheet->getColumnDimension($colLetter)->getWidth();
                $cumX += ($w > 0 ? $w : 8.43) * 1.85; // chars â†’ mm (aprox)
            }

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            // 4. Asignar posiciÃ³n a cada rol
            $positions = $default;
            foreach ($firmaCells as $cell) {
                $role = in_array($cell['role'] ?? '', ['responsible', 'admin', 'gestor'], true)
                    ? 'responsible'
                    : 'collaborator';

                if (isset($positions[$role]['_set'])) {
                    continue; // ya asignado
                }

                // La firma va en la fila SIGUIENTE al label "Firma:" (celda vacÃ­a debajo)
                $sigRow = $cell['row'] + 1;
                $y = ($yAcum[$sigRow] ?? $yAcum[$cell['row']]) + 3; // +3mm margen
                $x = ($xAcum[$cell['colIdx']] ?? 0) + 3;             // +3mm margen

                $positions[$role] = [
                    'x'     => round($x, 1),
                    'y'     => round($y, 1),
                    'width' => 60,
                    '_set'  => true,
                ];
            }

            // Limpiar marca interna
            foreach ($positions as &$pos) {
                unset($pos['_set']);
            }
            unset($pos);

            Log::info('calculateSignaturePositionsFromXlsx: posiciones calculadas', [
                'acta_id'   => $acta->id,
                'positions' => $positions,
            ]);

            return $positions;

        } catch (\Throwable $e) {
            Log::warning('calculateSignaturePositionsFromXlsx: error al leer Excel, usando defaults', [
                'acta_id' => $acta->id,
                'error'   => $e->getMessage(),
            ]);
            return $default;
        }
    }

    /**
     * Obtiene las posiciones de firma configuradas en la plantilla
     *
     * @param mixed $template
     * @return array
     */
    private function getSignaturePositions($template): array
    {
        // Posiciones por defecto si no hay configuraciÃ³n
        // Coordenadas ajustadas: mÃ¡s a la izquierda y mÃ¡s abajo
        $defaultPositions = [
            'collaborator' => ['x' => 45, 'y' => 195, 'width' => 45],  // MÃ¡s izquierda y abajo
            'responsible' => ['x' => 150, 'y' => 195, 'width' => 45]  // MÃ¡s izquierda y abajo
        ];
        
        if (!$template) {
            return $defaultPositions;
        }
        
        // Intentar obtener configuraciÃ³n desde pdf_settings_json
        $pdfSettings = null;
        if (isset($template->pdf_settings_json)) {
            $pdfSettings = json_decode($template->pdf_settings_json, true);
        } elseif (method_exists($template, 'getPdfSettings')) {
            $pdfSettings = $template->getPdfSettings();
        }
        
        if (!isset($pdfSettings['signature_positions'])) {
            Log::info('getSignaturePositions: Usando posiciones por defecto', [
                'template_id' => $template->id ?? null
            ]);
            return $defaultPositions;
        }
        
        $positions = $pdfSettings['signature_positions'];
        
        // Validar y mezclar con defaults
        return array_merge($defaultPositions, $positions);
    }
    
    /**
     * Limpia los marcadores de firma del Excel para que no aparezcan en el PDF
     * 
     * @param \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet
     * @param Acta $acta
     */
    private function cleanSignatureMarkersFromExcel(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        Acta $acta
    ): void {
        $cleanedCount = 0;
        
        Log::info('cleanSignatureMarkersFromExcel: INICIANDO LIMPIEZA DE MARCADORES', ['acta_id' => $acta->id]);
        
        foreach ($sheet->getRowIterator() as $row) {
            $cellIter = $row->getCellIterator();
            $cellIter->setIterateOnlyExistingCells(true);
            
            foreach ($cellIter as $cell) {
                $val = (string) ($cell->getValue() ?? '');
                
                // Detectar marcadores de firma
                if (str_contains($val, '{{recipient_firma}}') || str_contains($val, '{{responsible_firma}}')) {
                    $originalVal = $val;
                    // Reemplazar SOLO el marcador, mantener "Firma:"
                    $cleanedVal = preg_replace('/\{+\s*(recipient_firma|responsible_firma)\s*\}+/i', '', $val);
                    $cell->setValue($cleanedVal);
                    $cleanedCount++;
                    
                    Log::info('cleanSignatureMarkersFromExcel: Marcador limpiado', [
                        'acta_id' => $acta->id,
                        'coordinate' => $cell->getCoordinate(),
                        'original' => $originalVal,
                        'cleaned' => $cleanedVal,
                    ]);
                }
            }
        }
        
        Log::info('cleanSignatureMarkersFromExcel: LIMPIEZA COMPLETADA', [
            'acta_id' => $acta->id,
            'markers_cleaned' => $cleanedCount,
        ]);
    }
}

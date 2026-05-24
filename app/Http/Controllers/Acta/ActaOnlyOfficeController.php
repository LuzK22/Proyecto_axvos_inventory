<?php

namespace App\Http\Controllers\Acta;

use App\Http\Controllers\Controller;
use App\Models\Acta;
use App\Services\Acta\ActaService;
use App\Support\SafeHttp;
use App\Utils\SafeXlsxReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| ActaOnlyOfficeController
|--------------------------------------------------------------------------
| Controlador del flujo de integración con ONLYOFFICE Document Server.
|
| - onlyOfficeEditor: renderiza la vista del editor (config + JWT).
| - onlyOfficeFile:   sirve el .xlsx borrador autenticado por oo_token (HMAC).
| - onlyOfficeCallback: recibe el callback (público, JWT-protegido en prod)
|   con la URL de descarga del documento editado.
| - saveDraftFromUrl: guardado manual desde el cliente JS (descarga vía SafeHttp).
|
| Extraído de ActaController como parte del refactor para reducir tamaño.
| Comportamiento idéntico al original.
*/
class ActaOnlyOfficeController extends Controller
{
    public function __construct(protected ActaService $actaService)
    {
    }

    public function onlyOfficeEditor(Acta $acta)
    {
        if (!$acta->xlsx_draft_path || !Storage::exists($acta->xlsx_draft_path)) {
            return redirect()
                ->route('actas.show', $acta)
                ->with('error', 'Primero genera el Excel borrador para abrir el editor con formato original.');
        }

        // Calcular preview de campos auto para mostrar en la barra del editor
        $acta->loadMissing([
            'assignment.collaborator', 'assignment.area',
            'loan.collaborator', 'generatedBy', 'fieldValues',
        ]);
        $template    = $acta->activeExcelTemplate();
        $autoPreview = collect();
        if ($template) {
            $template->load('fields');
            $autoPreview = collect($template->fields ?? [])
                ->where('is_iterable', false)
                ->filter(fn($f) => $f->is_auto)
                ->map(fn($f) => [
                    'label' => $f->field_label,
                    'value' => $this->resolveBaseFieldValue($acta, $f->field_key),
                ])
                ->values();
        }

        $documentServerUrl = rtrim((string) config('onlyoffice.document_server_url', ''), '/');
        if ($documentServerUrl === '') {
            return redirect()
                ->route('actas.excel.draft.edit', $acta)
                ->with('warning', 'ONLYOFFICE no está configurado. Se abrió el editor web básico como respaldo.');
        }

        // Usar token HMAC propio (no signed URL) para que funcione con host.docker.internal
        $ooToken = $this->actaService->generateOoToken($acta->id);
        $fileUrl     = route('actas.excel.onlyoffice.file',     ['acta' => $acta->id, 'oo_token' => $ooToken], true);
        $callbackUrl = route('actas.excel.onlyoffice.callback', ['acta' => $acta->id, 'oo_token' => $ooToken], true);
        $fileUrl     = $this->adaptOnlyOfficeAppUrl($fileUrl);

        // Forzar recarga fresca del archivo en la siguiente sesión del editor.
        $fileUrl .= '&v=' . time();

        $publicBase = rtrim((string) config('onlyoffice.app_public_url', ''), '/');
        $useDirectCallback = $publicBase !== '';
        if ($useDirectCallback) {
            $callbackUrl = $this->adaptOnlyOfficeAppUrl($callbackUrl);
        }

        $fileExt = strtolower(pathinfo($acta->xlsx_draft_path, PATHINFO_EXTENSION) ?: 'xlsx');
        $documentType = match ($fileExt) {
            'doc', 'docx', 'odt' => 'word',
            'ppt', 'pptx', 'odp' => 'slide',
            default              => 'spreadsheet',
        };
        $docKey = substr(hash('sha256', implode('|', [
            $acta->id,
            $acta->xlsx_draft_path,
            (string) optional($acta->updated_at)->timestamp,
            (string) optional($acta->created_at)->timestamp,
            time(),
        ])), 0, 20);

        // Guardado manual vía botón "Guardar en AXVOS" con DownloadAs → proxy AXVOS.
        // Solo habilitar callback directo si hay una URL pública configurada.
        $editorConfig = [
            'mode' => 'edit',
            'lang' => 'es',
            'user' => [
                'id'   => (string) auth()->id(),
                'name' => (string) (auth()->user()->name ?? 'AXVOS'),
            ],
            'customization' => [
                'forcesave'     => $useDirectCallback,
                'autosave'      => false,
                'compactHeader' => false,
                'toolbarNoTabs' => false,
                'hideRightMenu' => false,
                'anonymous'     => ['request' => false],
            ],
        ];

        if ($useDirectCallback) {
            $editorConfig['callbackUrl'] = $callbackUrl;
        }

        $config = [
            'document' => [
                'fileType' => $fileExt,
                'key'      => $docKey,
                'title'    => $acta->acta_number . '-draft.' . $fileExt,
                'url'      => $fileUrl,
                'permissions' => [
                    'edit'         => true,
                    'download'     => true,
                    'print'        => true,
                    'copy'         => true,
                    'comment'      => true,
                    'review'       => true,
                    'fillForms'    => true,
                    'modifyFilter' => true,
                    'modifyContentControl' => true,
                ],
            ],
            'documentType' => $documentType,
            'editorConfig' => $editorConfig,
        ];

        $jwtSecret = (string) config('onlyoffice.jwt_secret', '');
        $jwtHeader = (string) config('onlyoffice.jwt_header', 'Authorization');
        $jwtPrefix = (string) config('onlyoffice.jwt_prefix', 'Bearer ');
        $jwtToken = null;

        if ($jwtSecret !== '') {
            $jwtToken = $this->actaService->encodeOnlyOfficeJwt($config, $jwtSecret);
        }

        return view('documents.actas.excel-onlyoffice', compact(
            'acta',
            'documentServerUrl',
            'config',
            'jwtToken',
            'jwtHeader',
            'jwtPrefix',
            'autoPreview',
            'useDirectCallback'
        ));
    }

    public function onlyOfficeFile(Request $request, Acta $acta)
    {
        if (!hash_equals($this->actaService->generateOoToken($acta->id), (string) $request->query('oo_token', ''))) {
            abort(403, 'Token de acceso al archivo no válido.');
        }

        if (!$acta->xlsx_draft_path || !Storage::exists($acta->xlsx_draft_path)) {
            abort(404, 'No existe borrador Excel para esta acta.');
        }

        $ext  = strtolower(pathinfo($acta->xlsx_draft_path, PATHINFO_EXTENSION) ?: 'xlsx');
        $mime = $ext === 'docx'
            ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        $path = Storage::disk(config('filesystems.default'))->path($acta->xlsx_draft_path);
        return response()->file($path, [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
            'Cache-Control'       => 'no-cache, no-store, must-revalidate',
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    public function onlyOfficeCallback(Request $request, Acta $acta)
    {
        /*
         * Sprint 1 — Hardening del callback de ONLYOFFICE.
         *
         * Razonamiento de seguridad:
         *   El callback es público (sin sesión, sin CSRF) por diseño: ONLYOFFICE
         *   notifica cambios desde su propio servidor. Sin verificación de origen
         *   un atacante podría inyectar URLs de descarga arbitrarias y reemplazar
         *   el contenido del acta (suplantación + posible SSRF en saveDraft).
         *
         * Política:
         *   - Si ONLYOFFICE_JWT_SECRET está configurado (debería estarlo en prod),
         *     EXIGIR un token JWT válido (en cabecera Authorization o en payload.token).
         *   - Si no hay secreto configurado (modo dev sin JWT) se permite el flujo
         *     pero se loguea una advertencia.
         */
        $jwtSecret = (string) config('onlyoffice.jwt_secret', '');
        if ($jwtSecret !== '') {
            $authHeader = (string) $request->header('Authorization', '');
            $headerToken = '';
            if (stripos($authHeader, 'Bearer ') === 0) {
                $headerToken = substr($authHeader, 7);
            }
            $bodyToken = (string) $request->input('token', '');
            $candidate = $headerToken !== '' ? $headerToken : $bodyToken;

            if ($candidate === '' || !$this->actaService->verifyOnlyOfficeJwt($candidate, $jwtSecret)) {
                Log::warning('OnlyOffice callback: JWT inválido o ausente', [
                    'acta_id' => $acta->id,
                    'has_header' => $headerToken !== '',
                    'has_body_token' => $bodyToken !== '',
                ]);
                return response()->json(['error' => 1], 401);
            }
        } else {
            Log::warning('OnlyOffice callback recibido sin JWT configurado (modo inseguro)', [
                'acta_id' => $acta->id,
            ]);
        }

        // Token HMAC propio (oo_token) — tolerante para hosts locales heterogéneos.
        $providedToken = (string) $request->query('oo_token', '');
        if ($providedToken !== '' && !hash_equals($this->actaService->generateOoToken($acta->id), $providedToken)) {
            Log::warning('OnlyOffice callback: oo_token no coincide', ['acta_id' => $acta->id]);
        }

        $payload = $request->all();
        $status = (int) ($payload['status'] ?? 0);
        $downloadUrl = $payload['url'] ?? null;

        // Sprint 1: log sólo claves seguras — nunca el payload completo.
        Log::info('OnlyOffice callback received', [
            'acta_id' => $acta->id,
            'status' => $status,
            'has_url' => is_string($downloadUrl) && $downloadUrl !== '',
        ]);

        // Estados 2/6 = documento listo para guardar según callback de ONLYOFFICE.
        if (in_array($status, [2, 6], true) && is_string($downloadUrl) && $downloadUrl !== '') {
            try {
                // Sprint 1: descarga vía SafeHttp para mitigar SSRF (whitelist de hosts +
                // bloqueo de IPs privadas/loopback salvo allow_private_hosts en dev).
                $response = SafeHttp::fetch(
                    $downloadUrl,
                    (array) config('services.onlyoffice.allowed_hosts', []),
                    [
                        'headers'       => $this->onlyOfficeRequestHeaders(),
                        'timeout'       => 120,
                        'allow_private' => (bool) config('services.onlyoffice.allow_private_hosts', false),
                    ]
                );
                if (!$response->successful()) {
                    Log::warning('OnlyOffice callback download failed', [
                        'acta_id' => $acta->id,
                        'status' => $status,
                        'http_status' => $response->status(),
                    ]);
                    return response()->json(['error' => 1], 500);
                }

                if (!$acta->xlsx_draft_path) {
                    return response()->json(['error' => 1], 500);
                }

                Storage::put($acta->xlsx_draft_path, $response->body());

                // Invalidar derivados para regenerar PDF desde la última edición.
                $this->deleteStoredFilePaths([$acta->xlsx_final_path, $acta->pdf_path]);
                $acta->update([
                    'xlsx_final_path' => null,
                    'pdf_path'        => null,
                ]);
            } catch (\Throwable $e) {
                Log::error('OnlyOffice callback exception', [
                    'acta_id' => $acta->id,
                    'message' => $e->getMessage(),
                ]);
                return response()->json(['error' => 1], 500);
            }
        }

        return response()->json(['error' => 0]);
    }

    /**
     * Recibe la URL del archivo editado desde OnlyOffice (vía cliente JS),
     * lo descarga desde el servidor OnlyOffice y lo guarda como borrador.
     * Esto evita el problema de que OnlyOffice no puede alcanzar el callback en 127.0.0.1.
     */
    public function saveDraftFromUrl(Request $request, Acta $acta)
    {
        // Sprint 1: nunca loguear $request->all() — puede contener URLs firmadas o tokens.
        Log::info('saveDraftFromUrl called', [
            'acta_id' => $acta->id,
            'has_file_url' => $request->filled('file_url'),
        ]);

        // Solo bloquear actas ANULADAS; las completadas pueden regenerar su Excel/PDF
        if ($acta->status === Acta::STATUS_ANULADA) {
            return response()->json(['success' => false, 'message' => 'No se puede editar un acta anulada.'], 422);
        }

        $request->validate(['file_url' => 'required|url|max:2048']);

        $fileUrl = $request->input('file_url');
        Log::info('saveDraftFromUrl: processing file_url', ['acta_id' => $acta->id, 'file_url' => $fileUrl]);

        // Validar que la URL proviene del servidor OnlyOffice configurado
        $allowedHost = (string) parse_url(rtrim((string) config('onlyoffice.document_server_url', ''), '/'), PHP_URL_HOST);
        $requestedHost = (string) parse_url($fileUrl, PHP_URL_HOST);
        Log::info('saveDraftFromUrl: host validation', ['acta_id' => $acta->id, 'allowed_host' => $allowedHost, 'requested_host' => $requestedHost]);

        if ($allowedHost !== '' && !$this->isTrustedOnlyOfficeHost($allowedHost, $requestedHost)) {
            Log::warning('saveDraftFromUrl: host no autorizado', ['acta_id' => $acta->id, 'requested_host' => $requestedHost]);
            return response()->json(['success' => false, 'message' => 'URL de archivo no autorizada.'], 403);
        }

        try {
            // Sprint 1: SafeHttp aplica SSRF guard adicional al chequeo de host por nombre.
            $response = SafeHttp::fetch(
                $fileUrl,
                (array) config('services.onlyoffice.allowed_hosts', []),
                [
                    'headers'       => $this->onlyOfficeRequestHeaders(),
                    'timeout'       => 120,
                    'allow_private' => (bool) config('services.onlyoffice.allow_private_hosts', false),
                ]
            );

            Log::info('saveDraftFromUrl: HTTP response received', [
                'acta_id' => $acta->id,
                'status' => $response->status(),
                'content_length' => strlen($response->body()),
                'content_type' => $response->header('Content-Type'),
            ]);

            if (!$response->successful()) {
                Log::error('saveDraftFromUrl: HTTP request failed', [
                    'acta_id' => $acta->id,
                    'status' => $response->status(),
                    'body' => substr($response->body(), 0, 500),
                ]);
                return response()->json(['success' => false, 'message' => 'No se pudo descargar el archivo desde el editor.'], 502);
            }

            // Detectar extensión desde la URL o el Content-Type
            $urlPath  = parse_url($fileUrl, PHP_URL_PATH) ?? '';
            $ext      = strtolower(pathinfo($urlPath, PATHINFO_EXTENSION) ?: 'xlsx');
            if (!in_array($ext, ['xlsx', 'docx', 'ods'], true)) {
                $contentType = $response->header('Content-Type') ?? '';
                $ext = str_contains($contentType, 'word') ? 'docx' : 'xlsx';
            }

            $filename = $acta->acta_number . '-draft.' . $ext;
            $path     = 'actas/excel-drafts/' . $filename;

            // DIAGNÓSTICO: Verificar el contenido antes de guardar
            $content = $response->body();
            $contentSize = strlen($content);
            $firstBytes = bin2hex(substr($content, 0, 8));
            $isZip = str_starts_with($firstBytes, '504b0304'); // Firma ZIP (XLSX es ZIP)

            Log::info('saveDraftFromUrl: content analysis', [
                'acta_id' => $acta->id,
                'content_size' => $contentSize,
                'first_bytes_hex' => $firstBytes,
                'is_zip_format' => $isZip,
                'path' => $path,
            ]);

            // Validación: el contenido debe ser ZIP válido (XLSX)
            if ($contentSize < 100) {
                Log::error('saveDraftFromUrl: content too small', [
                    'acta_id' => $acta->id,
                    'size' => $contentSize,
                ]);
                return response()->json(['success' => false, 'message' => 'El archivo descargado está vacío o corrupto.'], 500);
            }

            if (!$isZip && $ext === 'xlsx') {
                Log::warning('saveDraftFromUrl: content does not appear to be valid XLSX (ZIP)', [
                    'acta_id' => $acta->id,
                    'first_bytes' => $firstBytes,
                ]);
                // Intentar guardar de todos modos, pero loggear advertencia
            }

            $this->deleteStoredFilePaths([$acta->xlsx_final_path, $acta->pdf_path]);

            // Guardar el archivo
            $saved = Storage::put($path, $content);
            if (!$saved || !Storage::exists($path)) {
                Log::error('saveDraftFromUrl: Storage put failed', [
                    'acta_id' => $acta->id,
                    'path' => $path,
                ]);
                return response()->json(['success' => false, 'message' => 'No se pudo guardar el archivo editado.'], 500);
            }

            // DIAGNÓSTICO: Verificar que se guardó correctamente
            $savedSize = Storage::size($path);
            $savedContent = Storage::get($path);
            $savedFirstBytes = bin2hex(substr($savedContent, 0, 8));

            Log::info('saveDraftFromUrl: file saved verification', [
                'acta_id' => $acta->id,
                'path' => $path,
                'original_size' => $contentSize,
                'saved_size' => $savedSize,
                'sizes_match' => $contentSize === $savedSize,
                'original_first_bytes' => $firstBytes,
                'saved_first_bytes' => $savedFirstBytes,
                'bytes_match' => $firstBytes === $savedFirstBytes,
            ]);

            if ($savedSize !== $contentSize) {
                Log::warning('saveDraftFromUrl: saved file size differs from downloaded content', [
                    'acta_id' => $acta->id,
                    'path' => $path,
                    'original_size' => $contentSize,
                    'saved_size' => $savedSize,
                ]);
            }

            if ($ext === 'xlsx' && !$isZip) {
                Log::error('saveDraftFromUrl: downloaded content is not valid XLSX', [
                    'acta_id' => $acta->id,
                    'path' => $path,
                    'first_bytes' => $firstBytes,
                ]);
                return response()->json(['success' => false, 'message' => 'El archivo editado no es un XLSX válido.'], 500);
            }

            // Intentar cargar con SafeXlsxReader para validar
            try {
                $testPath = Storage::disk(config('filesystems.default'))->path($path);
                $testSpreadsheet = SafeXlsxReader::load($testPath);
                $sheetCount = $testSpreadsheet->getSheetCount();
                Log::info('saveDraftFromUrl: PhpSpreadsheet validation passed', [
                    'acta_id' => $acta->id,
                    'path' => $path,
                    'sheet_count' => $sheetCount,
                ]);
                unset($testSpreadsheet);
            } catch (\Throwable $e) {
                Log::error('saveDraftFromUrl: PhpSpreadsheet validation FAILED', [
                    'acta_id' => $acta->id,
                    'path' => $path,
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]);
                return response()->json(['success' => false, 'message' => 'El archivo editado no pasó la validación XLSX.'], 500);
            }

            $acta->update([
                'xlsx_draft_path' => $path,
                'xlsx_final_path' => null,
                'pdf_path'        => null,
            ]);

            Log::info('saveDraftFromUrl: borrador guardado', ['acta_id' => $acta->id, 'path' => $path]);

            return response()->json([
                'success'  => true,
                'message'  => 'Cambios guardados correctamente.',
                'saved_at' => now()->format('H:i:s'),
            ]);
        } catch (\Throwable $e) {
            Log::error('saveDraftFromUrl exception', ['acta_id' => $acta->id, 'error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Error interno al guardar el archivo.'], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS PRIVADOS
    |--------------------------------------------------------------------------
    */

    /**
     * Adapta la URL del callback/file para que use el host público configurado
     * en ONLYOFFICE_APP_PUBLIC_URL (caso típico: host.docker.internal en dev).
     * Helper exclusivo del flujo OnlyOffice — movido desde ActaController.
     */
    private function adaptOnlyOfficeAppUrl(string $signedUrl): string
    {
        $publicBase = rtrim((string) config('onlyoffice.app_public_url', ''), '/');
        if ($publicBase === '') {
            return $signedUrl;
        }

        $signed = parse_url($signedUrl);
        $base = parse_url($publicBase);
        if (!$signed || !$base || !isset($base['scheme'], $base['host'])) {
            return $signedUrl;
        }

        $scheme = $base['scheme'];
        $host = $base['host'];
        $port = isset($base['port']) ? ':' . $base['port'] : '';
        $path = $signed['path'] ?? '';
        $query = isset($signed['query']) ? '?' . $signed['query'] : '';

        return "{$scheme}://{$host}{$port}{$path}{$query}";
    }

    /**
     * Verifica que el host de una URL recibida del editor coincide con el
     * servidor OnlyOffice configurado (con tolerancia para aliases locales).
     * Helper exclusivo de saveDraftFromUrl — movido desde ActaController.
     */
    private function isTrustedOnlyOfficeHost(string $allowedHost, string $requestedHost): bool
    {
        if ($allowedHost === '' || $requestedHost === '') {
            return false;
        }

        $normalize = static fn(string $h): string => strtolower(trim($h));
        $a = $normalize($allowedHost);
        $r = $normalize($requestedHost);

        if ($a === $r) {
            return true;
        }

        $localhostAliases = ['127.0.0.1', 'localhost', 'host.docker.internal'];
        if (in_array($a, $localhostAliases, true) && in_array($r, $localhostAliases, true)) {
            return true;
        }

        return false;
    }

    /**
     * Cabeceras HTTP firmadas (JWT) para autenticar peticiones salientes hacia
     * el servidor OnlyOffice cuando descargamos documentos editados.
     *
     * NOTA: Duplicado intencional con ActaController::onlyOfficeRequestHeaders.
     * Se mantiene aquí porque es 100% específico del flujo OnlyOffice.
     */
    private function onlyOfficeRequestHeaders(): array
    {
        $secret = (string) config('onlyoffice.jwt_secret', '');
        if ($secret === '') {
            return [];
        }

        $header = (string) config('onlyoffice.jwt_header', 'Authorization');
        $prefix = (string) config('onlyoffice.jwt_prefix', 'Bearer ');
        $token = $this->actaService->encodeOnlyOfficeJwt([
            'iat' => time(),
            'exp' => time() + 120,
            'iss' => 'axvos',
        ], $secret);

        return [$header => $prefix . $token];
    }

    /**
     * Borra de Storage los paths indicados (ignora nulos/duplicados).
     *
     * NOTA: Duplicado intencional con ActaController::deleteStoredFilePaths.
     * Mantener sincronizado si la implementación cambia.
     */
    private function deleteStoredFilePaths(array $paths): void
    {
        foreach (array_filter(array_unique($paths)) as $path) {
            if (Storage::exists($path)) {
                Storage::delete($path);
            }
        }
    }

    /**
     * Resuelve el valor base de un campo "auto" del template para previsualizarlo
     * en la barra del editor OnlyOffice.
     *
     * NOTA: Duplicado parcial de ActaController::resolveBaseFieldValue para evitar
     * acoplamiento. Mantener sincronizado si cambia la lógica de resolución.
     */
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

        // Resolver dominio de usuario sin depender de helpers privados de ActaController
        $assetsCollection = $acta->scopedAssignmentAssets();
        $assetDomainUser = trim((string) (
            $assetsCollection->first()?->asset?->domain_user
            ?? $acta->loan?->asset?->domain_user
            ?? ''
        ));
        $userDomain = $assetDomainUser !== ''
            ? $assetDomainUser
            : (($collaborator?->email && str_contains($collaborator->email, '@'))
                ? trim(explode('@', $collaborator->email, 2)[0])
                : '');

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
}

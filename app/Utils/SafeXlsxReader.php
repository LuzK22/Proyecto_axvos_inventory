<?php
/**
 * SafeXlsxReader - Wrapper robusto para leer XLSX de OnlyOffice
 * 
 * PhpSpreadsheet tiene problemas con ciertos archivos XLSX generados por OnlyOffice
 * debido a diferencias en el formato interno. Este wrapper maneja esos casos.
 */

namespace App\Utils;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class SafeXlsxReader
{
    /**
     * Carga un archivo XLSX de forma segura, manejando incompatibilidades con OnlyOffice
     * 
     * @param string $path Ruta al archivo XLSX
     * @return Spreadsheet|null
     * @throws \Exception si no se puede cargar
     */
    public static function load(string $path, ?int $actaId = null): ?Spreadsheet
    {
        $logContext = [
            'path' => $path,
            'acta_id' => $actaId,
            'timestamp' => now()->format('Y-m-d H:i:s.u')
        ];
        
        Log::info('SafeXlsxReader: === INICIO CARGA ===', $logContext);
        
        // Verificar que el archivo existe
        if (!file_exists($path)) {
            Log::error('SafeXlsxReader: Archivo no existe', $logContext);
            throw new \Exception("El archivo no existe: {$path}");
        }
        
        // Verificar tamaño
        $size = filesize($path);
        $logContext['file_size'] = $size;
        Log::info('SafeXlsxReader: Archivo existe', $logContext);
        
        if ($size < 100) {
            throw new \Exception("El archivo está vacío o es demasiado pequeño ({$size} bytes)");
        }
        
        // Verificar firma ZIP
        $handle = fopen($path, 'rb');
        $firstBytes = fread($handle, 4);
        fclose($handle);
        
        $logContext['first_bytes_hex'] = bin2hex($firstBytes);
        $logContext['is_zip'] = ($firstBytes === "PK\x03\x04");
        
        if ($firstBytes !== "PK\x03\x04") {
            Log::error('SafeXlsxReader: No es ZIP válido', $logContext);
            throw new \Exception("El archivo no es un ZIP válido (no es XLSX). Bytes: " . bin2hex($firstBytes));
        }
        
        Log::info('SafeXlsxReader: ZIP válido confirmado', $logContext);
        
        // ESTRATEGIA 1: Intentar con error suppression para margin-top
        try {
            Log::info('SafeXlsxReader: [ESTRATEGIA 1] Direct load con manejo de errores', $logContext);
            
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            
            $errorCount = 0;
            set_error_handler(function($errno, $errstr, $errfile, $errline) use (&$errorCount, $logContext) {
                if (str_contains($errstr, 'margin-top') || 
                    str_contains($errstr, 'margin-bottom') ||
                    str_contains($errstr, 'margin-left') ||
                    str_contains($errstr, 'margin-right')) {
                    $errorCount++;
                    Log::warning('SafeXlsxReader: [ESTRATEGIA 1] Error de margen suprimido', [
                        'error' => $errstr,
                        'acta_id' => $logContext['acta_id']
                    ]);
                    return true;
                }
                return false;
            });
            
            $spreadsheet = $reader->load($path);
            restore_error_handler();
            
            $logContext['strategy'] = 'direct';
            $logContext['margin_errors_suppressed'] = $errorCount;
            $logContext['sheet_count'] = $spreadsheet->getSheetCount();
            Log::info('SafeXlsxReader: [ESTRATEGIA 1] ✅ ÉXITO', $logContext);
            
            return $spreadsheet;
            
        } catch (\Throwable $e1) {
            restore_error_handler();
            $logContext['strategy_1_error'] = $e1->getMessage();
            Log::warning('SafeXlsxReader: [ESTRATEGIA 1] ❌ FALLÓ', $logContext);
        }
        
        // ESTRATEGIA 2: Usar LibreOffice para convertir si está disponible
        try {
            Log::info('SafeXlsxReader: [ESTRATEGIA 2] LibreOffice conversion', $logContext);
            
            $convertedPath = self::convertWithLibreOffice($path);
            if ($convertedPath && file_exists($convertedPath)) {
                $reader = IOFactory::createReader('Xlsx');
                $spreadsheet = $reader->load($convertedPath);
                
                $logContext['strategy'] = 'libreoffice';
                $logContext['sheet_count'] = $spreadsheet->getSheetCount();
                Log::info('SafeXlsxReader: [ESTRATEGIA 2] ✅ ÉXITO', $logContext);
                
                @unlink($convertedPath);
                return $spreadsheet;
            } else {
                Log::info('SafeXlsxReader: [ESTRATEGIA 2] LibreOffice no disponible o falló', $logContext);
            }
        } catch (\Throwable $e2) {
            $logContext['strategy_2_error'] = $e2->getMessage();
            Log::warning('SafeXlsxReader: [ESTRATEGIA 2] ❌ FALLÓ', $logContext);
        }
        
        // ESTRATEGIA 3: Extraer y reconstruir el XLSX limpiando estilos problemáticos
        try {
            Log::info('SafeXlsxReader: [ESTRATEGIA 3] Clean and rebuild', $logContext);
            
            $cleanedPath = self::cleanXlsxStyles($path);
            if ($cleanedPath && file_exists($cleanedPath)) {
                $reader = IOFactory::createReader('Xlsx');
                $spreadsheet = $reader->load($cleanedPath);
                
                $logContext['strategy'] = 'clean_rebuild';
                $logContext['sheet_count'] = $spreadsheet->getSheetCount();
                Log::info('SafeXlsxReader: [ESTRATEGIA 3] ✅ ÉXITO', $logContext);
                
                @unlink($cleanedPath);
                return $spreadsheet;
            }
        } catch (\Throwable $e3) {
            $logContext['strategy_3_error'] = $e3->getMessage();
            Log::warning('SafeXlsxReader: [ESTRATEGIA 3] ❌ FALLÓ', $logContext);
        }
        
        // Si todas las estrategias fallan
        Log::error('SafeXlsxReader: TODAS LAS ESTRATEGIAS FALLARON', $logContext);
        throw new \Exception("No se pudo cargar el archivo XLSX después de intentar múltiples estrategias. Último error: " . ($logContext['strategy_3_error'] ?? $logContext['strategy_2_error'] ?? $logContext['strategy_1_error'] ?? 'Desconocido'));
    }
    
    /**
     * Convierte XLSX usando LibreOffice headless
     */
    private static function convertWithLibreOffice(string $inputPath): ?string
    {
        $soffice = (string) config('app.libreoffice_bin', env('LIBREOFFICE_BIN', 'soffice'));
        $sofficePath = trim((string) shell_exec('where ' . escapeshellarg($soffice) . ' 2>NUL'))
            ?: trim((string) shell_exec('which ' . escapeshellarg($soffice) . ' 2>/dev/null'));
        
        if ($sofficePath === '') {
            return null;
        }
        
        $tmpDir = sys_get_temp_dir();
        $tmpName = 'safe_xlsx_' . uniqid() . '.xlsx';
        $tmpInput = $tmpDir . DIRECTORY_SEPARATOR . 'input_' . $tmpName;
        $tmpOutput = $tmpDir . DIRECTORY_SEPARATOR . $tmpName;
        
        copy($inputPath, $tmpInput);
        
        $process = new Process([
            $sofficePath,
            '--headless',
            '--convert-to', 'xlsx',
            '--outdir', $tmpDir,
            $tmpInput
        ]);
        
        $process->setTimeout(60);
        $process->run();
        
        @unlink($tmpInput);
        
        if ($process->isSuccessful()) {
            $generated = $tmpDir . DIRECTORY_SEPARATOR . pathinfo($tmpInput, PATHINFO_FILENAME) . '.xlsx';
            if (file_exists($generated)) {
                copy($generated, $tmpOutput);
                @unlink($generated);
                return $tmpOutput;
            }
        }
        
        return null;
    }
    
    /**
     * Limpia estilos problemáticos del XLSX
     */
    private static function cleanXlsxStyles(string $inputPath): ?string
    {
        $tmpDir = sys_get_temp_dir();
        $tmpName = 'cleaned_' . uniqid() . '.xlsx';
        $outputPath = $tmpDir . DIRECTORY_SEPARATOR . $tmpName;
        
        // Crear copia temporal
        copy($inputPath, $outputPath);
        
        try {
            $zip = new \ZipArchive();
            if ($zip->open($outputPath) !== true) {
                return null;
            }
            
            // Buscar archivos de estilos y limpiar márgenes problemáticos
            $styleIndex = $zip->locateName('xl/styles.xml');
            if ($styleIndex !== false) {
                $styles = $zip->getFromIndex($styleIndex);
                
                // Limpiar atributos de margen que causan problemas
                $styles = preg_replace('/margin-top="[^"]*"/', '', $styles);
                $styles = preg_replace('/margin-bottom="[^"]*"/', '', $styles);
                $styles = preg_replace('/margin-left="[^"]*"/', '', $styles);
                $styles = preg_replace('/margin-right="[^"]*"/', '', $styles);
                
                $zip->deleteIndex($styleIndex);
                $zip->addFromString('xl/styles.xml', $styles);
            }
            
            $zip->close();
            return $outputPath;
            
        } catch (\Throwable $e) {
            @unlink($outputPath);
            return null;
        }
    }
}

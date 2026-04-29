<?php
/**
 * CorporatePdfConverter - Conversión profesional XLSX → PDF usando LibreOffice
 * 
 * Solución corporativa para generar PDFs que mantienen fidelidad visual exacta
 * con el Excel editado en OnlyOffice. Usa LibreOffice headless como motor de conversión.
 */

namespace App\Utils;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class CorporatePdfConverter
{
    /**
     * Convierte XLSX a PDF usando LibreOffice headless
     * 
     * @param string $xlsxPath Ruta al archivo XLSX origen
     * @param string $outputPath Ruta donde guardar el PDF (relativa a storage)
     * @param array $options Opciones adicionales de conversión
     * @return array ['success' => bool, 'path' => string|null, 'message' => string]
     */
    public static function convertXlsxToPdf(string $xlsxPath, string $outputPath, array $options = []): array
    {
        $startTime = microtime(true);
        $logContext = [
            'xlsx_path' => $xlsxPath,
            'output_path' => $outputPath,
            'options' => $options,
        ];
        
        Log::info('CorporatePdfConverter: === INICIO CONVERSIÓN ===', $logContext);
        
        // 1. Validar archivo XLSX de entrada
        if (!file_exists($xlsxPath)) {
            Log::error('CorporatePdfConverter: Archivo XLSX no existe', $logContext);
            return [
                'success' => false,
                'path' => null,
                'message' => 'El archivo Excel no existe: ' . $xlsxPath,
            ];
        }
        
        $fileSize = filesize($xlsxPath);
        $logContext['file_size'] = $fileSize;
        Log::info('CorporatePdfConverter: Archivo encontrado', $logContext);
        
        if ($fileSize < 100) {
            return [
                'success' => false,
                'path' => null,
                'message' => 'El archivo Excel está vacío o corrupto (' . $fileSize . ' bytes)',
            ];
        }
        
        // 2. Verificar LibreOffice está disponible
        $sofficeInfo = self::findLibreOffice();
        if (!$sofficeInfo['found']) {
            Log::error('CorporatePdfConverter: LibreOffice no encontrado', $logContext);
            return [
                'success' => false,
                'path' => null,
                'message' => 'LibreOffice no está instalado o no se encuentra en el PATH',
            ];
        }
        
        $logContext['soffice_path'] = $sofficeInfo['path'];
        $logContext['soffice_version'] = $sofficeInfo['version'] ?? 'unknown';
        Log::info('CorporatePdfConverter: LibreOffice encontrado', $logContext);
        
        // 3. Preparar directorios temporales
        $tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'axvos_pdf_' . uniqid();
        mkdir($tmpDir, 0777, true);
        
        $tmpXlsx = $tmpDir . DIRECTORY_SEPARATOR . 'input.xlsx';
        copy($xlsxPath, $tmpXlsx);
        
        Log::info('CorporatePdfConverter: Archivo copiado a temporal', [
            'tmp_xlsx' => $tmpXlsx,
            'tmp_dir' => $tmpDir,
        ]);
        
        // 4. Ejecutar conversión LibreOffice
        try {
            $process = new Process([
                $sofficeInfo['path'],
                '--headless',
                '--nologo',
                '--nofirststartwizard',
                '--norestore',
                '--convert-to', 'pdf',
                '--outdir', $tmpDir,
                $tmpXlsx,
            ]);
            
            $timeout = $options['timeout'] ?? 120;
            $process->setTimeout($timeout);
            
            Log::info('CorporatePdfConverter: Ejecutando LibreOffice...', [
                'command' => $process->getCommandLine(),
                'timeout' => $timeout,
            ]);
            
            $process->run();
            
            // 5. Verificar resultado
            if (!$process->isSuccessful()) {
                throw new ProcessFailedException($process);
            }
            
            $generatedPdf = $tmpDir . DIRECTORY_SEPARATOR . 'input.pdf';
            
            if (!file_exists($generatedPdf)) {
                Log::error('CorporatePdfConverter: PDF no generado', [
                    'tmp_dir' => $tmpDir,
                    'files' => scandir($tmpDir),
                ]);
                
                self::cleanup($tmpDir);
                
                return [
                    'success' => false,
                    'path' => null,
                    'message' => 'LibreOffice no generó el archivo PDF',
                ];
            }
            
            $pdfSize = filesize($generatedPdf);
            $logContext['pdf_size'] = $pdfSize;
            
            if ($pdfSize < 100) {
                self::cleanup($tmpDir);
                return [
                    'success' => false,
                    'path' => null,
                    'message' => 'El PDF generado está vacío o corrupto',
                ];
            }
            
            // 6. Mover PDF al storage final
            Storage::makeDirectory(dirname($outputPath));
            Storage::put($outputPath, file_get_contents($generatedPdf));
            
            $finalPath = Storage::disk(config('filesystems.default'))->path($outputPath);
            
            // 7. Verificar en storage
            if (!Storage::exists($outputPath)) {
                self::cleanup($tmpDir);
                return [
                    'success' => false,
                    'path' => null,
                    'message' => 'No se pudo guardar el PDF en storage',
                ];
            }
            
            // 8. Cleanup
            self::cleanup($tmpDir);
            
            $duration = round((microtime(true) - $startTime) * 1000, 2);
            $logContext['duration_ms'] = $duration;
            Log::info('CorporatePdfConverter: === ÉXITO ===', $logContext);
            
            return [
                'success' => true,
                'path' => $outputPath,
                'message' => 'PDF generado correctamente via LibreOffice',
                'metadata' => [
                    'xlsx_size' => $fileSize,
                    'pdf_size' => $pdfSize,
                    'duration_ms' => $duration,
                    'libreoffice_path' => $sofficeInfo['path'],
                ],
            ];
            
        } catch (ProcessFailedException $e) {
            Log::error('CorporatePdfConverter: LibreOffice falló', [
                'error' => $e->getMessage(),
                'output' => $process->getErrorOutput(),
            ]);
            
            self::cleanup($tmpDir);
            
            return [
                'success' => false,
                'path' => null,
                'message' => 'LibreOffice falló: ' . $e->getMessage(),
            ];
            
        } catch (\Throwable $e) {
            Log::error('CorporatePdfConverter: Error inesperado', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            self::cleanup($tmpDir);
            
            return [
                'success' => false,
                'path' => null,
                'message' => 'Error: ' . $e->getMessage(),
            ];
        }
    }
    
    /**
     * Encuentra la instalación de LibreOffice
     */
    private static function findLibreOffice(): array
    {
        $candidates = [
            'soffice',
            'soffice.com',
            'soffice.exe',
            '/usr/bin/soffice',
            '/usr/lib/libreoffice/program/soffice',
            'C:\Program Files\LibreOffice\program\soffice.com',
            'C:\Program Files\LibreOffice\program\soffice.exe',
            'C:\Program Files (x86)\LibreOffice\program\soffice.com',
            'C:\Program Files (x86)\LibreOffice\program\soffice.exe',
        ];
        
        foreach ($candidates as $cmd) {
            // En Windows, usar where
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                $result = shell_exec('where ' . escapeshellarg($cmd) . ' 2>NUL');
                if ($result && trim($result)) {
                    $path = trim($result);
                    return [
                        'found' => true,
                        'path' => $path,
                        'version' => self::getLibreOfficeVersion($path),
                    ];
                }
            } else {
                // En Linux/Mac, usar which
                $result = shell_exec('which ' . escapeshellarg($cmd) . ' 2>/dev/null');
                if ($result && trim($result)) {
                    $path = trim($result);
                    return [
                        'found' => true,
                        'path' => $path,
                        'version' => self::getLibreOfficeVersion($path),
                    ];
                }
            }
            
            // Verificar si existe directamente
            if (file_exists($cmd)) {
                return [
                    'found' => true,
                    'path' => $cmd,
                    'version' => self::getLibreOfficeVersion($cmd),
                ];
            }
        }
        
        return ['found' => false];
    }
    
    /**
     * Obtiene la versión de LibreOffice
     */
    private static function getLibreOfficeVersion(string $path): ?string
    {
        try {
            $process = new Process([$path, '--version']);
            $process->setTimeout(5);
            $process->run();
            
            if ($process->isSuccessful()) {
                $output = $process->getOutput();
                if (preg_match('/LibreOffice\s+(\d+\.\d+\.?\d*)/i', $output, $matches)) {
                    return $matches[1];
                }
            }
        } catch (\Throwable $e) {
            // Ignorar errores de versión
        }
        
        return null;
    }
    
    /**
     * Limpia archivos temporales
     */
    private static function cleanup(string $tmpDir): void
    {
        try {
            if (is_dir($tmpDir)) {
                $files = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($tmpDir, \RecursiveDirectoryIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::CHILD_FIRST
                );
                
                foreach ($files as $file) {
                    if ($file->isDir()) {
                        rmdir($file->getRealPath());
                    } else {
                        unlink($file->getRealPath());
                    }
                }
                
                rmdir($tmpDir);
            }
        } catch (\Throwable $e) {
            Log::warning('CorporatePdfConverter: Error limpiando temporales', [
                'tmp_dir' => $tmpDir,
                'error' => $e->getMessage(),
            ]);
        }
    }
}

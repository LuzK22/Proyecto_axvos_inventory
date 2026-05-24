<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use ZipArchive;

class SafeOfficeFile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!($value instanceof \Illuminate\Http\UploadedFile)) {
            return;
        }

        $extension = strtolower($value->getClientOriginalExtension());
        if (!in_array($extension, ['xlsx', 'docx', 'pptx', 'ods'])) {
            return; // Permite que la regla mimes valide la extensión
        }

        $zip = new ZipArchive();
        if ($zip->open($value->getRealPath()) === true) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $filename = strtolower($zip->getNameIndex($i));
                // Buscar archivos sospechosos típicos de macros
                if (str_contains($filename, 'vbaproject.bin') || str_contains($filename, 'vba_project.bin') || str_ends_with($filename, '.vba')) {
                    $zip->close();
                    $fail('El archivo subido contiene macros (VBA) potencialmente inseguras y ha sido rechazado.');
                    return;
                }
            }
            $zip->close();
        } else {
            $fail('El archivo no pudo ser analizado correctamente. Puede estar protegido por contraseña o corrupto.');
        }
    }
}

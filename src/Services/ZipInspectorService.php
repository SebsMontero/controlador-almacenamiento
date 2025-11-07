<?php

namespace App\Services;

use ZipArchive;

class ZipInspectorService
{
    private FileValidationService $validationService;

    public function __construct()
    {
        $this->validationService = new FileValidationService();
    }

    /**
     * Inspeccionar el contenido de un archivo ZIP
     */
    public function inspect(string $zipPath): array
    {
        error_log("=== ZIP INSPECTOR START ===");
        error_log("Inspecting ZIP: " . $zipPath);
        error_log("File exists: " . (file_exists($zipPath) ? 'YES' : 'NO'));
        error_log("File size: " . (file_exists($zipPath) ? filesize($zipPath) : 0) . " bytes");
        
        $zip = new ZipArchive();
        $result = $zip->open($zipPath);
        
        error_log("ZipArchive open result: " . $result);
        error_log("ZipArchive status: " . $zip->getStatusString());
        
        if ($result !== true) {
            $errorMsg = $this->getZipError($result);
            error_log("❌ Cannot open ZIP: " . $errorMsg);
            
            return [
                'safe' => false,
                'message' => 'Error: No se pudo abrir el archivo ZIP - ' . $errorMsg
            ];
        }
        
        error_log("✅ ZIP opened successfully");
        error_log("Number of files in ZIP: " . $zip->numFiles);
        
        $blockedExtensions = $this->validationService->getBlockedExtensions();
        error_log("Blocked extensions: " . implode(', ', $blockedExtensions));
        
        $dangerousFiles = [];

        // Iterar sobre todos los archivos
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $filename = $stat['name'];
            
            error_log("Checking file {$i}: {$filename}");

            // Ignorar directorios
            if (substr($filename, -1) === '/') {
                error_log("  - Skipping directory");
                continue;
            }

            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            error_log("  - Extension: '{$extension}'");

            // Verificar si la extensión está bloqueada
            if (in_array($extension, $blockedExtensions)) {
                error_log("  - ❌ BLOCKED: {$filename} (.{$extension})");
                $dangerousFiles[] = $filename;
            } else {
                error_log("  - ✅ ALLOWED: {$filename} (.{$extension})");
            }
        }

        $zip->close();
        error_log("ZIP closed");

        if (!empty($dangerousFiles)) {
            $fileList = implode(', ', array_map(function($f) {
                return "'{$f}'";
            }, $dangerousFiles));
            
            error_log("❌ ZIP REJECTED - Dangerous files: " . $fileList);

            return [
                'safe' => false,
                'message' => "Error: El archivo ZIP contiene archivos no permitidos: {$fileList}",
                'dangerous_files' => $dangerousFiles
            ];
        }

        error_log("✅ ZIP APPROVED - No dangerous files found");
        return [
            'safe' => true,
            'message' => 'El archivo ZIP es seguro'
        ];
    }

private function getZipError(int $errorCode): string
{
    $errors = [
        ZipArchive::ER_EXISTS => 'El archivo ya existe',
        ZipArchive::ER_INCONS => 'ZIP inconsistente',
        ZipArchive::ER_INVAL => 'Argumento inválido', 
        ZipArchive::ER_MEMORY => 'Error de memoria',
        ZipArchive::ER_NOENT => 'Archivo no existe',
        ZipArchive::ER_NOZIP => 'No es un archivo ZIP',
        ZipArchive::ER_OPEN => 'No se puede abrir',
        ZipArchive::ER_READ => 'Error de lectura',
        ZipArchive::ER_SEEK => 'Error de seek',
    ];
    
    return $errors[$errorCode] ?? 'Error desconocido: ' . $errorCode;
}

    /**
     * Verificar si un archivo es ZIP
     */
    public function isZipFile(string $filename): bool
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        return $extension === 'zip';
    }
}
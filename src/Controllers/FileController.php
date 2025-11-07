<?php

namespace App\Controllers;

use App\Models\File;
use App\Services\FileValidationService;
use App\Services\QuotaService;
use App\Services\ZipInspectorService;

class FileController
{
    private File $fileModel;
    private FileValidationService $validationService;
    private QuotaService $quotaService;
    private ZipInspectorService $zipInspector;
    private string $uploadDir;

    public function __construct()
    {
        $this->initializeModels();
        $this->initializeServices();
        $this->initializeUploadDirectory();
    }

    private function initializeModels(): void
    {
        $this->fileModel = new File();
    }

    private function initializeServices(): void
    {
        $this->validationService = new FileValidationService();
        $this->quotaService = new QuotaService();
        $this->zipInspector = new ZipInspectorService();
    }

    private function initializeUploadDirectory(): void
    {
        $baseDir = realpath(__DIR__ . '/../../');
        
        $uploadPath = $_ENV['UPLOAD_DIR'] ?? 'public/uploads';
        $this->uploadDir = $baseDir . '/' . trim($uploadPath, '/');
        
        if (!is_dir($this->uploadDir)) {
            if (!mkdir($this->uploadDir, 0755, true)) {
                throw new \RuntimeException("No se pudo crear el directorio de uploads: {$this->uploadDir}");
            }
        }
        
        if (!is_writable($this->uploadDir)) {
            throw new \RuntimeException("El directorio de uploads no tiene permisos de escritura: {$this->uploadDir}");
        }
    }

    /**
     * Subir un archivo
     */
    public function upload(array $file, array $user): array
    {
        error_log("=== FILE CONTROLLER UPLOAD START ===");
        error_log("File data: " . print_r($file, true));
        
        // 1. Validar error de upload
        $uploadError = $this->validateUploadError($file);
        if ($uploadError) {
            error_log("Upload error: " . $uploadError['message']);
            return $uploadError;
        }
        error_log("✅ Upload error validation passed");

        // 2. Validación ZIP DIRECTA con $file original
        error_log("Checking if ZIP file: " . $file['name']);
        if ($this->zipInspector->isZipFile($file['name'])) {
            error_log("✅ Es archivo ZIP, validando contenido...");
            error_log("Tmp path: " . $file['tmp_name']);
            error_log("Tmp file exists: " . (file_exists($file['tmp_name']) ? 'YES' : 'NO'));
            
            // Validar que el archivo temporal existe
            if (!file_exists($file['tmp_name'])) {
                error_log("❌ Tmp file does not exist!");
                return [
                    'success' => false,
                    'message' => 'Error: Archivo temporal no encontrado'
                ];
            }
            
            $inspection = $this->zipInspector->inspect($file['tmp_name']);
            error_log("Inspection result: " . print_r($inspection, true));
            
            if (!$inspection['safe']) {
                error_log("❌ ZIP rejected: " . $inspection['message']);
                return [
                    'success' => false,
                    'message' => $inspection['message']
                ];
            }
            error_log("✅ ZIP approved");
        } else {
            error_log("❌ No es archivo ZIP, skip validation");
        }

        // 3. Extraer información del archivo
        $fileInfo = $this->extractFileInfo($file);
        error_log("File info: " . print_r($fileInfo, true));

        // 4. Validar tipo y tamaño de archivo
        $validationError = $this->validateFile($fileInfo);
        if ($validationError) {
            error_log("File validation error: " . $validationError['message']);
            return $validationError;
        }
        error_log("✅ File validation passed");

        // 5. Validar cuota
        $quotaError = $this->validateQuota($user, $fileInfo['size']);
        if ($quotaError) {
            error_log("Quota error: " . $quotaError['message']);
            return $quotaError;
        }
        error_log("✅ Quota validation passed");

        // 6. Guardar archivo físicamente
        $savedFile = $this->saveFile($fileInfo);
        if (!$savedFile['success']) {
            error_log("Save file error: " . $savedFile['message']);
            return $savedFile;
        }
        error_log("✅ File saved physically");

        // 7. Registrar en base de datos
        $fileId = $this->registerFileInDatabase($user['id'], $savedFile, $fileInfo);
        error_log("✅ File registered in DB with ID: " . $fileId);

        error_log("=== FILE UPLOAD SUCCESS ===");
        
        return [
            'success' => true,
            'message' => 'Archivo subido exitosamente',
            'file' => [
                'id' => $fileId,
                'filename' => $fileInfo['original_name'],
                'size' => $fileInfo['size']
            ]
        ];
    }

    private function validateUploadError(array $file): ?array
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return [
                'success' => false,
                'message' => $this->getUploadErrorMessage($file['error'])
            ];
        }
        return null;
    }

    private function getUploadErrorMessage(int $errorCode): string
    {
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'El archivo excede el tamaño máximo permitido por el servidor',
            UPLOAD_ERR_FORM_SIZE => 'El archivo excede el tamaño máximo permitido',
            UPLOAD_ERR_PARTIAL => 'El archivo se subió parcialmente',
            UPLOAD_ERR_NO_FILE => 'No se subió ningún archivo',
            UPLOAD_ERR_NO_TMP_DIR => 'Falta carpeta temporal',
            UPLOAD_ERR_CANT_WRITE => 'Error al escribir el archivo',
            UPLOAD_ERR_EXTENSION => 'Subida detenida por extensión de PHP'
        ];

        return $errors[$errorCode] ?? 'Error desconocido al subir el archivo';
    }

    private function extractFileInfo(array $file): array
    {
        return [
            'original_name' => basename($file['name']),
            'size' => $file['size'],
            'tmp_path' => $file['tmp_name'],
            'extension' => strtolower(pathinfo($file['name'], PATHINFO_EXTENSION))
        ];
    }

    private function validateFile(array $fileInfo): ?array
    {
        $validation = $this->validationService->validate($fileInfo['original_name'], $fileInfo['size']);
        
        if (!$validation['valid']) {
            return [
                'success' => false,
                'message' => $validation['message']
            ];
        }
        
        return null;
    }

    private function validateZipContent(array $fileInfo): ?array
    {
        if (!$this->zipInspector->isZipFile($fileInfo['original_name'])) {
            return null;
        }

        // ✅ VALIDACIÓN CRÍTICA: Verificar que tmp_name existe
        if (empty($fileInfo['tmp_name']) || !file_exists($fileInfo['tmp_name'])) {
            return [
                'success' => false,
                'message' => 'Error: No se puede validar el archivo ZIP en este momento'
            ];
        }

        $inspection = $this->zipInspector->inspect($fileInfo['tmp_name']);
        
        if (!$inspection['safe']) {
            return [
                'success' => false,
                'message' => $inspection['message']
            ];
        }
        
        return null;
    }

    private function validateQuota(array $user, int $fileSize): ?array
    {
        $quotaCheck = $this->quotaService->canUpload($user, $fileSize);
        
        if (!$quotaCheck['allowed']) {
            return [
                'success' => false,
                'message' => $quotaCheck['message']
            ];
        }
        
        return null;
    }

    private function saveFile(array $fileInfo): array
    {
        $uniqueFilename = $this->generateUniqueFilename($fileInfo['extension']);
        $destination = $this->uploadDir . '/' . $uniqueFilename;

        if (!move_uploaded_file($fileInfo['tmp_path'], $destination)) {
            return [
                'success' => false,
                'message' => 'Error al guardar el archivo en el servidor'
            ];
        }

        return [
            'success' => true,
            'unique_filename' => $uniqueFilename,
            'destination' => $destination
        ];
    }

    private function generateUniqueFilename(string $extension): string
    {
        return time() . '_' . uniqid() . '.' . $extension;
    }

    private function registerFileInDatabase(int $userId, array $savedFile, array $fileInfo): int
    {
        $mimeType = mime_content_type($savedFile['destination']);
        
        return $this->fileModel->create(
            $userId,
            $savedFile['unique_filename'],
            $fileInfo['original_name'],
            $fileInfo['size'],
            $mimeType
        );
    }

    /**
     * Obtener archivos del usuario
     */
    public function getUserFiles(int $userId): array
    {
        $files = $this->fileModel->getByUserId($userId);
        
        foreach ($files as &$file) {
            $file['size_formatted'] = $this->quotaService->formatBytes($file['size']);
        }
        
        return $files;
    }

    /**
     * Eliminar archivo
     */
    public function delete(int $fileId, int $userId): array
    {
        $file = $this->fileModel->findById($fileId);

        if (!$file) {
            return [
                'success' => false,
                'message' => 'Archivo no encontrado'
            ];
        }

        if ($file['user_id'] !== $userId) {
            return [
                'success' => false,
                'message' => 'No tienes permiso para eliminar este archivo'
            ];
        }

        $filePath = $this->uploadDir . '/' . $file['filename'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        $this->fileModel->delete($fileId);

        return [
            'success' => true,
            'message' => 'Archivo eliminado exitosamente'
        ];
    }

    /**
     * Obtener todos los archivos (admin)
     */
    public function getAllFiles(): array
    {
        $files = $this->fileModel->getAll();
        
        foreach ($files as &$file) {
            $file['size_formatted'] = $this->quotaService->formatBytes($file['size']);
        }
        
        return $files;
    }
}
<?php

namespace App\Services;

use App\Models\Setting;

class FileValidationService
{
    private Setting $settingModel;

    public function __construct()
    {
        $this->settingModel = new Setting();
    }

    /**
     * Validar si la extensión del archivo está permitida
     */
    public function validateExtension(string $filename): array
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $blockedExtensions = $this->settingModel->getBlockedExtensions();

        if (in_array($extension, $blockedExtensions)) {
            return [
                'valid' => false,
                'message' => "Error: El tipo de archivo '.{$extension}' no está permitido"
            ];
        }

        return ['valid' => true];
    }

    /**
     * Validar el tamaño máximo del archivo
     */
    public function validateSize(int $fileSize): array
    {
        $maxSizeMB = $this->settingModel->getMaxFileSizeMB();
        $maxSizeBytes = $maxSizeMB * 1024 * 1024;

        if ($fileSize > $maxSizeBytes) {
            return [
                'valid' => false,
                'message' => "Error: El archivo excede el tamaño máximo permitido de {$maxSizeMB} MB"
            ];
        }

        return ['valid' => true];
    }

    /**
     * Validar archivo completo
     */
    public function validate(string $filename, int $fileSize): array
    {
        // Validar extensión
        $extensionCheck = $this->validateExtension($filename);
        if (!$extensionCheck['valid']) {
            return $extensionCheck;
        }

        // Validar tamaño
        $sizeCheck = $this->validateSize($fileSize);
        if (!$sizeCheck['valid']) {
            return $sizeCheck;
        }

        return ['valid' => true];
    }

    /**
     * Obtener extensiones bloqueadas
     */
    public function getBlockedExtensions(): array
    {
        return $this->settingModel->getBlockedExtensions();
    }

    /**
     * Actualizar extensiones bloqueadas
     */
    public function updateBlockedExtensions(array $extensions): bool
    {
        return $this->settingModel->setBlockedExtensions($extensions);
    }
}
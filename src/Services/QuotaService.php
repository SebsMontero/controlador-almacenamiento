<?php

namespace App\Services;

use PDO;
use App\Database\Database;


/**
 * Servicio encargado de gestionar las cuotas de almacenamiento de los usuarios.
 */
class QuotaService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = (new Database())->getConnection();
    }

    /**
     * Verifica si el usuario puede subir un archivo según su cuota disponible.
     *
     * @param array $user 
     * @param int $fileSizeBytes 
     * @return array 
     */
    public function canUpload(array $user, int $fileSizeBytes): array
    {
        $quotaMB = $this->getUserQuotaLimit($user);
        $quotaBytes = $quotaMB * 1024 * 1024;

        $stmt = $this->db->prepare("SELECT SUM(size) AS used FROM files WHERE user_id = ?");
        $stmt->execute([$user['id']]);
        $usedBytes = (int) $stmt->fetchColumn();

        if (($usedBytes + $fileSizeBytes) > $quotaBytes) {
            $available = $quotaBytes - $usedBytes;
            return [
                'allowed' => false,
                'message' => 'Has superado tu límite de almacenamiento. Espacio disponible: ' . $this->formatBytes($available)
            ];
        }

        return [
            'allowed' => true,
            'message' => 'Espacio suficiente disponible'
        ];
    }

    /**
     * Obtiene el límite de cuota de un usuario (en MB).
     * Prioriza en este orden: cuota personalizada > grupo > global.
     */
    public function getUserQuotaLimit(array $user): int
    {
        if (!empty($user['custom_quota'])) {
            return (int) $user['custom_quota'];
        }

        if (!empty($user['group_id'])) {
            $stmt = $this->db->prepare("SELECT quota_limit FROM `groups` WHERE id = ?");
            $stmt->execute([$user['group_id']]);
            $groupQuota = $stmt->fetchColumn();
            if (!empty($groupQuota)) {
                return (int) $groupQuota;
            }
        }

        $stmt = $this->db->prepare("SELECT setting_value FROM settings WHERE setting_key = 'default_quota_mb'");
        $stmt->execute();
        $globalQuota = $stmt->fetchColumn();

        return (int) ($globalQuota ?? 10);
    }

    /**
     * Devuelve el uso total actual de almacenamiento de un usuario (en bytes)
     */
    public function getUserStorageUsage(int $userId): int
    {
        $stmt = $this->db->prepare("SELECT SUM(size) FROM files WHERE user_id = ?");
        $stmt->execute([$userId]);
        $result = $stmt->fetchColumn();
        return (int) ($result ?? 0);
    }

    /**
     * Formatea bytes en una unidad legible (KB, MB, GB, etc.)
     */
    public function formatBytes(int $bytes, int $precision = 2): string
    {
        if ($bytes <= 0) {
            return '0 Bytes';
        }

        $units = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
        $pow = floor(log($bytes, 1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= (1 << (10 * $pow));

        return round($bytes, $precision) . ' ' . $units[$pow];
    }

}

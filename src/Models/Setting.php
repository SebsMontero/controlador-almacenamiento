<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class Setting
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function get(string $key): ?string
    {
        $stmt = $this->db->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        
        return $result ? $result['setting_value'] : null;
    }

    public function set(string $key, string $value): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO settings (setting_key, setting_value) 
             VALUES (?, ?) 
             ON DUPLICATE KEY UPDATE setting_value = ?, updated_at = CURRENT_TIMESTAMP"
        );
        
        return $stmt->execute([$key, $value, $value]);
    }

    public function getAll(): array
    {
        $stmt = $this->db->query("SELECT * FROM settings ORDER BY setting_key");
        return $stmt->fetchAll();
    }

    public function getBlockedExtensions(): array
    {
        $extensions = $this->get('blocked_extensions');
        return $extensions ? explode(',', $extensions) : [];
    }

    public function setBlockedExtensions(array $extensions): bool
    {
        $value = implode(',', array_map('trim', $extensions));
        return $this->set('blocked_extensions', $value);
    }

    public function getDefaultQuotaMB(): int
    {
        return (int) ($this->get('default_quota_mb') ?? 10);
    }

    public function getMaxFileSizeMB(): int
    {
        return (int) ($this->get('max_file_size_mb') ?? 50);
    }
}
<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class File
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function create(int $userId, string $filename, string $originalFilename, int $size, string $mimeType): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO files (user_id, filename, original_filename, size, mime_type) 
             VALUES (?, ?, ?, ?, ?)"
        );
        
        $stmt->execute([$userId, $filename, $originalFilename, $size, $mimeType]);
        
        return (int) $this->db->lastInsertId();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM files WHERE id = ?");
        $stmt->execute([$id]);
        $file = $stmt->fetch();
        
        return $file ?: null;
    }

    public function getByUserId(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM files WHERE user_id = ? ORDER BY uploaded_at DESC"
        );
        $stmt->execute([$userId]);
        
        return $stmt->fetchAll();
    }

    public function getTotalSizeByUser(int $userId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(size), 0) as total FROM files WHERE user_id = ?"
        );
        $stmt->execute([$userId]);
        $result = $stmt->fetch();
        
        return (int) $result['total'];
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM files WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function deleteByUserId(int $userId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM files WHERE user_id = ?");
        return $stmt->execute([$userId]);
    }

    public function getAll(): array
    {
        $stmt = $this->db->query(
            "SELECT f.*, u.username, u.email 
             FROM files f 
             INNER JOIN users u ON f.user_id = u.id 
             ORDER BY f.uploaded_at DESC"
        );
        
        return $stmt->fetchAll();
    }

    public function getStorageStats(): array
    {
        $stmt = $this->db->query(
            "SELECT 
                COUNT(*) as total_files,
                COALESCE(SUM(size), 0) as total_size,
                COUNT(DISTINCT user_id) as users_with_files
             FROM files"
        );
        
        return $stmt->fetch();
    }
}
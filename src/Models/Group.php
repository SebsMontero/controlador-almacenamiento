<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class Group
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM `groups` WHERE id = ?");
        $stmt->execute([$id]);
        $group = $stmt->fetch();
        
        return $group ?: null;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query("SELECT * FROM `groups` ORDER BY name");
        return $stmt->fetchAll();
    }

    public function create(string $name, ?int $quotaLimit = null): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO `groups` (name, quota_limit) VALUES (?, ?)"
        );
        
        $stmt->execute([$name, $quotaLimit]);
        
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $name, ?int $quotaLimit = null): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE `groups` SET name = ?, quota_limit = ? WHERE id = ?"
        );
        
        return $stmt->execute([$name, $quotaLimit, $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM `groups` WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getMembersCount(int $groupId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM users WHERE group_id = ?");
        $stmt->execute([$groupId]);
        $result = $stmt->fetch();
        
        return (int) $result['count'];
    }
}
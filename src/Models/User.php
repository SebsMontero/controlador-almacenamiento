<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class User
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.*, g.name as group_name, g.quota_limit as group_quota 
             FROM users u 
             LEFT JOIN `groups` g ON u.group_id = g.id 
             WHERE u.email = ?"
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.*, g.name as group_name, g.quota_limit as group_quota 
             FROM users u 
             LEFT JOIN `groups` g ON u.group_id = g.id 
             WHERE u.id = ?"
        );
        $stmt->execute([$id]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query(
            "SELECT u.*, g.name as group_name 
             FROM users u 
             LEFT JOIN `groups` g ON u.group_id = g.id 
             ORDER BY u.created_at DESC"
        );
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO users (username, email, password, role, group_id, custom_quota) 
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);

        $stmt->execute([
            $data['username'],
            $data['email'],
            $hashedPassword,
            $data['role'] ?? 'user',
            $data['group_id'] ?? null,
            $data['custom_quota'] ?? null
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $fields = [];
        $values = [];

        if (isset($data['username'])) {
            $fields[] = "username = ?";
            $values[] = $data['username'];
        }
        if (isset($data['email'])) {
            $fields[] = "email = ?";
            $values[] = $data['email'];
        }
        if (isset($data['password'])) {
            $fields[] = "password = ?";
            $values[] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        if (isset($data['role'])) {
            $fields[] = "role = ?";
            $values[] = $data['role'];
        }
        if (array_key_exists('group_id', $data)) {
            $fields[] = "group_id = ?";
            $values[] = $data['group_id'];
        }
        if (array_key_exists('custom_quota', $data)) {
            $fields[] = "custom_quota = ?";
            $values[] = $data['custom_quota'];
        }

        if (empty($fields)) {
            return false;
        }

        $values[] = $id;
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($values);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM users WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
}

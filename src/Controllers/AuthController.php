<?php

namespace App\Controllers;

use App\Models\User;

class AuthController
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    public function login(string $email, string $password): array
    {
        // Validar entrada
        if (empty($email) || empty($password)) {
            return [
                'success' => false,
                'message' => 'Email y contraseña son requeridos'
            ];
        }

        // Buscar usuario
        $user = $this->userModel->findByEmail($email);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'Credenciales inválidas'
            ];
        }

        // Verificar contraseña
        if (!$this->userModel->verifyPassword($password, $user['password'])) {
            return [
                'success' => false,
                'message' => 'Credenciales inválidas'
            ];
        }

        // Crear sesión
        $this->createSession($user);

        return [
            'success' => true,
            'message' => 'Inicio de sesión exitoso',
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'role' => $user['role']
            ]
        ];
    }

    public function logout(): void
    {
        session_destroy();
        session_start(); // Reiniciar para evitar errores
    }

    private function createSession(array $user): void
    {
        $_SESSION['user'] = [
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role'],
            'group_id' => $user['group_id'],
            'group_name' => $user['group_name'],
            'custom_quota' => $user['custom_quota'],
            'group_quota' => $user['group_quota']
        ];

        // Regenerar ID de sesión para seguridad
        session_regenerate_id(true);
    }

    public function isAuthenticated(): bool
    {
        return isset($_SESSION['user']);
    }

    public function isAdmin(): bool
    {
        return $this->isAuthenticated() && $_SESSION['user']['role'] === 'admin';
    }

    public function getCurrentUser(): ?array
    {
        return $_SESSION['user'] ?? null;
    }
}
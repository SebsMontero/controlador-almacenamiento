<?php

namespace App\Middleware;

use App\Controllers\AuthController;

class AuthMiddleware
{
    private AuthController $authController;

    public function __construct()
    {
        $this->authController = new AuthController();
    }

    public function requireAuth(): void
    {
        if (!$this->authController->isAuthenticated()) {
            if ($this->isAjaxRequest()) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['error' => 'No autenticado']);
                exit;
            }
            
            header('Location: /login.php');
            exit;
        }
    }

    public function requireAdmin(): void
    {
        $this->requireAuth();
        
        if (!$this->authController->isAdmin()) {
            if ($this->isAjaxRequest()) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Acceso denegado']);
                exit;
            }
            
            http_response_code(403);
            die('Acceso denegado: Se requieren permisos de administrador');
        }
    }

    public function redirectIfAuthenticated(): void
    {
        if ($this->authController->isAuthenticated()) {
            $user = $this->authController->getCurrentUser();
            
            if ($user['role'] === 'admin') {
                header('Location: /admin.php');
            } else {
                header('Location: /dashboard.php');
            }
            exit;
        }
    }

    private function isAjaxRequest(): bool
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) 
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
}
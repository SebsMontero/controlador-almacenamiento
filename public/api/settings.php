<?php

require_once __DIR__ . '/../../src/Config/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Controllers\AdminController;

header('Content-Type: application/json');

// Verificar autenticación de admin
$middleware = new AuthMiddleware();
$middleware->requireAdmin();

$adminController = new AdminController();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Obtener toda la configuración
        $settings = $adminController->getSettings();
        $stats = $adminController->getDashboardStats();
        
        echo json_encode([
            'success' => true,
            'settings' => $settings,
            'stats' => $stats
        ]);
        break;

    case 'PUT':
        // Actualizar configuración
        $input = json_decode(file_get_contents('php://input'), true);
        $key = $input['key'] ?? null;
        $value = $input['value'] ?? null;
        
        if (!$key || $value === null) {
            http_response_code(400);
            echo json_encode(['error' => 'Clave y valor son requeridos']);
            exit;
        }

        // Manejo especial para extensiones bloqueadas
        if ($key === 'blocked_extensions') {
            $result = $adminController->updateBlockedExtensions($value);
        } else {
            $result = $adminController->updateSetting($key, $value);
        }
        
        http_response_code($result['success'] ? 200 : 400);
        echo json_encode($result);
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        break;
}
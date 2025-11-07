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
        // Listar grupos
        $groups = $adminController->getGroups();
        echo json_encode(['success' => true, 'groups' => $groups]);
        break;

    case 'POST':
        // Crear grupo
        $input = json_decode(file_get_contents('php://input'), true);
        
        $data = [
            'name' => $input['name'] ?? '',
            'quota_limit' => !empty($input['quota_limit']) ? (int) $input['quota_limit'] : null
        ];
        
        $result = $adminController->createGroup($data);
        http_response_code($result['success'] ? 201 : 400);
        echo json_encode($result);
        break;

    case 'PUT':
        // Actualizar grupo
        $input = json_decode(file_get_contents('php://input'), true);
        $groupId = $input['id'] ?? null;
        
        if (!$groupId) {
            http_response_code(400);
            echo json_encode(['error' => 'ID de grupo requerido']);
            exit;
        }
        
        $data = [
            'name' => $input['name'] ?? '',
            'quota_limit' => !empty($input['quota_limit']) ? (int) $input['quota_limit'] : null
        ];
        
        $result = $adminController->updateGroup($groupId, $data);
        http_response_code($result['success'] ? 200 : 400);
        echo json_encode($result);
        break;

    case 'DELETE':
        // Eliminar grupo
        $input = json_decode(file_get_contents('php://input'), true);
        $groupId = $input['id'] ?? null;
        
        if (!$groupId) {
            http_response_code(400);
            echo json_encode(['error' => 'ID de grupo requerido']);
            exit;
        }
        
        $result = $adminController->deleteGroup($groupId);
        http_response_code($result['success'] ? 200 : 400);
        echo json_encode($result);
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        break;
}
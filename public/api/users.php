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
        // Listar usuarios
        $users = $adminController->getUsers();
        echo json_encode(['success' => true, 'users' => $users]);
        break;

    case 'POST':
        // Crear usuario
        $input = json_decode(file_get_contents('php://input'), true);
        
        $data = [
            'username' => $input['username'] ?? '',
            'email' => $input['email'] ?? '',
            'password' => $input['password'] ?? '',
            'role' => $input['role'] ?? 'user',
            'group_id' => !empty($input['group_id']) ? (int) $input['group_id'] : null,
            'custom_quota' => !empty($input['custom_quota']) ? (int) $input['custom_quota'] : null
        ];
        
        $result = $adminController->createUser($data);
        http_response_code($result['success'] ? 201 : 400);
        echo json_encode($result);
        break;

    case 'PUT':
        // Actualizar usuario
        $input = json_decode(file_get_contents('php://input'), true);
        $userId = $input['id'] ?? null;
        
        if (!$userId) {
            http_response_code(400);
            echo json_encode(['error' => 'ID de usuario requerido']);
            exit;
        }
        
        $data = [];
        if (isset($input['username'])) $data['username'] = $input['username'];
        if (isset($input['email'])) $data['email'] = $input['email'];
        if (!empty($input['password'])) $data['password'] = $input['password'];
        if (isset($input['role'])) $data['role'] = $input['role'];
        if (array_key_exists('group_id', $input)) {
            $data['group_id'] = !empty($input['group_id']) ? (int) $input['group_id'] : null;
        }
        if (array_key_exists('custom_quota', $input)) {
            $data['custom_quota'] = !empty($input['custom_quota']) ? (int) $input['custom_quota'] : null;
        }
        
        $result = $adminController->updateUser($userId, $data);
        http_response_code($result['success'] ? 200 : 400);
        echo json_encode($result);
        break;

    case 'DELETE':
        // Eliminar usuario
        $input = json_decode(file_get_contents('php://input'), true);
        $userId = $input['id'] ?? null;
        
        if (!$userId) {
            http_response_code(400);
            echo json_encode(['error' => 'ID de usuario requerido']);
            exit;
        }
        
        $result = $adminController->deleteUser($userId);
        http_response_code($result['success'] ? 200 : 400);
        echo json_encode($result);
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        break;
}
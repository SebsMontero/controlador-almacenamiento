<?php

require_once __DIR__ . '/../../src/Config/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Controllers\FileController;
use App\Controllers\AuthController;

header('Content-Type: application/json');

// Verificar autenticación
$middleware = new AuthMiddleware();
$middleware->requireAuth();

// Solo DELETE
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

// Obtener ID del archivo
$input = json_decode(file_get_contents('php://input'), true);
$fileId = $input['file_id'] ?? null;

if (!$fileId) {
    http_response_code(400);
    echo json_encode(['error' => 'ID de archivo requerido']);
    exit;
}

$authController = new AuthController();
$user = $authController->getCurrentUser();

$fileController = new FileController();
$result = $fileController->delete($fileId, $user['id']);

http_response_code($result['success'] ? 200 : 400);
echo json_encode($result);
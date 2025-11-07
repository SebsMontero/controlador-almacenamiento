<?php

require_once __DIR__ . '/../../src/Config/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Controllers\FileController;
use App\Controllers\AuthController;

header('Content-Type: application/json');

// Verificar autenticación
$middleware = new AuthMiddleware();
$middleware->requireAuth();

// Solo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

// Verificar que hay un archivo
if (!isset($_FILES['file'])) {
    http_response_code(400);
    echo json_encode(['error' => 'No se recibió ningún archivo']);
    exit;
}

$authController = new AuthController();
$user = $authController->getCurrentUser();

$fileController = new FileController();
$result = $fileController->upload($_FILES['file'], $user);

http_response_code($result['success'] ? 200 : 400);
echo json_encode($result);
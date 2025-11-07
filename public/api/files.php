<?php

require_once __DIR__ . '/../../src/Config/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Controllers\FileController;
use App\Controllers\AuthController;
use App\Services\QuotaService;

header('Content-Type: application/json');

// Verificar autenticación
$middleware = new AuthMiddleware();
$middleware->requireAuth();

// Solo GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

$authController = new AuthController();
$user = $authController->getCurrentUser();

$fileController = new FileController();
$quotaService = new QuotaService();

$files = $fileController->getUserFiles($user['id']);

// Usar métodos que SÍ existen en QuotaService
$usedBytes = $quotaService->getUserStorageUsage($user['id']);
$quotaMB = $quotaService->getUserQuotaLimit($user);
$quotaBytes = $quotaMB * 1024 * 1024;
$availableBytes = max(0, $quotaBytes - $usedBytes);
$usagePercentage = $quotaBytes > 0 ? ($usedBytes / $quotaBytes) * 100 : 0;

$quotaInfo = [
    'used_bytes' => $usedBytes,
    'used_formatted' => $quotaService->formatBytes($usedBytes),
    'total_bytes' => $quotaBytes,
    'total_formatted' => $quotaService->formatBytes($quotaBytes),
    'available_bytes' => $availableBytes,
    'available_formatted' => $quotaService->formatBytes($availableBytes),
    'usage_percentage' => round($usagePercentage, 2),
    'quota_mb' => $quotaMB
];

echo json_encode([
    'success' => true,
    'files' => $files,
    'quota' => $quotaInfo
]);
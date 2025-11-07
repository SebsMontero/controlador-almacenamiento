<?php
require_once __DIR__ . '/../src/Config/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Controllers\AuthController;

$middleware = new AuthMiddleware();
$middleware->requireAuth();

$authController = new AuthController();
$user = $authController->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Storage Controller</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <nav class="navbar">
            <h1>📁 Storage Controller</h1>
            <div class="user-info">
                <span>👤 <?php echo htmlspecialchars($user['username']); ?></span>
                <?php if ($user['group_name']): ?>
                    <span>👥 <?php echo htmlspecialchars($user['group_name']); ?></span>
                <?php endif; ?>
                <a href="/logout.php" class="btn-logout">Cerrar Sesión</a>
            </div>
        </nav>

        <div class="main-content">
            <!-- Información de Cuota -->
            <div class="card">
                <h2>📊 Mi Almacenamiento</h2>
                <div class="quota-info" id="quotaInfo">
                    <p>Cargando información...</p>
                </div>
            </div>

            <!-- Formulario de Subida -->
            <div class="card">
                <h2>⬆️ Subir Archivo</h2>
                <form id="uploadForm" class="file-upload-form">
                    <input type="file" id="fileInput" name="file" required>
                    <div id="uploadMessage" style="display: none; margin: 16px 0;"></div>
                    <button type="submit" class="btn btn-primary" id="uploadBtn">
                        Subir Archivo
                    </button>
                </form>
            </div>

            <!-- Lista de Archivos -->
            <div class="card">
                <h2>📄 Mis Archivos</h2>
                <div id="filesList">
                    <p>Cargando archivos...</p>
                </div>
            </div>
        </div>
    </div>

    <script src="/assets/js/dashboard.js"></script>
</body>
</html>
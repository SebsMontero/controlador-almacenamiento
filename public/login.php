<?php
require_once __DIR__ . '/../src/Config/bootstrap.php';

use App\Middleware\AuthMiddleware;

$middleware = new AuthMiddleware();
$middleware->redirectIfAuthenticated();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Storage Controller</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <h1>Storage Controller</h1>
            <p class="subtitle">Gestor de Archivos Seguro</p>
            
            <form id="loginForm">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required autofocus>
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <div id="errorMessage" class="error-message" style="display: none;"></div>
                
                <button type="submit" class="btn btn-primary" id="loginBtn">
                    Iniciar Sesión
                </button>
            </form>
            
            <div class="demo-credentials">
                <p><strong>Credenciales de prueba:</strong></p>
                <p>Admin: admin@test.com / password123</p>
                <p>Usuario: user1@test.com / password123</p>
            </div>
        </div>
    </div>
    
    <script src="/assets/js/login.js"></script>
</body>
</html>
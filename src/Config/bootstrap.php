<?php

session_start();

// Autoload manual de clases
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
});

// Cargar variables de entorno manualmente
$envFile = __DIR__ . '/../../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            
            if (!array_key_exists($name, $_ENV)) {
                $_ENV[$name] = $value;
                putenv("$name=$value");
            }
        }
    }
}

// Configurar zona horaria
date_default_timezone_set('America/Bogota');

// Función helper para redireccionar
function redirect(string $path): void
{
    header("Location: {$path}");
    exit;
}

// Función helper para obtener usuario actual
function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

// Función helper para verificar si es admin
function isAdmin(): bool
{
    $user = currentUser();
    return $user && $user['role'] === 'admin';
}

// Función helper para requerir autenticación
function requireAuth(): void
{
    if (!currentUser()) {
        redirect('/login.php');
    }
}

// Función helper para requerir rol admin
function requireAdmin(): void
{
    requireAuth();
    if (!isAdmin()) {
        http_response_code(403);
        die('Acceso denegado');
    }
}
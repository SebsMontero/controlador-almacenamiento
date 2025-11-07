<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

// Cargar variables de entorno
$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

try {
    // Conexión sin especificar base de datos para poder crearla
    $host = $_ENV['DB_HOST'];
    $port = $_ENV['DB_PORT'];
    $user = $_ENV['DB_USER'];
    $pass = $_ENV['DB_PASS'];
    
    $pdo = new PDO("mysql:host={$host};port={$port}", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Leer y ejecutar el archivo SQL
    $sql = file_get_contents(__DIR__ . '/migration.sql');
    
    // Ejecutar cada statement
    $pdo->exec($sql);
    
    echo "✅ Migración ejecutada exitosamente\n";
    echo "📝 Credenciales de prueba:\n";
    echo "   Admin: admin@test.com / password123\n";
    echo "   Usuario1: user1@test.com / password123 (Grupo Marketing)\n";
    echo "   Usuario2: user2@test.com / password123 (Grupo Desarrolladores, cuota custom 30MB)\n";
    
} catch (PDOException $e) {
    echo "❌ Error en la migración: " . $e->getMessage() . "\n";
    exit(1);
}
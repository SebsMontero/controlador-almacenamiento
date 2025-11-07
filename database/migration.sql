-- Base de datos: storage_controller
CREATE DATABASE IF NOT EXISTS storage_controller CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE storage_controller;

-- Tabla de grupos
CREATE TABLE IF NOT EXISTS `groups` (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    quota_limit INT NULL COMMENT 'Cuota en MB, NULL = usa límite global',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabla de usuarios
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    group_id INT NULL,
    custom_quota INT NULL COMMENT 'Cuota personalizada en MB, NULL = usa cuota de grupo o global',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Tabla de archivos
CREATE TABLE IF NOT EXISTS files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    filename VARCHAR(255) NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    size BIGINT NOT NULL COMMENT 'Tamaño en bytes',
    mime_type VARCHAR(100),
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB;

-- Tabla de configuración
CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT NOT NULL,
    description VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Insertar configuración por defecto
INSERT IGNORE INTO settings (setting_key, setting_value, description) VALUES
('default_quota_mb', '10', 'Cuota de almacenamiento global por defecto en MB'),
('blocked_extensions', 'exe,bat,js,php,sh,cmd,msi,app,dmg,deb,rpm,jar,vbs,ps1', 'Extensiones de archivo prohibidas separadas por comas'),
('max_file_size_mb', '50', 'Tamaño máximo de archivo individual en MB');

-- Crear grupos de prueba
INSERT IGNORE INTO `groups` (id, name, quota_limit) VALUES
(1, 'Marketing', 15),
(2, 'Desarrolladores', 25);

-- Crear usuarios de prueba
INSERT IGNORE INTO users (username, email, password, role, group_id, custom_quota) VALUES
('admin', 'admin@test.com', '$2y$10$brqtyaqAXmnqMbEa9vEAxOWxQZ0n4GnrJhWXS/e5rnQQKHVv4y0uu', 'admin', NULL, NULL),
('usuario1', 'user1@test.com', '$2y$10$brqtyaqAXmnqMbEa9vEAxOWxQZ0n4GnrJhWXS/e5rnQQKHVv4y0uu', 'user', 1, NULL),
('usuario2', 'user2@test.com', '$2y$10$brqtyaqAXmnqMbEa9vEAxOWxQZ0n4GnrJhWXS/e5rnQQKHVv4y0uu', 'user', 2, 30);
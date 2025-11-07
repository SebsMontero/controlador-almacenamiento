<?php
require_once __DIR__ . '/../vendor/autoload.php';

require_once __DIR__ . '/../src/Config/bootstrap.php';

use App\Controllers\AuthController;

session_start();

$authController = new AuthController();

if (!$authController->isAuthenticated()) {
    header('Location: /login.php');
    exit;
}

$user = $authController->getCurrentUser();

if ($user['role'] === 'admin') {
    header('Location: /admin.php');
} else {
    header('Location: /dashboard.php');
}
exit;

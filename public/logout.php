<?php
require_once __DIR__ . '/../src/Config/bootstrap.php';

use App\Controllers\AuthController;

$authController = new AuthController();
$authController->logout();

header('Location: /login.php');
exit;
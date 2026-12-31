<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Controllers/AuthController.php';

$database = getDatabaseConnection();

$authService = new AuthService($database);
$authController = new AuthController($authService);

$result = $authController->register();

require_once __DIR__ . '/../views/pages/register.php';
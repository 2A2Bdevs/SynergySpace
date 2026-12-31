<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Controllers/AuthController.php';

try {
    $database = getDatabaseConnection();

    $authService = new AuthService($database);
    $authController = new AuthController($authService);

    $result = $authController->login();

    if ($result['success'] === true) {
        header('Location: /SynergySpace/public/profile.php');
        exit;
    }

    require_once __DIR__ . '/../views/pages/login.php';

} catch (Throwable $exception) {
    http_response_code(500);

    echo '<h1>Login error</h1>';
    echo '<pre>';
    echo htmlspecialchars(
        $exception->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    );
    echo '</pre>';
}
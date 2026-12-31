<?php
declare(strict_types=1);

class AuthMiddleware
{
    public static function requireLogin(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        if (empty($_SESSION['user_id'])) {
            header('Location: /SynergySpace/public/login.php');
            exit;
        }
    }

    public static function userId(): int
    {
        self::requireLogin();

        return (int) $_SESSION['user_id'];
    }
}
<?php
declare(strict_types=1);

require_once __DIR__ . '/../Helpers/AuthSession.php';
require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/../Services/EmailService.php';
require_once __DIR__ . '/../../config/database.php';

class AuthMiddleware
{
    public static function currentUser(): ?array
    {
        AuthSession::start();
        if (empty($_SESSION['user_id']) || ($_SESSION['verified_member'] ?? false) !== true) {
            // Older sessions created before this phase must log in again.
            unset($_SESSION['user_id'], $_SESSION['email'], $_SESSION['verified_member']);
            return null;
        }

        $user = (new User(getDatabaseConnection()))->findById((int) $_SESSION['user_id']);
        // Validate account status and verification at the server on protected requests.
        if (!$user || $user['account_status'] !== 'active' || !EmailService::verificationAccepted($user)) {
            unset($_SESSION['user_id'], $_SESSION['email'], $_SESSION['verified_member']);
            return null;
        }
        return $user;
    }

    public static function requireLogin(): void
    {
        if (self::currentUser() === null) {
            $page = AuthSession::pending() !== null ? 'verify-email.php' : 'login.php';
            header('Location: /SynergySpace/public/' . $page, true, 303);
            exit;
        }
    }

    public static function userId(): int
    {
        self::requireLogin();
        return (int) $_SESSION['user_id'];
    }
}

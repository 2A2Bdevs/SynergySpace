<?php
declare(strict_types=1);

require_once __DIR__ . '/AuthMiddleware.php';

class AdminMiddleware
{
    public static function isAdmin(int $userId, ?PDO $database = null): bool
    {
        $database ??= getDatabaseConnection();
        $statement = $database->prepare(
            "SELECT 1 FROM user_roles ur
             JOIN roles r ON r.role_id = ur.role_id
             WHERE ur.user_id = ? AND r.role_name = 'admin' LIMIT 1"
        );
        $statement->execute([$userId]);
        return $statement->fetchColumn() !== false;
    }

    public static function requireAdmin(): array
    {
        AuthMiddleware::requireLogin();
        $user = AuthMiddleware::currentUser();
        if (!$user || !self::isAdmin((int) $user['user_id'])) {
            http_response_code(403);
            exit('Access denied. Administrator permissions are required.');
        }
        return $user;
    }
}

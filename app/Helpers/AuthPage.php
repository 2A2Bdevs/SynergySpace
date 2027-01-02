<?php
declare(strict_types=1);

require_once __DIR__ . '/../Controllers/AuthController.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';

class AuthPage
{
    public static function noStore(): void
    {
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
    }

    public static function redirect(string $page): void
    {
        // Only internal, fixed routes may be used.
        if (!in_array($page, ['index.php', 'login.php', 'register.php', 'verify-email.php', 'account-restriction.php'], true)) {
            throw new InvalidArgumentException('Invalid redirect.');
        }
        header('Location: /SynergySpace/public/' . $page, true, 303);
        exit;
    }

    public static function render(string $action, string $title, string $view): void
    {
        AuthSession::start();
        self::noStore();
        $pageTitle = $title;
        $pageStylesheet = 'auth.css';
        try {
            if (AuthMiddleware::currentUser() !== null) {
                self::redirect('index.php');
            }
            $controller = AuthController::fromDatabase(getDatabaseConnection());
            $result = match ($action) {
                'register' => $controller->register(),
                'login' => $controller->login(),
                'verify' => $controller->verify(),
                default => throw new InvalidArgumentException('Invalid authentication page.')
            };
            if ($result['redirect'] !== null) {
                self::redirect($result['redirect']);
            }
        } catch (Throwable $exception) {
            http_response_code(503);
            error_log('SynergySpace authentication page failed: ' . get_class($exception));
            $result = ['success' => false, 'message' => 'Authentication is unavailable. Check MySQL and the Phase 3 database migration.'];
        }
        require __DIR__ . '/../../views/layouts/public-header.php';
        require __DIR__ . '/../../views/pages/' . $view;
        require __DIR__ . '/../../views/layouts/footer.php';
    }
}

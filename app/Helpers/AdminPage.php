<?php
declare(strict_types=1);

require_once __DIR__ . '/../Controllers/AdminUserController.php';
require_once __DIR__ . '/../Middleware/AdminMiddleware.php';

class AdminPage
{
    public static function render(string $page): void
    {
        AuthSession::start();
        header('Cache-Control: no-store, private');
        try {
            $admin = AdminMiddleware::requireAdmin();
            $service = new AdminUserService(getDatabaseConnection(), (int) $admin['user_id']);
            $controller = new AdminUserController($service);
            $pageStylesheet = 'admin.css';
            $flash = AdminUserController::flash();

            // Only the user-detail endpoint accepts account mutation POSTs.
            if ($page === 'user') {
                $controller->handleAction();
            } elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
                http_response_code(405);
                exit('Method not allowed.');
            }

            if ($page === 'dashboard') {
                $pageTitle = 'Administration | SynergySpace';
                $statistics = $service->statistics();
                $view = 'dashboard.php';
            } elseif ($page === 'users') {
                $pageTitle = 'Manage users | SynergySpace';
                $search = is_string($_GET['q'] ?? null) ? substr(trim($_GET['q']), 0, 150) : '';
                $pageNumber = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
                $result = $service->list($search, $pageNumber);
                $view = 'users.php';
            } elseif ($page === 'user') {
                $pageTitle = 'User details | SynergySpace';
                $userId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $details = $userId ? $service->details($userId) : null;
                if (!$details) {
                    http_response_code(404);
                }
                $view = 'user.php';
            } else {
                http_response_code(404);
                exit('Page not found.');
            }
        } catch (Throwable $exception) {
            http_response_code(503);
            error_log('SynergySpace admin page failed: ' . get_class($exception));
            exit('Administration is temporarily unavailable. Check the database connection and Phase 3 migration.');
        }

        require __DIR__ . '/../../views/layouts/public-header.php';
        require __DIR__ . '/../../views/pages/admin/' . $view;
        require __DIR__ . '/../../views/layouts/footer.php';
    }
}

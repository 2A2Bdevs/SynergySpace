<?php
declare(strict_types=1);

require_once __DIR__ . '/../Services/AuthService.php';

class AuthController
{
    private AuthService $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function register(): array
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return [
                'success' => false,
                'message' => ''
            ];
        }

        $fullName = $_POST['full_name'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        try {
            $userId = $this->authService->register(
                $fullName,
                $email,
                $password
            );

            return [
                'success' => true,
                'message' => 'Registration successful. User ID: ' . $userId
            ];

        } catch (Throwable $exception) {
            return [
                'success' => false,
                'message' => $exception->getMessage()
            ];
        }
    }

    public function login(): array
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return [
                'success' => false,
                'message' => ''
            ];
        }

        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        try {
            $user = $this->authService->login(
                $email,
                $password
            );

            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }

            session_regenerate_id(true);

            $_SESSION['user_id'] = (int) $user['user_id'];
            $_SESSION['email'] = $user['email'];

            return [
                'success' => true,
                'message' => 'Login successful.'
            ];

        } catch (Throwable $exception) {
            return [
                'success' => false,
                'message' => $exception->getMessage()
            ];
        }
    }
}
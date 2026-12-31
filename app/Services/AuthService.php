<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/../Models/UserProfile.php';
require_once __DIR__ . '/../Models/Role.php';
require_once __DIR__ . '/../Models/UserRole.php';

class AuthService
{
    private User $userModel;
    private UserProfile $profileModel;
    private Role $roleModel;
    private UserRole $userRoleModel;

    public function __construct(
        private PDO $database
    ) {
        $this->userModel = new User($database);
        $this->profileModel = new UserProfile($database);
        $this->roleModel = new Role($database);
        $this->userRoleModel = new UserRole($database);
    }

    public function register(
        string $fullName,
        string $email,
        string $password
    ): int {
        $fullName = trim($fullName);
        $email = strtolower(trim($email));

        if ($fullName === '') {
            throw new InvalidArgumentException(
                'Full name is required.'
            );
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException(
                'Enter a valid email address.'
            );
        }

        if (strlen($password) < 8) {
            throw new InvalidArgumentException(
                'Password must contain at least 8 characters.'
            );
        }

        if ($this->userModel->findByEmail($email)) {
            throw new InvalidArgumentException(
                'An account with this email already exists.'
            );
        }

        try {
            $this->database->beginTransaction();

            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $userId = $this->userModel->create(
                $email,
                $passwordHash
            );

            $this->profileModel->create(
                $userId,
                $fullName
            );

            $roleId = $this->roleModel->findIdByName('user');

            if ($roleId === null) {
                throw new RuntimeException(
                    'The default user role was not found.'
                );
            }

            $this->userRoleModel->assign(
                $userId,
                $roleId
            );

            $this->database->commit();

            return $userId;

        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }

            throw $exception;
        }
    }

    public function login(
        string $email,
        string $password
    ): array {
        $email = strtolower(trim($email));

        $user = $this->userModel->findByEmail($email);

        if (!$user) {
            throw new InvalidArgumentException(
                'Invalid email or password.'
            );
        }

        if ($user['account_status'] !== 'active') {
            throw new InvalidArgumentException(
                'This account is not active.'
            );
        }

        if (!password_verify($password, $user['password_hash'])) {
            throw new InvalidArgumentException(
                'Invalid email or password.'
            );
        }

        return $user;
    }
}
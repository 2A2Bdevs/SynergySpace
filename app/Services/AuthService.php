<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/ModerationService.php';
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

        if ($fullName === '' || (function_exists('mb_strlen') ? mb_strlen($fullName) : strlen($fullName)) > 120) {
            throw new InvalidArgumentException(
                'Enter a full name of no more than 120 characters.'
            );
        }

        if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException(
                'Enter a valid email address.'
            );
        }

        if (strlen($password) < 8 || strlen($password) > 72 || strpos($password, "\0") !== false) {
            throw new InvalidArgumentException(
                'Enter a password between 8 and 72 bytes.'
            );
        }

        if ($this->userModel->findByEmail($email)) {
            throw new InvalidArgumentException(
                'Unable to create an account with this email. You can try logging in.'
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

        if (!password_verify($password, $user['password_hash'])) {
            throw new InvalidArgumentException(
                'Invalid email or password.'
            );
        }

        if($user['account_status']==='suspended'){
            (new ModerationService($this->database))->reactivateDue((int)$user['user_id']);
            $user=$this->userModel->findById((int)$user['user_id']);
        }
        if(!$user || ($user['account_status']!=='active' && !($user['account_status']==='suspended' && EmailService::verificationAccepted($user)))) throw new InvalidArgumentException('Invalid email or password.');
        return $user;
    }
}
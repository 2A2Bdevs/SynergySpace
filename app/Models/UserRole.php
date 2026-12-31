<?php
declare(strict_types=1);

class UserRole
{
    public function __construct(
        private PDO $database
    ) {
    }

    public function assign(
        int $userId,
        int $roleId
    ): void {
        $statement = $this->database->prepare(
            'INSERT INTO user_roles (user_id, role_id)
             VALUES (:user_id, :role_id)'
        );

        $statement->execute([
            'user_id' => $userId,
            'role_id' => $roleId
        ]);
    }
}
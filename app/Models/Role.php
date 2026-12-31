<?php
declare(strict_types=1);

class Role
{
    public function __construct(
        private PDO $database
    ) {
    }

    public function findIdByName(string $roleName): ?int
    {
        $statement = $this->database->prepare(
            'SELECT role_id
             FROM roles
             WHERE role_name = :role_name
             LIMIT 1'
        );

        $statement->execute([
            'role_name' => $roleName
        ]);

        $roleId = $statement->fetchColumn();

        return $roleId === false ? null : (int) $roleId;
    }
}
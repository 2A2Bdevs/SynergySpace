<?php
declare(strict_types=1);

class User
{
    public function __construct(
        private PDO $database
    ) {
    }

    public function findByEmail(string $email): ?array
    {
        $statement = $this->database->prepare(
            'SELECT
                user_id,
                email,
                password_hash,
                account_status,
                email_verified_at,
                email_verification_method
             FROM users
             WHERE email = :email
             LIMIT 1'
        );

        $statement->execute([
            'email' => strtolower(trim($email))
        ]);

        $user = $statement->fetch();

        return $user ?: null;
    }

    public function findById(int $userId): ?array
    {
        $statement = $this->database->prepare(
            'SELECT
                user_id,
                email,
                account_status,
                email_verified_at,
                email_verification_method,
                created_at,
                updated_at
             FROM users
             WHERE user_id = :user_id
             LIMIT 1'
        );

        $statement->execute([
            'user_id' => $userId
        ]);

        $user = $statement->fetch();

        return $user ?: null;
    }

    public function create(
        string $email,
        string $passwordHash
    ): int {
        $statement = $this->database->prepare(
            'INSERT INTO users (email, password_hash)
             VALUES (:email, :password_hash)'
        );

        $statement->execute([
            'email' => strtolower(trim($email)),
            'password_hash' => $passwordHash
        ]);

        return (int) $this->database->lastInsertId();
    }
}
<?php
declare(strict_types=1);

class UserProfile
{
    public function __construct(
        private PDO $database
    ) {
    }

    public function create(
        int $userId,
        string $fullName
    ): void {
        $statement = $this->database->prepare(
            'INSERT INTO user_profiles (user_id, full_name)
             VALUES (:user_id, :full_name)'
        );

        $statement->execute([
            'user_id' => $userId,
            'full_name' => trim($fullName)
        ]);
    }

    public function findByUserId(int $userId): ?array
    {
        $statement = $this->database->prepare(
            'SELECT *
             FROM user_profiles
             WHERE user_id = :user_id
             LIMIT 1'
        );

        $statement->execute([
            'user_id' => $userId
        ]);

        $profile = $statement->fetch();

        return $profile ?: null;
    }

    public function update(
        int $userId,
        string $fullName,
        ?string $phone,
        ?string $biography,
        ?string $city,
        string $visibility
    ): void {
        $statement = $this->database->prepare(
            'UPDATE user_profiles
             SET
                full_name = :full_name,
                phone = :phone,
                biography = :biography,
                city = :city,
                visibility = :visibility
             WHERE user_id = :user_id'
        );

        $statement->execute([
            'user_id' => $userId,
            'full_name' => trim($fullName),
            'phone' => $phone,
            'biography' => $biography,
            'city' => $city,
            'visibility' => $visibility
        ]);
    }
}
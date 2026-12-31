<?php
declare(strict_types=1);

class Interest
{
    private PDO $database;

    public function __construct(PDO $database)
    {
        $this->database = $database;
    }

    public function getAll(): array
    {
        $statement = $this->database->query(
            'SELECT interest_id, interest_name
             FROM interests
             ORDER BY interest_name'
        );

        return $statement->fetchAll();
    }

    public function getForUser(int $userId): array
    {
        $statement = $this->database->prepare(
            'SELECT i.interest_id, i.interest_name
             FROM interests i
             INNER JOIN user_interests ui
                 ON ui.interest_id = i.interest_id
             WHERE ui.user_id = :user_id
             ORDER BY i.interest_name'
        );

        $statement->execute([
            'user_id' => $userId
        ]);

        return $statement->fetchAll();
    }

    public function replaceForUser(
        int $userId,
        array $interestIds
    ): void {
        $delete = $this->database->prepare(
            'DELETE FROM user_interests
             WHERE user_id = :user_id'
        );

        $delete->execute([
            'user_id' => $userId
        ]);

        $insert = $this->database->prepare(
            'INSERT INTO user_interests
                (user_id, interest_id)
             VALUES
                (:user_id, :interest_id)'
        );

        foreach ($interestIds as $interestId) {
            $insert->execute([
                'user_id' => $userId,
                'interest_id' => (int) $interestId
            ]);
        }
    }
}
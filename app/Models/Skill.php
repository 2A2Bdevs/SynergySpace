<?php
declare(strict_types=1);

class Skill
{
    private PDO $database;

    public function __construct(PDO $database)
    {
        $this->database = $database;
    }

    public function getAll(): array
    {
        $statement = $this->database->query(
            'SELECT skill_id, skill_name
             FROM skills
             ORDER BY skill_name'
        );

        return $statement->fetchAll();
    }

    public function getForUser(int $userId): array
    {
        $statement = $this->database->prepare(
            'SELECT s.skill_id, s.skill_name, us.skill_level
             FROM skills s
             INNER JOIN user_skills us
                 ON us.skill_id = s.skill_id
             WHERE us.user_id = :user_id
             ORDER BY s.skill_name'
        );

        $statement->execute([
            'user_id' => $userId
        ]);

        return $statement->fetchAll();
    }

    public function replaceForUser(
        int $userId,
        array $skillIds
    ): void {
        $delete = $this->database->prepare(
            'DELETE FROM user_skills
             WHERE user_id = :user_id'
        );

        $delete->execute([
            'user_id' => $userId
        ]);

        $insert = $this->database->prepare(
            'INSERT INTO user_skills
                (user_id, skill_id, skill_level)
             VALUES
                (:user_id, :skill_id, :skill_level)'
        );

        foreach ($skillIds as $skillId) {
            $insert->execute([
                'user_id' => $userId,
                'skill_id' => (int) $skillId,
                'skill_level' => 'beginner'
            ]);
        }
    }
}
<?php
declare(strict_types=1);

class Workspace
{
    private PDO $database;

    public function __construct(PDO $database)
    {
        $this->database = $database;
    }

    public function create(
        int $ownerId,
        string $title,
        string $description,
        string $workspaceType,
        string $address,
        string $city,
        ?float $latitude,
        ?float $longitude,
        ?float $hourlyRate,
        ?float $dailyRate,
        ?float $monthlyRate,
        int $capacity,
        string $status
    ): int {
        $statement = $this->database->prepare(
            'INSERT INTO workspaces (
                owner_id,
                title,
                description,
                workspace_type,
                address,
                city,
                latitude,
                longitude,
                hourly_rate,
                daily_rate,
                monthly_rate,
                capacity,
                status
            ) VALUES (
                :owner_id,
                :title,
                :description,
                :workspace_type,
                :address,
                :city,
                :latitude,
                :longitude,
                :hourly_rate,
                :daily_rate,
                :monthly_rate,
                :capacity,
                :status
            )'
        );

        $statement->execute([
            'owner_id' => $ownerId,
            'title' => $title,
            'description' => $description,
            'workspace_type' => $workspaceType,
            'address' => $address,
            'city' => $city,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'hourly_rate' => $hourlyRate,
            'daily_rate' => $dailyRate,
            'monthly_rate' => $monthlyRate,
            'capacity' => $capacity,
            'status' => $status
        ]);

        return (int) $this->database->lastInsertId();
    }

    public function findByOwner(int $ownerId): array
    {
        $statement = $this->database->prepare(
            'SELECT *
             FROM workspaces
             WHERE owner_id = :owner_id
             ORDER BY created_at DESC'
        );

        $statement->execute([
            'owner_id' => $ownerId
        ]);

        return $statement->fetchAll();
    }

    public function findPublished(
    ?string $city = null
): array {
    if ($city !== null && trim($city) !== '') {
        $statement = $this->database->prepare(
            'SELECT
                w.*,
                p.full_name AS owner_name
             FROM workspaces w
             INNER JOIN user_profiles p
                 ON p.user_id = w.owner_id
             INNER JOIN users u ON u.user_id=w.owner_id
             WHERE w.status = :status AND w.verification_status=\'verified\' AND u.account_status=\'active\'
             AND w.city LIKE :city
             ORDER BY w.created_at DESC'
        );

        $statement->execute([
            'status' => 'published',
            'city' => '%' . trim($city) . '%'
        ]);

        return $statement->fetchAll();
    }

    $statement = $this->database->prepare(
        'SELECT
            w.*,
            p.full_name AS owner_name, u.account_status AS owner_status
         FROM workspaces w
         INNER JOIN user_profiles p
             ON p.user_id = w.owner_id
         INNER JOIN users u ON u.user_id=w.owner_id
         WHERE w.status = :status AND w.verification_status=\'verified\' AND u.account_status=\'active\'
         ORDER BY w.created_at DESC'
    );

    $statement->execute([
        'status' => 'published'
    ]);

    return $statement->fetchAll();
}

public function findById(int $workspaceId): ?array
{
    $statement = $this->database->prepare(
        'SELECT
            w.*,
            p.full_name AS owner_name, u.account_status AS owner_status
         FROM workspaces w
         INNER JOIN user_profiles p
             ON p.user_id = w.owner_id
         INNER JOIN users u ON u.user_id=w.owner_id
         WHERE w.workspace_id = :workspace_id
         LIMIT 1'
    );

    $statement->execute([
        'workspace_id' => $workspaceId
    ]);

    $workspace = $statement->fetch();

    return $workspace ?: null;
}

}
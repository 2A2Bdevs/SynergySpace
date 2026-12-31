<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/Workspace.php';

class WorkspaceService
{
    private Workspace $workspaceModel;

    public function __construct(PDO $database)
    {
        $this->workspaceModel = new Workspace($database);
    }

    public function createWorkspace(
    int $ownerId,
    string $title,
    string $description,
    string $workspaceType,
    string $address,
    string $city,
    string $latitude,
    string $longitude,
    string $hourlyRate,
    string $dailyRate,
    string $monthlyRate,
    string $capacity,
    string $status
): int {
    $title = trim($title);
    $description = trim($description);
    $workspaceType = trim($workspaceType);
    $address = trim($address);
    $city = trim($city);

    if ($title === '') {
        throw new InvalidArgumentException(
            'Workspace title is required.'
        );
    }

    if ($description === '') {
        throw new InvalidArgumentException(
            'Workspace description is required.'
        );
    }

    if (!in_array(
        $workspaceType,
        ['desk', 'room', 'office'],
        true
    )) {
        throw new InvalidArgumentException(
            'Invalid workspace type.'
        );
    }

    if ($address === '' || $city === '') {
        throw new InvalidArgumentException(
            'Address and city are required.'
        );
    }

    $latitudeValue = $this->convertCoordinate(
        $latitude,
        -90,
        90,
        'latitude'
    );

    $longitudeValue = $this->convertCoordinate(
        $longitude,
        -180,
        180,
        'longitude'
    );

    $capacityValue = filter_var(
        $capacity,
        FILTER_VALIDATE_INT
    );

    if ($capacityValue === false || $capacityValue < 1) {
        throw new InvalidArgumentException(
            'Capacity must be at least 1.'
        );
    }

    $hourlyValue = $this->convertPrice($hourlyRate);
    $dailyValue = $this->convertPrice($dailyRate);
    $monthlyValue = $this->convertPrice($monthlyRate);

    if (
        $hourlyValue === null &&
        $dailyValue === null &&
        $monthlyValue === null
    ) {
        throw new InvalidArgumentException(
            'Enter at least one valid price.'
        );
    }

    if (!in_array($status, ['draft', 'published'], true)) {
        $status = 'draft';
    }

    return $this->workspaceModel->create(
        $ownerId,
        $title,
        $description,
        $workspaceType,
        $address,
        $city,
        $latitudeValue,
        $longitudeValue,
        $hourlyValue,
        $dailyValue,
        $monthlyValue,
        $capacityValue,
        $status
    );
}

    public function getOwnerWorkspaces(int $ownerId): array
    {
        return $this->workspaceModel->findByOwner($ownerId);
    }

    private function convertPrice(string $price): ?float
    {
        $price = trim($price);

        if ($price === '') {
            return null;
        }

        if (!is_numeric($price)) {
            throw new InvalidArgumentException(
                'Prices must contain valid numbers.'
            );
        }

        $value = (float) $price;

        if ($value < 0) {
            throw new InvalidArgumentException(
                'Prices cannot be negative.'
            );
        }

        return $value;
    }

    private function convertCoordinate(
    string $coordinate,
    float $minimum,
    float $maximum,
    string $coordinateName
): ?float {
    $coordinate = trim($coordinate);

    if ($coordinate === '') {
        return null;
    }

    if (!is_numeric($coordinate)) {
        throw new InvalidArgumentException(
            ucfirst($coordinateName) . ' must be a valid number.'
        );
    }

    $value = (float) $coordinate;

    if ($value < $minimum || $value > $maximum) {
        throw new InvalidArgumentException(
            ucfirst($coordinateName) . ' is outside the valid range.'
        );
    }

    return $value;
}


public function getPublishedWorkspaces(
    ?string $city = null
): array {
    return $this->workspaceModel->findPublished($city);
}

public function getWorkspace(
    int $workspaceId
): ?array {
    return $this->workspaceModel->findById($workspaceId);
}

}
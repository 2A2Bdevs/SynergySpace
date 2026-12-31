<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/UserProfile.php';
require_once __DIR__ . '/../Models/Skill.php';
require_once __DIR__ . '/../Models/Interest.php';

class ProfileService
{
    private UserProfile $profileModel;
    private Skill $skillModel;
    private Interest $interestModel;

    public function __construct(
        private PDO $database
    ) {
        $this->profileModel = new UserProfile($database);
        $this->skillModel = new Skill($database);
        $this->interestModel = new Interest($database);
    }

    public function getProfile(int $userId): ?array
    {
        $profile = $this->profileModel->findByUserId($userId);

        if (!$profile) {
            return null;
        }

        $profile['skills'] = $this->skillModel->getForUser($userId);
        $profile['interests'] = $this->interestModel->getForUser($userId);

        return $profile;
    }

    public function getAvailableSkills(): array
    {
        return $this->skillModel->getAll();
    }

    public function getAvailableInterests(): array
    {
        return $this->interestModel->getAll();
    }

    public function updateProfile(
        int $userId,
        string $fullName,
        string $phone,
        string $biography,
        string $city,
        string $visibility,
        array $skillIds,
        array $interestIds
    ): void {
        $fullName = trim($fullName);
        $phone = trim($phone);
        $biography = trim($biography);
        $city = trim($city);

        if ($fullName === '') {
            throw new InvalidArgumentException(
                'Full name is required.'
            );
        }

        $allowedVisibility = [
            'public',
            'connections',
            'private'
        ];

        if (!in_array($visibility, $allowedVisibility, true)) {
            throw new InvalidArgumentException(
                'Invalid profile visibility.'
            );
        }

        $skillIds = array_values(
            array_unique(
                array_filter(
                    array_map('intval', $skillIds)
                )
            )
        );

        $interestIds = array_values(
            array_unique(
                array_filter(
                    array_map('intval', $interestIds)
                )
            )
        );

        try {
            $this->database->beginTransaction();

            $this->profileModel->update(
                $userId,
                $fullName,
                $phone !== '' ? $phone : null,
                $biography !== '' ? $biography : null,
                $city !== '' ? $city : null,
                $visibility
            );

            $this->skillModel->replaceForUser(
                $userId,
                $skillIds
            );

            $this->interestModel->replaceForUser(
                $userId,
                $interestIds
            );

            $this->database->commit();

        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }

            throw $exception;
        }
    }
}
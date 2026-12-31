<?php
declare(strict_types=1);

require_once __DIR__ . '/../Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../Services/ProfileService.php';

class ProfileController
{
    private ProfileService $profileService;

    public function __construct(
        ProfileService $profileService
    ) {
        $this->profileService = $profileService;
    }

    public function show(): array
    {
        $userId = AuthMiddleware::userId();

        $profile = $this->profileService->getProfile($userId);
        if ($profile !== null) {
            $profile['email'] = (string) ($_SESSION['email'] ?? '');
        }

        return [
            'success' => $profile !== null,
            'message' => $profile
                ? ''
                : 'Profile could not be found.',
            'profile' => $profile,
            'availableSkills' =>
                $this->profileService->getAvailableSkills(),
            'availableInterests' =>
                $this->profileService->getAvailableInterests()
        ];
    }

    public function update(): array
    {
        $userId = AuthMiddleware::userId();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return [
                'success' => false,
                'message' => ''
            ];
        }

        $fullName = $_POST['full_name'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $biography = $_POST['biography'] ?? '';
        $city = $_POST['city'] ?? '';
        $visibility = $_POST['visibility'] ?? 'public';

        $skillIds = $_POST['skill_ids'] ?? [];
        $interestIds = $_POST['interest_ids'] ?? [];

        try {
            AuthSession::requireCsrf();
            $this->profileService->updateProfile(
                $userId,
                $fullName,
                $phone,
                $biography,
                $city,
                $visibility,
                is_array($skillIds) ? $skillIds : [],
                is_array($interestIds) ? $interestIds : []
            );

            return [
                'success' => true,
                'message' => 'Profile updated successfully.'
            ];

        } catch (Throwable $exception) {
            return [
                'success' => false,
                'message' => $exception->getMessage()
            ];
        }
    }
}
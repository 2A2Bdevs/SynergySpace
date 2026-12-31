<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Helpers/AuthSession.php';
AuthSession::start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Controllers/ProfileController.php';

try {
    $database = getDatabaseConnection();

    $profileService = new ProfileService($database);
    $profileController = new ProfileController($profileService);

    $updateResult = $profileController->update();
    $profileResult = $profileController->show();

    $result = [
        'success' => $updateResult['success']
            || $profileResult['success'],

        'message' => $updateResult['message'] !== ''
            ? $updateResult['message']
            : $profileResult['message'],

        'profile' => $profileResult['profile'],

        'availableSkills' =>
            $profileResult['availableSkills'] ?? [],

        'availableInterests' =>
            $profileResult['availableInterests'] ?? []
    ];

    require_once __DIR__ . '/../views/pages/profile.php';

} catch (Throwable $exception) {
    http_response_code(500);

    echo '<h1>Profile error</h1>';
    echo '<pre>';
    echo htmlspecialchars(
        $exception->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    );
    echo '</pre>';
}
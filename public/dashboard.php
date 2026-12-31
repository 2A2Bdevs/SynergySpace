<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();
// The dedicated member dashboard will be implemented in a later phase.
header('Location: /SynergySpace/public/profile.php', true, 303);
exit;

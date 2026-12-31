<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Helpers/AuthPage.php';

AuthSession::start();
AuthPage::noStore();

if (!EmailService::isLocalTesting()) {
    http_response_code(404);
    exit('Not found.');
}

if (AuthSession::pending() === null) {
    AuthPage::redirect('login.php');
}

$pageTitle = 'Local test inbox | SynergySpace';
$pageStylesheet = 'auth.css';
$mail = EmailService::localMessage();
require __DIR__ . '/../views/layouts/public-header.php';
require __DIR__ . '/../views/pages/local-inbox.php';
require __DIR__ . '/../views/layouts/footer.php';

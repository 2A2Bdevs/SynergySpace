<?php
declare(strict_types=1);

// CLI-only tests; they do not connect to MySQL or send email.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../app/Services/EmailVerificationService.php';

function check(bool $condition, string $description): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $description);
    }
}

for ($i = 0; $i < 100; $i++) {
    check(preg_match('/^[0-9]{6}$/D', EmailVerificationService::generateCode()) === 1, 'six-digit code');
}
$pending = ['user_id' => 1, 'email' => 'tester@example.test', 'secret' => str_repeat('a', 64)];
$first = EmailVerificationService::digest($pending, '000123');
check(strlen($first) === 64, 'SHA-256 digest length');
check(hash_equals($first, EmailVerificationService::digest($pending, '000123')), 'same code and session');
check(!hash_equals($first, EmailVerificationService::digest($pending, '000124')), 'different code');
$other = $pending;
$other['secret'] = str_repeat('b', 64);
check(!hash_equals($first, EmailVerificationService::digest($other, '000123')), 'different session');
$other = $pending;
$other['user_id'] = 2;
check(!hash_equals($first, EmailVerificationService::digest($other, '000123')), 'different user');

$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_HOST'] = 'localhost';
unset($_SERVER['HTTP_FORWARDED'], $_SERVER['HTTP_X_FORWARDED_FOR']);
check(EmailService::isLocalTesting(), 'localhost mode enabled');
$testUser = ['email_verified_at' => '2026-01-01 00:00:00', 'email_verification_method' => 'local'];
check(EmailService::verificationAccepted($testUser), 'local verification works directly on localhost');
$_SERVER['REMOTE_ADDR'] = '192.0.2.1';
check(!EmailService::isLocalTesting(), 'remote requests cannot read local mail');
check(!EmailService::verificationAccepted($testUser), 'local verification does not authorize remote users');
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_HOST'] = 'synergyspace.example.test';
check(!EmailService::isLocalTesting(), 'non-local host blocked');
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['HTTP_X_FORWARDED_FOR'] = '192.0.2.1';
check(!EmailService::isLocalTesting(), 'forwarded requests blocked');
unset($_SERVER['HTTP_X_FORWARDED_FOR']);
check(!EmailService::verificationAccepted(['email_verified_at' => null, 'email_verification_method' => null]), 'unverified account blocked');

AuthSession::start();
$_SESSION = [];
$testPending = AuthSession::beginVerification(1, 'tester@example.test');
check(!isset($_SESSION['user_id']), 'pending session is not a member session');
$token = AuthSession::csrfToken();
$_POST['csrf_token'] = $token;
check(AuthSession::validCsrf(), 'matching CSRF token accepted');
$_POST['csrf_token'] = str_repeat('x', 64);
check(!AuthSession::validCsrf(), 'invalid CSRF token rejected');

(new EmailService())->sendVerification(1, 'tester@example.test', '000123');
check(EmailService::localMessage()['code'] === '000123', 'local inbox stores code as string, including leading zeros');
AuthSession::signIn(['user_id' => 1, 'email' => 'tester@example.test']);
check($_SESSION['verified_member'] === true, 'verified session marker set');
check(AuthSession::pending() === null && EmailService::localMessage() === null, 'pending data and local code cleared');
AuthSession::logout();

echo "PASS: local mode, code generation, session binding, verification flags, CSRF and mailbox cleanup.\n";

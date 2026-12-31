<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/mail.php';
require_once __DIR__ . '/../Helpers/AuthSession.php';

class EmailService
{
    public static function isLocalTesting(): bool
    {
        $address = $_SERVER['REMOTE_ADDR'] ?? '';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        return EMAIL_MODE === 'local'
            && in_array($address, ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true)
            && preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(?::[0-9]{1,5})?$/iD', $host) === 1
            && !isset($_SERVER['HTTP_FORWARDED'])
            && !isset($_SERVER['HTTP_X_FORWARDED_FOR']);
    }

    public static function verificationAccepted(array $user): bool
    {
        if (empty($user['email_verified_at'])) {
            return false;
        }
        $method = $user['email_verification_method'] ?? null;
        return $method === 'smtp' || ($method === 'local' && self::isLocalTesting());
    }

    public function assertCanSend(): void
    {
        if (!self::isLocalTesting()) {
            throw new DomainException('Email delivery is unavailable. Local testing works only directly on localhost.');
        }
    }

    public function sendVerification(int $userId, string $email, string $code): void
    {
        $this->assertCanSend();
        AuthSession::start();
        $pending = AuthSession::pending();
        if (!$pending || $pending['user_id'] !== $userId || $pending['email'] !== $email) {
            throw new RuntimeException('No matching verification session.');
        }
        // This is a simulated email. Nothing is sent to an external mailbox.
        $_SESSION['local_verification_mail'] = [
            'user_id' => $userId,
            'email' => $email,
            'subject' => 'Your SynergySpace verification code',
            'code' => $code,
            'expires_at' => time() + 600
        ];
    }

    public static function localMessage(): ?array
    {
        if (!self::isLocalTesting()) {
            return null;
        }
        $pending = AuthSession::pending();
        $message = $_SESSION['local_verification_mail'] ?? null;
        if (!$pending || !is_array($message)
            || ($message['user_id'] ?? null) !== $pending['user_id']
            || ($message['email'] ?? null) !== $pending['email']
            || ($message['expires_at'] ?? 0) <= time()) {
            unset($_SESSION['local_verification_mail']);
            return null;
        }
        return $message;
    }
}

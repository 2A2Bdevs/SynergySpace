<?php
declare(strict_types=1);

class EmailVerification
{
    public function __construct(private PDO $database)
    {
    }

    // Lock the parent row, even when no verification record exists.
    public function lockUser(int $userId): ?array
    {
        $statement = $this->database->prepare(
            'SELECT user_id, email, account_status, email_verified_at, email_verification_method
             FROM users WHERE user_id = :user_id FOR UPDATE'
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetch() ?: null;
    }

    public function lockCode(int $userId): ?array
    {
        $statement = $this->database->prepare(
            'SELECT *,
                TIMESTAMPDIFF(SECOND, sent_at, UTC_TIMESTAMP()) AS seconds_since_send,
                TIMESTAMPDIFF(SECOND, send_window_started_at, UTC_TIMESTAMP()) AS window_age,
                expires_at > UTC_TIMESTAMP() AS unexpired
             FROM user_email_verifications WHERE user_id = :user_id FOR UPDATE'
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetch() ?: null;
    }

    public function saveCode(int $userId, string $email, string $digest, string $windowStart, int $sendCount): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO user_email_verifications
                (user_id, email, code_hash, expires_at, failed_attempts, sent_at, send_window_started_at, send_count)
             VALUES
                (:user_id, :email, :code_hash, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 10 MINUTE),
                 0, UTC_TIMESTAMP(), :window_start, :send_count)
             ON DUPLICATE KEY UPDATE
                email = VALUES(email), code_hash = VALUES(code_hash),
                expires_at = VALUES(expires_at), failed_attempts = 0,
                sent_at = VALUES(sent_at), send_window_started_at = VALUES(send_window_started_at),
                send_count = VALUES(send_count)'
        );
        $statement->execute([
            'user_id' => $userId, 'email' => $email,
            'code_hash' => $digest, 'window_start' => $windowStart, 'send_count' => $sendCount
        ]);
    }

    public function recordFailure(int $userId): void
    {
        $statement = $this->database->prepare(
            'UPDATE user_email_verifications SET failed_attempts = failed_attempts + 1 WHERE user_id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);
    }

    public function markVerified(int $userId, string $method): void
    {
        $statement = $this->database->prepare(
            'UPDATE users SET email_verified_at = UTC_TIMESTAMP(), email_verification_method = :method
             WHERE user_id = :user_id'
        );
        $statement->execute(['method' => $method, 'user_id' => $userId]);
        $statement = $this->database->prepare('DELETE FROM user_email_verifications WHERE user_id = :user_id');
        $statement->execute(['user_id' => $userId]);
    }
}

<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/EmailVerification.php';
require_once __DIR__ . '/EmailService.php';

class EmailVerificationService
{
    private EmailVerification $model;

    public function __construct(private PDO $database, private EmailService $mailer)
    {
        $this->model = new EmailVerification($database);
    }

    public static function generateCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public static function digest(array $pending, string $code): string
    {
        return hash_hmac('sha256', $pending['user_id'] . "\n" . $pending['email'] . "\n" . $code, $pending['secret']);
    }

    private function eligibleUser(array $pending): array
    {
        $user = $this->model->lockUser($pending['user_id']);
        if (!$user || $user['account_status'] !== 'active' || $user['email'] !== $pending['email']) {
            throw new DomainException('This verification session is no longer valid. Please log in again.');
        }
        if (EmailService::verificationAccepted($user)) {
            throw new DomainException('This email is already verified. Please return to Log in.');
        }
        return $user;
    }

    public function issue(array $pending): void
    {
        $this->mailer->assertCanSend();
        $code = self::generateCode();
        $this->database->beginTransaction();
        try {
            $this->eligibleUser($pending);
            $record = $this->model->lockCode($pending['user_id']);
            $now = gmdate('Y-m-d H:i:s');
            $windowStart = $now;
            $count = 1;

            if ($record) {
                $elapsed = (int) $record['seconds_since_send'];
                if ($elapsed < 60) {
                    throw new DomainException('Please wait ' . (60 - max(0, $elapsed)) . ' seconds before requesting another code.');
                }
                if ((int) $record['window_age'] < 3600) {
                    if ((int) $record['send_count'] >= 5) {
                        throw new DomainException('Too many codes requested. Please try again later.');
                    }
                    $windowStart = $record['send_window_started_at'];
                    $count = (int) $record['send_count'] + 1;
                }
            }

            $this->model->saveCode(
                $pending['user_id'], $pending['email'], self::digest($pending, $code), $windowStart, $count
            );
            $this->database->commit();
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }

        $this->mailer->sendVerification($pending['user_id'], $pending['email'], $code);
    }

    public function verify(array $pending, string $code): array
    {
        $this->mailer->assertCanSend();
        if (preg_match('/^[0-9]{6}$/D', $code) !== 1) {
            throw new InvalidArgumentException('Enter the six-digit verification code.');
        }

        $this->database->beginTransaction();
        try {
            $user = $this->eligibleUser($pending);
            $record = $this->model->lockCode($pending['user_id']);
            if (!$record || $record['email'] !== $pending['email'] || !(int) $record['unexpired']) {
                throw new DomainException('This code has expired. Request a new code.');
            }
            if ((int) $record['failed_attempts'] >= 5) {
                throw new DomainException('Too many incorrect attempts. Request a new code.');
            }

            if (!hash_equals($record['code_hash'], self::digest($pending, $code))) {
                $this->model->recordFailure($pending['user_id']);
                // Commit the failed attempt so it cannot be rolled back by the error below.
                $this->database->commit();
                $remaining = 4 - (int) $record['failed_attempts'];
                throw new DomainException($remaining > 0
                    ? 'Incorrect verification code. Attempts remaining: ' . $remaining . '.'
                    : 'Too many incorrect attempts. Request a new code.');
            }

            $this->model->markVerified($pending['user_id'], 'local');
            $this->database->commit();
            $user['email_verified_at'] = gmdate('Y-m-d H:i:s');
            $user['email_verification_method'] = 'local';
            return $user;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }
}

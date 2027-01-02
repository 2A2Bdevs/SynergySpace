<?php
declare(strict_types=1);

require_once __DIR__ . '/../Services/AuthService.php';
require_once __DIR__ . '/../Services/EmailVerificationService.php';
require_once __DIR__ . '/../Helpers/AuthSession.php';

class AuthController
{
    public function __construct(
        private AuthService $authService,
        private EmailVerificationService $verificationService,
        private EmailService $mailer
    ) {
    }

    public static function fromDatabase(PDO $database): self
    {
        $mailer = new EmailService();
        return new self(new AuthService($database), new EmailVerificationService($database, $mailer), $mailer);
    }

    private function post(string $field): string
    {
        $value = $_POST[$field] ?? '';
        return is_string($value) ? $value : '';
    }

    private function result(string $message = '', bool $success = false, ?string $redirect = null): array
    {
        return ['success' => $success, 'message' => $message, 'redirect' => $redirect];
    }

    private function error(Throwable $exception): string
    {
        if ($exception instanceof InvalidArgumentException || $exception instanceof DomainException) {
            return $exception->getMessage();
        }
        error_log('SynergySpace authentication failed: ' . get_class($exception));
        return 'Something went wrong. Check that MySQL is running and the Phase 3 migration has been applied.';
    }

    private function sendCode(array $pending): void
    {
        try {
            $this->verificationService->issue($pending);
            AuthSession::flash('Verification code sent to your local test inbox.', true);
        } catch (Throwable $exception) {
            AuthSession::flash($this->error($exception), false);
        }
    }

    public function register(): array
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return $this->result();
        }

        try {
            AuthSession::requireCsrf();
            $this->mailer->assertCanSend();
            $email = strtolower(trim($this->post('email')));
            $userId = $this->authService->register(
                $this->post('full_name'), $email, $this->post('password')
            );
            $pending = AuthSession::beginVerification($userId, $email);
            $this->sendCode($pending);
            return $this->result('', true, 'verify-email.php');
        } catch (Throwable $exception) {
            return $this->result($this->error($exception));
        }
    }

    public function login(): array
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return $this->result();
        }

        try {
            AuthSession::requireCsrf();
            $user = $this->authService->login($this->post('email'), $this->post('password'));

            if($user['account_status']==='suspended'){
                AuthSession::start();
                session_regenerate_id(true);
                $_SESSION=['moderation_appeal_user'=>(int)$user['user_id'],'moderation_appeal_until'=>time()+900];
                return $this->result('',true,'account-restriction.php');
            }
            if (EmailService::verificationAccepted($user)) {
                AuthSession::signIn($user);
                return $this->result('', true, 'index.php');
            }

            $this->mailer->assertCanSend();
            $pending = AuthSession::beginVerification((int) $user['user_id'], (string) $user['email']);
            if (EmailService::localMessage() !== null) {
                AuthSession::flash('Use the code in your local test inbox.', true);
            } else {
                $this->sendCode($pending);
            }
            return $this->result('', true, 'verify-email.php');
        } catch (Throwable $exception) {
            return $this->result($this->error($exception));
        }
    }

    public function verify(): array
    {
        $pending = AuthSession::pending();
        if (!$pending) {
            return $this->result('', false, 'login.php');
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $flash = AuthSession::pullFlash();
            return $this->result($flash['message'], $flash['success']);
        }

        try {
            AuthSession::requireCsrf();
            if ($this->post('action') === 'resend') {
                $this->sendCode($pending);
            } elseif ($this->post('action') === 'verify') {
                $user = $this->verificationService->verify($pending, trim($this->post('code')));
                AuthSession::signIn($user);
                return $this->result('', true, 'index.php');
            } else {
                throw new InvalidArgumentException('Invalid verification action.');
            }
        } catch (Throwable $exception) {
            AuthSession::flash($this->error($exception), false);
        }
        return $this->result('', false, 'verify-email.php');
    }
}

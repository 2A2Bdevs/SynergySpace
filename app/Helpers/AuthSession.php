<?php
declare(strict_types=1);

class AuthSession
{
    public static function start(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            ini_set('session.use_strict_mode', '1');
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
            session_start();
        }
    }

    public static function csrfToken(): string
    {
        self::start();
        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function validCsrf(): bool
    {
        self::start();
        return isset($_SESSION['csrf_token'], $_POST['csrf_token'])
            && is_string($_SESSION['csrf_token'])
            && is_string($_POST['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
    }

    public static function requireCsrf(): void
    {
        if (!self::validCsrf()) {
            throw new InvalidArgumentException('This form has expired. Refresh the page and try again.');
        }
    }

    public static function pending(): ?array
    {
        self::start();
        $pending = $_SESSION['pending_verification'] ?? null;
        if (!is_array($pending)
            || !isset($pending['user_id'], $pending['email'], $pending['secret'], $pending['started_at'])
            || !is_int($pending['user_id']) || $pending['user_id'] < 1
            || !is_string($pending['email'])
            || !is_string($pending['secret']) || strlen($pending['secret']) !== 64
            || !is_int($pending['started_at']) || time() - $pending['started_at'] >= 1800) {
            unset($_SESSION['pending_verification'], $_SESSION['local_verification_mail']);
            return null;
        }
        return $pending;
    }

    public static function beginVerification(int $userId, string $email): array
    {
        self::start();
        $old = self::pending();
        $sameAccount = $old !== null && $old['user_id'] === $userId && $old['email'] === $email;
        $mail = $sameAccount ? ($_SESSION['local_verification_mail'] ?? null) : null;
        session_regenerate_id(true);
        $_SESSION = [];
        $pending = [
            'user_id' => $userId,
            'email' => $email,
            'secret' => $sameAccount ? $old['secret'] : bin2hex(random_bytes(32)),
            'started_at' => time()
        ];
        $_SESSION['pending_verification'] = $pending;
        if (is_array($mail)) {
            $_SESSION['local_verification_mail'] = $mail;
        }
        return $pending;
    }

    public static function signIn(array $user): void
    {
        self::start();
        session_regenerate_id(true);
        require_once __DIR__.'/../../config/database.php';
        $q=getDatabaseConnection()->prepare('SELECT COALESCE(MAX(restriction_id),0) FROM moderation_restrictions WHERE user_id=?');
        $q->execute([(int)$user['user_id']]);
        $version=(int)$q->fetchColumn();
        $_SESSION = [
            'user_id' => (int) $user['user_id'],
            'verified_member' => true,
            'restriction_version' => $version,
            'email' => (string) $user['email']
        ];
    }

    public static function flash(string $message, bool $success): void
    {
        self::start();
        $_SESSION['auth_flash'] = ['message' => $message, 'success' => $success];
    }

    public static function pullFlash(): array
    {
        self::start();
        $flash = $_SESSION['auth_flash'] ?? ['message' => '', 'success' => false];
        unset($_SESSION['auth_flash']);
        return $flash;
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            $options = [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax'
            ];
            if ($params['domain'] !== '') {
                $options['domain'] = $params['domain'];
            }
            setcookie(session_name(), '', $options);
        }
        session_destroy();
    }
}

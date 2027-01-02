<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/AdminUser.php';
require_once __DIR__ . '/ModerationService.php';
require_once __DIR__ . '/../Models/UserDeletion.php';
require_once __DIR__ . '/../Middleware/AdminMiddleware.php';

class AdminUserService
{
    private AdminUser $users;
    private UserDeletion $deletion;

    public function __construct(private PDO $database, private int $actorId)
    {
        $this->users = new AdminUser($database);
        $this->deletion = new UserDeletion($database);
    }

    private function lockAccounts(int $targetId): array
    {
        if ($targetId < 1 || $this->actorId === $targetId) {
            throw new DomainException('You cannot modify your own administrator account.');
        }

        // Lock accounts in ID order and recheck permissions inside the transaction.
        $statement = $this->database->prepare(
            'SELECT user_id, email, account_status, email_verified_at, email_verification_method
             FROM users WHERE user_id IN (?, ?) ORDER BY user_id FOR UPDATE'
        );
        $statement->execute([$this->actorId, $targetId]);
        $accounts = [];
        foreach ($statement->fetchAll() as $account) {
            $accounts[(int) $account['user_id']] = $account;
        }
        $actor = $accounts[$this->actorId] ?? null;
        $target = $accounts[$targetId] ?? null;
        if (!$actor || $actor['account_status'] !== 'active' || !EmailService::verificationAccepted($actor)) {
            throw new DomainException('Administrator access has expired. Please log in again.');
        }
        if (!$target) {
            throw new DomainException('This user no longer exists.');
        }
        $statement = $this->database->prepare(
            "SELECT ur.user_id FROM user_roles ur JOIN roles r ON r.role_id = ur.role_id
             WHERE ur.user_id IN (?, ?) AND r.role_name = 'admin' FOR UPDATE"
        );
        $statement->execute([$this->actorId, $targetId]);
        $adminIds = array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
        if (!in_array($this->actorId, $adminIds, true)) {
            throw new DomainException('Administrator permissions are required.');
        }
        if (in_array($targetId, $adminIds, true)) {
            throw new DomainException('Administrator accounts cannot be managed here.');
        }
        return $target;
    }

    public function list(string $search, int $page): array
    {
        return $this->users->list($search, $page);
    }

    public function statistics(): array
    {
        return $this->users->statistics();
    }

    public function details(int $targetId): ?array
    {
        $target = $this->users->find($targetId);
        if (!$target) {
            return null;
        }
        $manageable = (int) $target['user_id'] !== $this->actorId && (int) $target['is_admin'] !== 1;
        $plan = $manageable && EmailService::isLocalTesting() ? $this->deletion->collect($targetId) : null;
        return ['user' => $target, 'manageable' => $manageable, 'plan' => $plan, 'restrictions'=>(new ModerationService($this->database))->history($targetId)];
    }

    public function changeStatus(int $targetId, string $status, string $reason, ?int $days=null): void
    {
        $this->database->beginTransaction();
        try {
            $this->lockAccounts($targetId);
            $moderation=new ModerationService($this->database);
            if($status==='active') $moderation->activateLocked($targetId,$this->actorId,$reason);
            elseif(in_array($status,['suspended','deleted'],true)) $moderation->applyRestriction($targetId,$this->actorId,$status==='deleted'?'deactivated':'suspended',$reason,$days);
            else throw new DomainException('Invalid account status.');
            $this->database->commit();
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    public function permanentlyDelete(int $targetId, string $email, string $signature): array
    {
        if (!EmailService::isLocalTesting()) {
            throw new DomainException('Permanent test-data deletion works only in direct localhost email-test mode.');
        }
        $this->database->beginTransaction();
        try {
            $target = $this->lockAccounts($targetId);
            if (!hash_equals((string) $target['email'], trim($email))) {
                throw new DomainException('Type the exact email address to confirm permanent deletion.');
            }

            $plan = $this->deletion->collect($targetId, true);
            if (!hash_equals($plan['signature'], $signature)) {
                throw new DomainException('The affected records have changed. Review the updated deletion preview and confirm again.');
            }

            $this->deletion->execute($targetId, $plan);
            $this->database->commit();
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }

        // Physical files are removed only AFTER a successful database commit.
        // File operations cannot be rolled back with the database transaction.
        try {
            $fileWarnings = $this->deletion->removeUnreferencedFiles($plan['paths']);
        } catch (Throwable $exception) {
            error_log('SynergySpace deletion file cleanup failed: ' . get_class($exception));
            $fileWarnings = count($plan['paths']);
        }
        return ['counts' => $plan['counts'], 'file_warnings' => $fileWarnings];
    }
}

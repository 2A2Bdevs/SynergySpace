<?php
declare(strict_types=1);

require_once __DIR__ . '/../Services/AdminUserService.php';
require_once __DIR__ . '/../Helpers/AuthSession.php';

class AdminUserController
{
    public function __construct(private AdminUserService $service)
    {
    }

    private function postString(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? $value : '';
    }

    public function handleAction(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }

        $targetId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $destination = $targetId ? 'user.php?id=' . $targetId : 'users.php';
        try {
            AuthSession::requireCsrf();
            if (!$targetId) {
                throw new InvalidArgumentException('Invalid user ID.');
            }
            $action = $this->postString('action');
            $reason=$this->postString('reason');
            $duration=$this->postString('duration');
            switch ($action) {
                case 'activate':
                    $this->service->changeStatus($targetId, 'active',$reason);
                    $message = 'Account activated. Verified published listings become visible again; held and inactive listings stay hidden.';
                    break;
                case 'suspend':
                    $this->service->changeStatus($targetId, 'suspended',$reason,$duration==='indefinite'?null:(in_array($duration,['1','7','30'],true)?(int)$duration:throw new InvalidArgumentException('Choose a suspension duration.')));
                    $message = 'Account suspended. Listings hidden; history preserved.';
                    break;
                case 'deactivate':
                    $this->service->changeStatus($targetId, 'deleted',$reason);
                    $message = 'Account deactivated. Its database history has been preserved.';
                    break;
                case 'purge':
                    if ($this->postString('confirm_delete') !== 'yes') {
                        throw new InvalidArgumentException('Confirm that you understand this deletion is permanent.');
                    }
                    $result = $this->service->permanentlyDelete($targetId, $this->postString('confirmation_email'), $this->postString('signature'));
                    $message = 'User and ' . (array_sum($result['counts']) - 1) . ' associated database records permanently deleted.';
                    if ($result['file_warnings'] > 0) {
                        $message .= ' Some uploaded files were not removed automatically; review the uploads folder.';
                    }
                    $destination = 'users.php';
                    break;
                default:
                    throw new InvalidArgumentException('Invalid administration action.');
            }
            $_SESSION['admin_flash'] = ['success' => true, 'message' => $message];
        } catch (DomainException | InvalidArgumentException $exception) {
            $_SESSION['admin_flash'] = ['success' => false, 'message' => $exception->getMessage()];
        } catch (Throwable $exception) {
            error_log('SynergySpace administration failed: ' . get_class($exception));
            $_SESSION['admin_flash'] = [
                'success' => false,
                'message' => 'Operation failed. Database changes were rolled back if a transaction was started. Check the schema and try again.'
            ];
        }
        header('Location: ' . $destination, true, 303);
        exit;
    }

    public static function flash(): array
    {
        $flash = $_SESSION['admin_flash'] ?? ['success' => false, 'message' => ''];
        unset($_SESSION['admin_flash']);
        return $flash;
    }
}

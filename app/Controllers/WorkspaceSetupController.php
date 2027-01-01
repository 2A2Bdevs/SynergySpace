<?php
declare(strict_types=1);

require_once __DIR__ . '/../Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../Services/WorkspaceSetupService.php';
require_once __DIR__ . '/../Helpers/WorkspaceCalendar.php';

class WorkspaceSetupController
{
    public function __construct(private WorkspaceSetupService $service) {}

    public function list(): array
    {
        return $this->service->ownerWorkspaces(AuthMiddleware::userId());
    }

    private function field(string $name): string
    {
        $value = $_POST[$name] ?? '';
        if (!is_string($value)) {
            throw new InvalidArgumentException('Invalid form input.');
        }
        return $value;
    }

    public function manage(): array
    {
        $ownerId = AuthMiddleware::userId();
        $id = filter_input(INPUT_GET, 'workspace_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $calendar = WorkspaceCalendar::state($_GET);
        $window = $calendar['window'];
        $settings = $id ? $this->service->settings($ownerId, $id, $window) : null;
        if (!$settings) {
            http_response_code(404);
            return ['settings' => null, 'window' => $window, 'calendar' => $calendar, 'flash' => []];
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                AuthSession::requireCsrf();
                switch ($this->field('action')) {
                    case 'amenities':
                        $this->service->saveAmenities($ownerId, $id, $_POST['amenity_ids'] ?? []);
                        $message = 'Amenities saved.';
                        break;
                    case 'weekly_hours':
                        $this->service->saveWeeklyHours($ownerId, $id, $_POST['week'] ?? null, $this->field('effective_from'));
                        $message = 'Regular weekly opening hours saved.';
                        break;
                    case 'add_slots':
                        $first = $this->field('first_date');
                        $count = $this->service->addSlots($ownerId, $id, $first, $this->field('last_date'),
                            $this->field('start_time'), $this->field('end_time'), $this->field('status'), $this->field('full_day') === '1');
                        $calendar = WorkspaceCalendar::state(['from' => $first]);
                        $message = $count . ' dated exception(s) saved.';
                        break;
                    case 'remove_slot':
                        $slotId = filter_var($this->field('slot_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                        if (!$slotId) {
                            throw new InvalidArgumentException('Invalid time slot.');
                        }
                        $this->service->removeSlot($ownerId, $id, $slotId);
                        $message = 'Exception removed.';
                        break;
                    default:
                        throw new InvalidArgumentException('Unknown action.');
                }
                AuthSession::flash($message, true);
            } catch (InvalidArgumentException | DomainException $exception) {
                AuthSession::flash($exception->getMessage(), false);
            } catch (Throwable $exception) {
                error_log('Workspace settings write failed: ' . get_class($exception));
                AuthSession::flash('Could not save your changes. Please try again.', false);
            }
            header('Location: /SynergySpace/public/workspace-settings.php?workspace_id=' . $id . '&from=' . $calendar['selected'], true, 303);
            exit;
        }
        return ['settings' => $settings, 'window' => $window, 'calendar' => $calendar, 'flash' => AuthSession::pullFlash()];
    }
}

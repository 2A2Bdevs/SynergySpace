<?php
declare(strict_types=1);

// Optional XAMPP CLI integration check. All fixture rows are rolled back.
// Auto-increment gaps can remain, even after a transaction rolls back.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Models/UserDeletion.php';

$db = getDatabaseConnection();
$model = new UserDeletion($db);

function adminTestInsert(PDO $db, string $sql, array $params): int
{
    $statement = $db->prepare($sql);
    $statement->execute($params);
    return (int) $db->lastInsertId();
}

function adminTestCount(PDO $db, string $sql, array $params): int
{
    $statement = $db->prepare($sql);
    $statement->execute($params);
    return (int) $statement->fetchColumn();
}

function adminTestCheck(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $label);
    }
}

try {
    $model->assertSchema();
    $db->beginTransaction();
    $suffix = bin2hex(random_bytes(8));
    $hash = password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT);
    $target = adminTestInsert($db, 'INSERT INTO users (email, password_hash) VALUES (?, ?)', ['purge-' . $suffix . '@example.test', $hash]);
    $other = adminTestInsert($db, 'INSERT INTO users (email, password_hash) VALUES (?, ?)', ['keep-' . $suffix . '@example.test', $hash]);
    adminTestInsert($db, 'INSERT INTO user_profiles (user_id, full_name) VALUES (?, ?)', [$target, 'Temporary test target']);
    $wInsert = "INSERT INTO workspaces (owner_id, title, description, workspace_type, address, city, status) VALUES (?, ?, 'Test fixture', 'desk', 'Test', 'Test city', 'published')";
    $ownedWorkspace = adminTestInsert($db, $wInsert, [$target, 'Temporary owned workspace']);
    $otherWorkspace = adminTestInsert($db, $wInsert, [$other, 'Temporary unrelated workspace']);
    $hourSql = "INSERT INTO workspace_opening_hours (workspace_id, day_of_week, effective_from, start_time, end_time) VALUES (?, 1, '2030-01-01', '09:00:00', '17:00:00')";
    adminTestInsert($db, $hourSql, [$ownedWorkspace]);
    adminTestInsert($db, $hourSql, [$otherWorkspace]);
    $bInsert = "INSERT INTO bookings (workspace_id, tenant_id, booking_date, start_time, end_time) VALUES (?, ?, '2030-01-01', '09:00:00', '10:00:00')";
    $ownedBooking = adminTestInsert($db, $bInsert, [$ownedWorkspace, $other]);
    $targetBooking = adminTestInsert($db, $bInsert, [$otherWorkspace, $target]);
    $keptBooking = adminTestInsert($db, $bInsert, [$otherWorkspace, $other]);
    $pInsert = "INSERT INTO payments (booking_id, payment_method, amount, confirmed_by) VALUES (?, 'cash', 0, ?)";
    adminTestInsert($db, $pInsert, [$ownedBooking, $other]);
    adminTestInsert($db, $pInsert, [$targetBooking, $other]);
    $keptPayment = adminTestInsert($db, $pInsert, [$keptBooking, $target]);

    $ownedProject = adminTestInsert($db, "INSERT INTO projects (owner_id, title, description) VALUES (?, 'Owned project', 'Test')", [$target]);
    $keptProject = adminTestInsert($db, "INSERT INTO projects (owner_id, title, description) VALUES (?, 'Other project', 'Test')", [$other]);
    adminTestInsert($db, 'INSERT INTO project_members (project_id, user_id) VALUES (?, ?)', [$ownedProject, $other]);
    adminTestInsert($db, 'INSERT INTO project_members (project_id, user_id) VALUES (?, ?)', [$keptProject, $target]);

    $ownedConversation = adminTestInsert($db, 'INSERT INTO conversations (created_by) VALUES (?)', [$target]);
    $keptConversation = adminTestInsert($db, 'INSERT INTO conversations (created_by) VALUES (?)', [$other]);
    $messageInsert = 'INSERT INTO messages (conversation_id, sender_id, message_text) VALUES (?, ?, ?)';
    adminTestInsert($db, $messageInsert, [$ownedConversation, $other, 'Temporary affected message']);
    adminTestInsert($db, $messageInsert, [$keptConversation, $target, 'Temporary target message']);
    $keptMessage = adminTestInsert($db, $messageInsert, [$keptConversation, $other, 'Temporary kept message']);

    $recommendation = adminTestInsert($db, "INSERT INTO recommendations (user_id, recommended_type, recommended_id, score) VALUES (?, 'workspace', ?, 1)", [$other, $ownedWorkspace]);
    $notification = adminTestInsert($db, "INSERT INTO notifications (user_id, notification_type, title, message, related_type, related_id) VALUES (?, 'test', 'Test', 'Test', 'project', ?)", [$other, $ownedProject]);
    $interaction = adminTestInsert($db, "INSERT INTO user_interactions (user_id, entity_type, entity_id, interaction_type) VALUES (?, 'user', ?, 'view')", [$other, $target]);

    $plan = $model->collect($target, true);
    adminTestCheck($plan['counts']['workspaces'] === 1, 'only owned workspace in plan');
    adminTestCheck($plan['counts']['bookings'] === 2, 'both booking relationships included');
    adminTestCheck($plan['counts']['payments'] === 2, 'related payment records included');
    adminTestCheck($plan['other_tenant_bookings'] === 1, 'other tenant booking flagged');
    adminTestCheck($plan['detached_payments'] === 1, 'unrelated payment preserved with confirmer cleared');
    adminTestCheck($plan['counts']['workspace_opening_hours'] === 1, 'weekly hours included in preview');
    $model->execute($target, $plan);
    adminTestCheck(adminTestCount($db, 'SELECT COUNT(*) FROM users WHERE user_id = ?', [$target]) === 0, 'target deleted');
    adminTestCheck(adminTestCount($db, 'SELECT COUNT(*) FROM users WHERE user_id = ?', [$other]) === 1, 'other user kept');
    adminTestCheck(adminTestCount($db, 'SELECT COUNT(*) FROM workspaces WHERE workspace_id = ?', [$otherWorkspace]) === 1, 'other workspace kept');
    adminTestCheck(adminTestCount($db, 'SELECT COUNT(*) FROM workspace_opening_hours WHERE workspace_id = ?', [$ownedWorkspace]) === 0, 'weekly hours cascaded');
    adminTestCheck(adminTestCount($db, 'SELECT COUNT(*) FROM workspace_opening_hours WHERE workspace_id = ?', [$otherWorkspace]) === 1, 'other weekly hours kept');
    adminTestCheck(adminTestCount($db, 'SELECT COUNT(*) FROM bookings WHERE booking_id = ?', [$keptBooking]) === 1, 'unrelated booking kept');
    adminTestCheck(adminTestCount($db, 'SELECT COUNT(*) FROM payments WHERE payment_id = ? AND confirmed_by IS NULL', [$keptPayment]) === 1, 'unrelated payment kept and confirmer cleared');
    adminTestCheck(adminTestCount($db, 'SELECT COUNT(*) FROM projects WHERE project_id = ?', [$keptProject]) === 1, 'other project kept');
    adminTestCheck(adminTestCount($db, 'SELECT COUNT(*) FROM project_members WHERE user_id = ?', [$target]) === 0, 'membership cascaded');
    adminTestCheck(adminTestCount($db, 'SELECT COUNT(*) FROM messages WHERE message_id = ?', [$keptMessage]) === 1, 'other conversation message kept');
    adminTestCheck(adminTestCount($db, 'SELECT COUNT(*) FROM recommendations WHERE recommendation_id = ?', [$recommendation]) === 0, 'typed recommendation cleaned');
    adminTestCheck(adminTestCount($db, 'SELECT COUNT(*) FROM notifications WHERE notification_id = ?', [$notification]) === 0, 'typed notification cleaned');
    adminTestCheck(adminTestCount($db, 'SELECT COUNT(*) FROM user_interactions WHERE interaction_id = ?', [$interaction]) === 0, 'typed interaction cleaned');
    $db->rollBack();
    echo "PASS: deletion plan, dependent rows, retained unrelated records, typed references and transaction rollback. No fixture rows committed.\n";
} catch (Throwable $exception) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}

<?php
declare(strict_types=1);

require_once __DIR__ . '/../Services/EmailService.php';
require_once __DIR__ . '/Booking.php';

class AdminUser
{
    public function __construct(private PDO $database)
    {
    }

    // Use live activity to classify members. Roles still control permissions.
    private function verifiedCondition(): string
    {
        $method = EmailService::isLocalTesting()
            ? "u.email_verification_method IN ('local','smtp')"
            : "u.email_verification_method = 'smtp'";
        return "u.account_status = 'active' AND u.email_verified_at IS NOT NULL AND " . $method;
    }

    private function activitySelect(): string
    {
        return "
            EXISTS(SELECT 1 FROM workspaces w WHERE w.owner_id = u.user_id AND w.status = 'published') AS is_owner,
            EXISTS(SELECT 1 FROM bookings b WHERE b.tenant_id = u.user_id
                   AND b.booking_status IN ('approved','active','completed') AND (b.payment_choice<>'online_demo' OR b.payment_status='paid')) AS is_tenant,
            (EXISTS(SELECT 1 FROM user_profiles up WHERE up.user_id = u.user_id)
             AND EXISTS(SELECT 1 FROM user_skills us WHERE us.user_id = u.user_id)
             AND (EXISTS(SELECT 1 FROM projects p WHERE p.owner_id = u.user_id)
                  OR EXISTS(SELECT 1 FROM project_members pm WHERE pm.user_id = u.user_id
                            AND pm.member_status = 'active'))) AS is_professional,
            EXISTS(SELECT 1 FROM user_roles ur JOIN roles r ON r.role_id = ur.role_id
                   WHERE ur.user_id = u.user_id AND r.role_name = 'admin') AS is_admin,
            (" . $this->verifiedCondition() . ") AS verified_member";
    }

    public function find(int $userId, bool $lock = false): ?array
    {
        $statement = $this->database->prepare(
            "SELECT u.user_id, u.email, u.account_status, u.email_verified_at,
                    u.email_verification_method, u.created_at,
                    p.full_name, " . $this->activitySelect() . "
             FROM users u LEFT JOIN user_profiles p ON p.user_id = u.user_id
             WHERE u.user_id = ?" . ($lock ? ' FOR UPDATE' : '')
        );
        $statement->execute([$userId]);
        return $statement->fetch() ?: null;
    }

    public function list(string $search, int $page): array
    {
        $params = [];
        $where = '';
        if ($search !== '') {
            $where = ' WHERE u.email LIKE ? OR p.full_name LIKE ?';
            $params = ['%' . $search . '%', '%' . $search . '%'];
        }
        $count = $this->database->prepare(
            'SELECT COUNT(*) FROM users u LEFT JOIN user_profiles p ON p.user_id = u.user_id' . $where
        );
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / 20));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * 20;
        $statement = $this->database->prepare(
            "SELECT u.user_id, u.email, u.account_status, u.email_verified_at,
                    u.email_verification_method, u.created_at, p.full_name, " . $this->activitySelect() . "
             FROM users u LEFT JOIN user_profiles p ON p.user_id = u.user_id"
            . $where . " ORDER BY u.user_id DESC LIMIT 20 OFFSET " . $offset
        );
        $statement->execute($params);
        return ['users' => $statement->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function statistics(): array
    {
        $statement = $this->database->query(
            'SELECT COUNT(*) AS users,
                 COALESCE(SUM(verified_member), 0) AS verified,
                 COALESCE(SUM(verified_member AND is_owner), 0) AS owners,
                 COALESCE(SUM(verified_member AND is_tenant), 0) AS tenants,
                 COALESCE(SUM(verified_member AND is_professional), 0) AS professionals,
                 COALESCE(SUM(verified_member AND NOT is_owner AND NOT is_tenant AND NOT is_professional AND NOT is_admin), 0) AS new_members,
                 COALESCE(SUM(is_admin), 0) AS administrators
             FROM (SELECT ' . $this->activitySelect() . ' FROM users u) AS members'
        );
        $counts = $statement->fetch();
        // Table names are fixed by the schema, never supplied by a request.
        foreach (['user_profiles', 'workspaces', 'bookings', 'projects', 'connections', 'messages', 'payments', 'reviews'] as $table) {
            $counts[$table] = (int) $this->database->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
        }
        $counts['published_workspaces'] = (int) $this->database->query("SELECT COUNT(*) FROM workspaces w JOIN users u ON u.user_id=w.owner_id WHERE w.status='published' AND w.verification_status='verified' AND u.account_status='active'")->fetchColumn();
        $counts['account_status'] = $this->database->query('SELECT account_status AS label, COUNT(*) AS total FROM users GROUP BY account_status ORDER BY account_status')->fetchAll();
        $counts['booking_status'] = (new Booking($this->database))->statusCounts(BookingRules::now());
        $counts['workspace_type'] = $this->database->query('SELECT workspace_type AS label, COUNT(*) AS total FROM workspaces GROUP BY workspace_type ORDER BY workspace_type')->fetchAll();
        $counts['project_status'] = $this->database->query('SELECT status AS label, COUNT(*) AS total FROM projects GROUP BY status ORDER BY status')->fetchAll();
        return $counts;
    }

    public function setStatus(int $userId, string $status): void
    {
        if (!in_array($status, ['active', 'suspended', 'deleted'], true)) {
            throw new InvalidArgumentException('Invalid account status.');
        }
        $statement = $this->database->prepare('UPDATE users SET account_status = ? WHERE user_id = ?');
        $statement->execute([$status, $userId]);
        if ($status !== 'active') {
            // Existing booking and payment history is kept. Listings do not remain publicly bookable.
            $statement = $this->database->prepare("UPDATE workspaces SET status = 'inactive' WHERE owner_id = ? AND status = 'published'");
            $statement->execute([$userId]);
        }
    }
}

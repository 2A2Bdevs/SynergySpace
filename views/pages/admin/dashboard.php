<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$cards = [
    ['users', 'Total accounts', 'All account statuses'],
    ['verified', 'Verified active members', 'Local test accounts included on localhost'],
    ['new_members', 'New members', 'No qualifying activity yet'],
    ['tenants', 'Tenants', 'Approved, active or completed booking'],
    ['owners', 'Workspace owners', 'At least one published listing'],
    ['professionals', 'Professionals', 'Skills and project activity'],
    ['workspaces', 'Workspaces', (int) $statistics['published_workspaces'] . ' currently published'],
    ['bookings', 'Bookings', 'All booking statuses'],
    ['projects', 'Projects', 'All project statuses'],
    ['connections', 'Connections', 'Recorded professional connections'],
    ['user_profiles', 'Profiles', 'Created user profiles'],
    ['messages', 'Messages', 'Conversation messages'],
    ['payments', 'Payment records', 'All payment statuses'],
    ['reviews', 'Reviews', 'Workspace and user reviews'],
    ['administrators', 'Administrators', 'Explicit admin role assignments']
];
$charts = [
    ['account_status', 'Account status'],
    ['booking_status', 'Booking status'],
    ['workspace_type', 'Workspace types'],
    ['project_status', 'Project status']
];
?>
<main class="admin-shell">
    <aside class="admin-sidebar" aria-label="Administration navigation">
        <div class="admin-sidebar-brand">Administration</div>
        <nav>
            <a class="admin-nav active" href="index.php" aria-current="page">Overview</a>
            <a class="admin-nav" href="users.php">Manage users</a>
            <a class="admin-nav" href="moderation.php">Trust &amp; safety</a>
            <a class="admin-nav" href="../index.php">Return to website</a>
        </nav>
        <div class="admin-sidebar-note">Signed in as an administrator</div>
    </aside>
    <section class="admin-main" aria-labelledby="dashboard-heading">
        <div class="admin-heading">
            <div>
                <h1 id="dashboard-heading">Platform overview</h1>
                <p>Live SynergySpace statistics from your database.</p>
            </div>
            <a class="button button-primary" href="users.php">Manage users</a>
        </div>
        <div class="admin-metrics">
            <?php foreach ($cards as [$key, $label, $description]): ?>
                <article class="admin-metric">
                    <p><?= $escape($label) ?></p>
                    <strong><?= number_format((int) $statistics[$key]) ?></strong>
                    <span><?= $escape($description) ?></span>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="admin-explanation">Owner, tenant and professional classifications can overlap. They are calculated from current activity, so their counts should not be added together.</p>
        <div class="admin-charts">
            <?php foreach ($charts as [$key, $title]): ?>
                <?php
                $rows = $statistics[$key];
                $total = array_sum(array_map(static fn ($row): int => (int) $row['total'], $rows));
                ?>
                <section class="admin-panel">
                    <h2><?= $escape($title) ?></h2>
                    <?php if (!$rows): ?>
                        <p class="admin-empty">No records yet.</p>
                    <?php else: ?>
                        <?php foreach ($rows as $row): ?>
                            <?php $percent = $total > 0 ? min(100, round(100 * (int) $row['total'] / $total, 1)) : 0; ?>
                            <div class="admin-chart-row">
                                <div class="admin-chart-label"><span><?= $escape(($row['label']==='deleted'?'Deactivated':ucfirst(str_replace('_', ' ', $row['label'])))) ?></span><strong><?= number_format((int) $row['total']) ?></strong></div>
                                <div class="admin-chart-track" aria-hidden="true"><span style="width: <?= $escape($percent) ?>%"></span></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        </div>
    </section>
</main>

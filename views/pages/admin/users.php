<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<main class="admin-shell">
    <aside class="admin-sidebar" aria-label="Administration navigation">
        <div class="admin-sidebar-brand">Administration</div>
        <nav>
            <a class="admin-nav" href="index.php">Overview</a>
            <a class="admin-nav active" href="users.php" aria-current="page">Manage users</a>
            <a class="admin-nav" href="moderation.php">Trust &amp; safety</a>
            <a class="admin-nav" href="../index.php">Return to website</a>
        </nav>
        <div class="admin-sidebar-note">Signed in as an administrator</div>
    </aside>
    <section class="admin-main" aria-labelledby="users-heading">
        <div class="admin-heading">
            <div>
                <h1 id="users-heading">Manage users</h1>
                <p>Review member activity, account status and deletion impact.</p>
            </div>
            <a class="button button-secondary" href="index.php">Overview</a>
        </div>
        <?php if ($flash['message'] !== ''): ?>
            <p class="admin-message <?= $flash['success'] ? 'success' : 'error' ?>" role="status"><?= $escape($flash['message']) ?></p>
        <?php endif; ?>
        <section class="admin-panel admin-users-panel">
            <div class="admin-table-heading">
                <h2>Users <span>(<?= number_format((int) $result['total']) ?>)</span></h2>
                <form class="admin-search" method="GET" action="users.php">
                    <label class="sr-only" for="admin-search">Search by name or email</label>
                    <input id="admin-search" type="search" name="q" value="<?= $escape($search) ?>" placeholder="Search name or email">
                    <button class="button button-primary" type="submit">Search</button>
                </form>
            </div>
            <div class="admin-table-scroll">
                <table class="admin-table">
                    <thead>
                        <tr><th>User</th><th>Status</th><th>Email verification</th><th>Activity</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($result['users'] as $member): ?>
                            <tr>
                                <td>
                                    <strong><?= $escape($member['full_name'] ?: 'Unnamed user') ?></strong>
                                    <span class="admin-table-secondary"><?= $escape($member['email']) ?></span>
                                    <small class="admin-table-secondary">ID <?= (int) $member['user_id'] ?></small>
                                </td>
                                <td><span class="admin-badge status-<?= $escape($member['account_status']) ?>"><?= $escape(($member['account_status']==='deleted'?'Deactivated':ucfirst($member['account_status']))) ?></span></td>
                                <td>
                                    <?php if (!$member['email_verified_at']): ?>
                                        <span class="admin-badge status-pending">Pending</span>
                                    <?php elseif ($member['email_verification_method'] === 'local'): ?>
                                        <span class="admin-badge status-test">Local test</span>
                                    <?php else: ?>
                                        <span class="admin-badge status-active">Email verified</span>
                                    <?php endif; ?>
                                </td>
                                <td class="admin-labels">
                                    <?php if ((int) $member['is_admin'] === 1): ?><span class="admin-badge status-test">Admin</span><?php endif; ?>
                                    <?php if ((int) $member['is_owner'] === 1): ?><span class="admin-badge">Owner</span><?php endif; ?>
                                    <?php if ((int) $member['is_tenant'] === 1): ?><span class="admin-badge">Tenant</span><?php endif; ?>
                                    <?php if ((int) $member['is_professional'] === 1): ?><span class="admin-badge">Professional</span><?php endif; ?>
                                    <?php if (!(int) $member['is_admin'] && !(int) $member['is_owner'] && !(int) $member['is_tenant'] && !(int) $member['is_professional']): ?>
                                        <span class="admin-badge"><?= (int) $member['verified_member'] ? 'New member' : 'No activity' ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><a class="admin-manage" href="user.php?id=<?= (int) $member['user_id'] ?>">Manage →</a></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$result['users']): ?><tr><td colspan="5" class="admin-empty">No users match your search.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="admin-pagination">
                <span>Page <?= (int) $result['page'] ?> of <?= (int) $result['pages'] ?></span>
                <div>
                    <?php if ($result['page'] > 1): ?><a href="users.php?q=<?= urlencode($search) ?>&amp;page=<?= (int) $result['page'] - 1 ?>">Previous</a><?php endif; ?>
                    <?php if ($result['page'] < $result['pages']): ?><a href="users.php?q=<?= urlencode($search) ?>&amp;page=<?= (int) $result['page'] + 1 ?>">Next</a><?php endif; ?>
                </div>
            </div>
        </section>
    </section>
</main>

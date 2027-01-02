<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$labels = [
    'users' => 'User account', 'moderation_cases'=>'Moderation reports', 'moderation_restrictions'=>'Restriction history',
    'user_profiles' => 'Profiles',
    'user_roles' => 'Role assignments',
    'user_skills' => 'Skill associations',
    'user_interests' => 'Interest associations',
    'user_email_verifications' => 'Verification codes',
    'workspaces' => 'Owned workspaces',
    'workspace_images' => 'Workspace image records',
    'workspace_amenities' => 'Workspace amenities',
    'workspace_availability' => 'Dated availability exceptions',
    'workspace_opening_hours' => 'Weekly opening hours',
    'bookings' => 'Affected bookings',
    'payments' => 'Affected payment records',
    'projects' => 'Owned projects',
    'project_members' => 'Project memberships',
    'project_applications' => 'Project applications',
    'project_required_skills' => 'Project skill requirements',
    'connections' => 'Connections',
    'conversations' => 'Created conversations',
    'conversation_members' => 'Conversation memberships',
    'messages' => 'Affected messages',
    'reviews' => 'Affected reviews',
    'notifications' => 'Notifications',
    'recommendations' => 'Recommendations',
    'user_interactions' => 'Interaction records'
];
?>
<main class="admin-shell">
    <aside class="admin-sidebar" aria-label="Administration navigation">
        <div class="admin-sidebar-brand">Administration</div>
        <nav>
            <a class="admin-nav" href="index.php">Overview</a>
            <a class="admin-nav active" href="users.php">Manage users</a>
            <a class="admin-nav" href="moderation.php">Trust &amp; safety</a>
            <a class="admin-nav" href="../index.php">Return to website</a>
        </nav>
        <div class="admin-sidebar-note">Signed in as an administrator</div>
    </aside>
    <section class="admin-main">
        <div class="admin-heading">
            <div>
                <a class="admin-manage" href="users.php">← All users</a>
                <h1>User management</h1>
                <p>Review account details before changing or deleting data.</p>
            </div>
        </div>
        <?php if ($flash['message'] !== ''): ?>
            <p class="admin-message <?= $flash['success'] ? 'success' : 'error' ?>" role="status"><?= $escape($flash['message']) ?></p>
        <?php endif; ?>

        <?php if (!$details): ?>
            <section class="admin-panel"><h2>User not found</h2><p>This account does not exist.</p></section>
        <?php else: ?>
            <?php $member = $details['user']; $plan = $details['plan']; ?>
            <section class="admin-panel admin-user-details">
                <div>
                    <h2><?= $escape($member['full_name'] ?: 'Unnamed user') ?></h2>
                    <p><?= $escape($member['email']) ?> · ID <?= (int) $member['user_id'] ?></p>
                </div>
                <span class="admin-badge status-<?= $escape($member['account_status']) ?>"><?= $escape(($member['account_status']==='deleted'?'Deactivated':ucfirst($member['account_status']))) ?></span>
                <dl class="admin-details-grid">
                    <div><dt>Created</dt><dd><?= $escape($member['created_at']) ?></dd></div>
                    <div><dt>Email verification</dt><dd><?= $member['email_verified_at'] ? $escape($member['email_verification_method']) : 'Pending' ?></dd></div>
                    <div><dt>Permission</dt><dd><?= (int) $member['is_admin'] ? 'Administrator' : 'Member' ?></dd></div>
                    <div><dt>Activity</dt><dd>
                        <?php
                        $activity = [];
                        foreach (['is_owner' => 'Owner', 'is_tenant' => 'Tenant', 'is_professional' => 'Professional'] as $key => $label) {
                            if ((int) $member[$key] === 1) { $activity[] = $label; }
                        }
                        echo $escape($activity ? implode(', ', $activity) : 'No qualifying activity');
                        ?>
                    </dd></div>
                </dl>
            </section>

            <?php if (!$details['manageable']): ?>
                <section class="admin-panel"><h2>Protected account</h2><p>Administrator accounts cannot be modified or deleted from this page.</p></section>
            <?php else: ?>
                <section class="admin-panel">
                    <h2>Account status</h2>
                    <p>Suspension is a moderation decision; deactivation is an indefinite account closure. Both hide listings and preserve history. Timed suspensions expire automatically. Verified published listings reappear after activation.</p>
                    <div class="admin-actions">
                        <?php foreach (['activate' => ['Activate', 'active'], 'suspend' => ['Suspend', 'suspended'], 'deactivate' => ['Deactivate', 'deleted']] as $action => [$label, $status]): ?>
                            <form method="POST" action="user.php?id=<?= (int) $member['user_id'] ?>">
                                <input type="hidden" name="csrf_token" value="<?= $escape(AuthSession::csrfToken()) ?>">
                                <input type="hidden" name="user_id" value="<?= (int) $member['user_id'] ?>">
                                <input type="hidden" name="action" value="<?= $escape($action) ?>">
                                <label>Reason <input name="reason" required maxlength="1000"></label>
                                <?php if($action==='suspend'): ?><label>Duration <select name="duration"><option value="1">24 hours</option><option value="7">7 days</option><option value="30">30 days</option><option value="indefinite">Indefinite</option></select></label><?php endif; ?>
                                <button class="button button-secondary" type="submit" <?= $member['account_status'] === $status && $action!=='suspend' ? 'disabled' : '' ?>><?= $escape($label) ?></button>
                            </form>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="admin-panel"><h2>Restriction history</h2>
                    <?php foreach($details['restrictions'] as $r): ?><p><strong><?= $escape(ucfirst($r['kind'])) ?></strong> · <?= $escape($r['reason']) ?> · <?= $escape(date('Y-m-d H:i',(int)$r['started_epoch'])) ?> · <?= $r['closed_epoch']!==null?'Closed':($r['ends_epoch']===null?'Indefinite':'Until '.$escape(date('Y-m-d H:i',(int)$r['ends_epoch']))) ?></p><?php endforeach; ?>
                    <?php if(!$details['restrictions']): ?><p>No recorded restrictions (legacy decisions may predate Phase 6D).</p><?php endif; ?>
                </section>
                <section class="admin-panel admin-danger" aria-labelledby="purge-heading">
                    <div class="admin-danger-title">
                        <h2 id="purge-heading">Permanent test-data deletion</h2>
                        <span class="admin-badge status-pending">Local development only</span>
                    </div>
                    <?php if (!$plan): ?>
                        <p>Permanent deletion is disabled outside direct localhost email-test mode. Deactivate the account to preserve its records.</p>
                    <?php else: ?>
                        <p>This removes the account, owned workspaces and projects, and the records connected to them. Other users' independently owned workspaces and projects are kept. All database changes are performed in a transaction.</p>
                        <div class="admin-impact">
                            <div><strong><?= number_format(array_sum($plan['counts'])) ?></strong><span>Database records to delete</span></div>
                            <div><strong><?= number_format((int) $plan['other_tenant_bookings']) ?></strong><span>Bookings belonging to other tenants</span></div>
                            <div><strong><?= number_format(count($plan['paths'])) ?></strong><span>Uploaded image paths to check</span></div>
                        </div>
                        <?php if ($plan['counts']['payments'] || $plan['other_tenant_bookings']): ?>
                            <p class="admin-message error" role="alert">This deletion includes affected booking or payment history. Only continue if these are disposable development records.</p>
                        <?php endif; ?>
                        <div class="admin-impact-list">
                            <?php foreach ($labels as $key => $label): ?>
                                <?php if (!empty($plan['counts'][$key])): ?>
                                    <div><span><?= $escape($label) ?></span><strong><?= number_format((int) $plan['counts'][$key]) ?></strong></div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($plan['detached_payments'] > 0): ?>
                            <p class="admin-explanation"><?= (int) $plan['detached_payments'] ?> other payment confirmation references will be cleared; those payments are kept.</p>
                        <?php endif; ?>
                        <p class="admin-explanation">Conversations created by this user are removed, including their messages. Only the user's own messages and membership are removed from other conversations. Global roles, skills, interests and amenities remain.</p>
                        <p class="admin-explanation">Uploaded files are removed after the database commits only when they are unreferenced and safely inside the upload folders. Failed cleanup is reported separately.</p>
                        <form class="admin-delete-form" method="POST" action="user.php?id=<?= (int) $member['user_id'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= $escape(AuthSession::csrfToken()) ?>">
                            <input type="hidden" name="user_id" value="<?= (int) $member['user_id'] ?>">
                            <input type="hidden" name="action" value="purge">
                            <input type="hidden" name="signature" value="<?= $escape($plan['signature']) ?>">
                            <label for="confirmation-email">Type the exact email address <strong><?= $escape($member['email']) ?></strong> to confirm.</label>
                            <input type="email" id="confirmation-email" name="confirmation_email" autocomplete="off" required placeholder="Email address">
                            <label class="admin-confirm-checkbox">
                                <input type="checkbox" name="confirm_delete" value="yes" required>
                                <span>I understand that this permanently removes the records listed above and cannot be undone after the transaction commits.</span>
                            </label>
                            <button class="button admin-delete-button" type="submit">Permanently delete user</button>
                        </form>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</main>

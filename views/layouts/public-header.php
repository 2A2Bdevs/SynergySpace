<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/Middleware/AdminMiddleware.php';
require_once __DIR__ . '/../../app/Helpers/BookingUpdates.php';

AuthSession::start();
$pageTitle = $pageTitle ?? 'SynergySpace';
$isAdmin = false;
try {
    $currentUser = AuthMiddleware::currentUser();
    $isLoggedIn = $currentUser !== null;
    $isAdmin = $isLoggedIn && AdminMiddleware::isAdmin((int) $currentUser['user_id']);
} catch (Throwable $exception) {
    error_log('SynergySpace session check failed: ' . get_class($exception));
    $isLoggedIn = false;
}
$pendingWorkspaceCounts = [];
$pendingOwnerCount = 0;
$moderationWarnings=0;
if ($isLoggedIn) {
    try {
        $memberId=(int)$currentUser['user_id'];
        $db=getDatabaseConnection();
        BookingUpdates::sync($db,$memberId);
        $pendingWorkspaceCounts=(new Booking($db))->pendingByWorkspace($memberId,BookingRules::now());
        $pendingOwnerCount=array_sum($pendingWorkspaceCounts);
        $q=$db->prepare("SELECT COUNT(*) FROM moderation_cases WHERE target_id=? AND category='no_show' AND state='confirmed' AND reviewed_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)");
        $q->execute([$memberId]); $moderationWarnings=(int)$q->fetchColumn();
    } catch (Throwable $exception) {
        error_log('Booking notifications unavailable: '.get_class($exception));
    }
}
$baseUrl = '/SynergySpace/public';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Find flexible workspaces, connect with professionals and build projects together.">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/main.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/booking-notices.css?v=1">
    <?php if (($pageStylesheet ?? '') === 'auth.css'): ?>
        <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/auth.css">
    <?php endif; ?>
    <?php if (($pageStylesheet ?? '') === 'workspace.css'): ?>
        <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/workspace.css">
    <?php endif; ?>
    <?php if (($pageStylesheet ?? '') === 'workspace-royal.css'): ?>
        <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/workspace-royal.css?v=1">
    <?php endif; ?>
    <?php if (!empty($bookingStyles)): ?>
        <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/booking.css?v=3">
    <?php endif; ?>
    <?php if (($pageStylesheet ?? '') === 'admin.css'): ?>
        <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/admin.css">
    <?php endif; ?>
    <?php if (!empty($moderationStyles) || ($pageStylesheet??'')==='admin.css'): ?><link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/moderation.css?v=1"><?php endif; ?>
</head>
<body>

<header class="site-header">
    <div class="container navbar">
        <a class="brand" href="<?= $baseUrl ?>/index.php" aria-label="SynergySpace home">
            <span class="brand-mark" aria-hidden="true">
                <img src="<?= $baseUrl ?>/assets/images/synergyspace-logo.png" alt="" width="2170" height="725">
            </span>
            <span class="brand-name">Synergy<span>Space</span></span>
        </a>

        <nav class="nav-links" aria-label="Main navigation">
            <a href="<?= $baseUrl ?>/workspaces.php">Places</a>
            <a href="<?= $baseUrl ?>/index.php#people">People</a>
            <a href="<?= $baseUrl ?>/index.php#projects">Projects</a>
            <?php if (!$isLoggedIn): ?><a href="<?= $baseUrl ?>/index.php#how-it-works">How it works</a><?php endif; ?>
            <?php if ($isLoggedIn): ?>
                <a href="<?= $baseUrl ?>/my-bookings.php">My bookings</a>
                <a class="booking-nav-link" href="<?= $baseUrl ?>/my-workspaces.php">My workspaces<?php if ($pendingOwnerCount>0): ?> <span class="booking-count" aria-label="<?= $pendingOwnerCount ?> pending booking requests"><?= $pendingOwnerCount>99?'99+':$pendingOwnerCount ?></span><?php endif; ?></a>
            <?php endif; ?>
        </nav>

        <div class="nav-actions<?= $isAdmin ? ' nav-actions-admin' : '' ?>">
            <?php if ($isLoggedIn): ?>
                <?php if ($isAdmin): ?>
                    <a class="nav-login admin-link" href="<?= $baseUrl ?>/admin/index.php">Admin</a>
                <?php endif; ?>
                <a class="nav-login" href="<?= $baseUrl ?>/trust-safety.php">Safety<?php if($moderationWarnings): ?> <span class="booking-count" aria-label="<?= $moderationWarnings ?> confirmed missed bookings"><?= $moderationWarnings ?></span><?php endif; ?></a>
                <a class="nav-login" href="<?= $baseUrl ?>/profile.php">My profile</a>
                <form method="POST" action="<?= $baseUrl ?>/logout.php" class="nav-logout">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthSession::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                    <button class="button button-primary" type="submit">Log out</button>
                </form>
            <?php else: ?>
                <a class="nav-login" href="<?= $baseUrl ?>/login.php">Log in</a>
                <a class="button button-primary" href="<?= $baseUrl ?>/register.php">Create account</a>
            <?php endif; ?>
        </div>
    </div>
</header>

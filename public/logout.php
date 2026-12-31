<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Helpers/AuthPage.php';

AuthSession::start();
AuthPage::noStore();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!AuthSession::validCsrf()) {
        http_response_code(403);
        exit('This form has expired. Return to the homepage and try again.');
    }
    AuthSession::logout();
    AuthPage::redirect('index.php');
}

// A direct link opens a confirmation form. Only POST changes the session.
$pageTitle = 'Log out | SynergySpace';
$pageStylesheet = 'auth.css';
require __DIR__ . '/../views/layouts/public-header.php';
?>
<main class="auth-single">
    <section class="auth-card">
        <h1>Log out?</h1>
        <p class="auth-description">End your current SynergySpace session.</p>
        <form method="POST" action="logout.php" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthSession::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <button class="button button-primary auth-submit" type="submit">Log out</button>
        </form>
        <a class="auth-back" href="index.php">Return to homepage</a>
    </section>
</main>
<?php require __DIR__ . '/../views/layouts/footer.php'; ?>

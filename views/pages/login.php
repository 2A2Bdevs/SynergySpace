<?php
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$email = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';
?>
<main class="auth-shell">
    <div class="auth-visual">
        <div class="auth-visual-content">
            <p class="auth-eyebrow">Cowork · Connect · Collaborate</p>
            <h2>Welcome back to your workspace.</h2>
            <p>Discover new opportunities, connect with your community, and keep your projects moving.</p>
        </div>
    </div>
    <section class="auth-card" aria-labelledby="login-title">
        <p class="auth-eyebrow">Welcome back</p>
        <h1 id="login-title">Log in to SynergySpace</h1>
        <p class="auth-description">Enter your email and password to continue.</p>
        <?php if (!empty($result['message'])): ?>
            <div class="auth-message error" role="alert"><?= $escape($result['message']) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= $escape(AuthSession::csrfToken()) ?>">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" autocomplete="username" placeholder="you@example.com"
                   value="<?= $escape($email) ?>" maxlength="150" required>
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password"
                   placeholder="Enter your password" required>

            <button class="button button-primary auth-submit" type="submit">Log in <span aria-hidden="true">→</span></button>
        </form>

        <p class="auth-switch">New to SynergySpace? <a href="register.php">Create account</a></p>
    </section>
</main>

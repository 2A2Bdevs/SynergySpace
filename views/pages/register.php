<?php
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$fullName = is_string($_POST['full_name'] ?? null) ? $_POST['full_name'] : '';
$email = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';
?>
<main class="auth-shell">
    <div class="auth-visual">
        <div class="auth-visual-content">
            <p class="auth-eyebrow">Cowork · Connect · Collaborate</p>
            <h2>Your next opportunity starts here.</h2>
            <p>Find the right workspace, meet people who share your ambitions, and bring your ideas to life.</p>
        </div>
    </div>

    <section class="auth-card" aria-labelledby="register-title">
        <p class="auth-eyebrow">Join SynergySpace</p>
        <h1 id="register-title">Create your account</h1>
        <p class="auth-description">Start with your details. We'll verify your email before you access member features.</p>

        <?php if (!empty($result['message'])): ?>
            <div class="auth-message error" role="alert"><?= $escape($result['message']) ?></div>
        <?php endif; ?>

        <form method="POST" action="register.php" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= $escape(AuthSession::csrfToken()) ?>">
            <label for="full_name">Full name</label>
            <input id="full_name" name="full_name" type="text" autocomplete="name" maxlength="120"
                   placeholder="Your full name" value="<?= $escape($fullName) ?>" required>

            <label for="email">Email address</label>
            <input id="email" name="email" type="email" autocomplete="email" maxlength="150"
                   placeholder="you@example.com" value="<?= $escape($email) ?>" required>

            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="new-password"
                   minlength="8" maxlength="72" placeholder="Create a password" required>
            <small class="auth-hint">Use at least 8 characters.</small>

            <button class="button button-primary auth-submit" type="submit">Create account <span aria-hidden="true">→</span></button>
        </form>

        <p class="auth-switch">Already have an account? <a href="login.php">Log in</a></p>
    </section>
</main>

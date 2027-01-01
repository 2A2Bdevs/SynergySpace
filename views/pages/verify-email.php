<?php
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$pending = AuthSession::pending();
?>
<main class="auth-single">
    <section class="auth-card auth-verify" aria-labelledby="verify-title">
        <span class="auth-symbol" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                <path d="m3 6 9 7 9-7"></path>
            </svg>
        </span>
        <p class="auth-eyebrow">One last step</p>
        <h1 id="verify-title">Verify your email</h1>
        <?php if ($pending): ?>
            <p class="auth-description">Enter the six-digit code for <strong><?= $escape($pending['email']) ?></strong>.</p>
        <?php else: ?>
            <p class="auth-description">Your verification session has ended. <a href="login.php">Log in again</a>.</p>
        <?php endif; ?>

        <?php if (!empty($result['message'])): ?>
            <div class="auth-message <?= !empty($result['success']) ? 'success' : 'error' ?>" role="status"><?= $escape($result['message']) ?></div>
        <?php endif; ?>

        <?php if ($pending): ?>
            <?php if (EmailService::isLocalTesting()): ?>
                <div class="local-test-note">
                    <strong>Local email testing</strong>
                    <p>No real email was sent. Open the local inbox in another tab to retrieve your test code.</p>
                    <a href="local-inbox.php" class="auth-local-link" target="_blank" rel="noopener">Open local test inbox ↗</a>
                </div>
            <?php endif; ?>
            <form method="POST" action="verify-email.php" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?= $escape(AuthSession::csrfToken()) ?>">
                <input type="hidden" name="action" value="verify">
                <label for="verification-code">Verification code</label>
                <input id="verification-code" class="code-input" name="code" type="text"
                       inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" minlength="6"
                       placeholder="000000" required>
                <button class="button button-primary auth-submit" type="submit">Verify email</button>
            </form>
            <form method="POST" action="verify-email.php" class="auth-resend">
                <input type="hidden" name="csrf_token" value="<?= $escape(AuthSession::csrfToken()) ?>">
                <input type="hidden" name="action" value="resend">
                <span>Didn't receive the code?</span>
                <button class="auth-text-button" type="submit">Resend code</button>
            </form>
            <p class="auth-hint">Codes expire after 10 minutes. Wait 60 seconds between requests.</p>
            <form method="POST" action="logout.php" class="auth-cancel">
                <input type="hidden" name="csrf_token" value="<?= $escape(AuthSession::csrfToken()) ?>">
                <button class="auth-text-button" type="submit">Cancel and return to homepage</button>
            </form>
        <?php endif; ?>
    </section>
</main>

<?php
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<main class="auth-single">
    <section class="auth-card auth-inbox" aria-labelledby="inbox-title">
        <span class="auth-symbol" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 4h16l2 10v6H2v-6L4 4Z"></path>
                <path d="M2 14h6l2 3h4l2-3h6"></path>
            </svg>
        </span>
        <p class="auth-eyebrow">Development only</p>
        <h1 id="inbox-title">Local test inbox</h1>
        <p class="auth-description">Simulated delivery for your current verification session. No messages leave your computer.</p>

        <?php if ($mail): ?>
            <div class="inbox-message">
                <p><strong>From</strong> SynergySpace (test)</p>
                <p><strong>To</strong> <?= $escape($mail['email']) ?></p>
                <p class="inbox-subject"><?= $escape($mail['subject']) ?></p>
                <p>Use this verification code to finish creating your account.</p>
                <div class="inbox-code" aria-label="Verification code"><?= $escape($mail['code']) ?></div>
                <p class="auth-hint">This code is valid for up to 10 minutes. A new request replaces the previous code.</p>
            </div>
        <?php else: ?>
            <div class="auth-message error">No current test message. Return to verification and request a new code.</div>
        <?php endif; ?>

        <a href="verify-email.php" class="button button-primary auth-submit">Back to verification</a>
        <a href="local-inbox.php" class="auth-back">Refresh inbox</a>
    </section>
</main>

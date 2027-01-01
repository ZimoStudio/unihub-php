
<?php
$flashError = $_SESSION['flash_error'] ?? null;
$flashSuccess = $_SESSION['flash_success'] ?? null;

unset(
    $_SESSION['flash_error'],
    $_SESSION['flash_success']
);

$email = $email ?? '';
?>

<section class="auth-wrap">
    <div class="auth-intro">
        <span class="eyebrow">EMAIL VERIFICATION</span>

        <h1>One more step to join UniHub.</h1>

        <p>
            Verify your email address to complete your account
            registration and get started with UniHub.
        </p>

        <div class="auth-intro-note">
            Your account security starts with a verified email.
        </div>
    </div>

    <div class="auth-card">
        <div class="verification-icon">
            <i data-lucide="mail-check"></i>
        </div>

        <div class="auth-card-heading">
            <h2>Check your email</h2>

            <p>
                We've sent a 6-digit verification code to
                <strong><?= e($email) ?></strong>.
            </p>
        </div>

        <?php if ($flashError): ?>
            <div class="auth-alert auth-alert-error">
                <?= e($flashError) ?>
            </div>
        <?php endif; ?>

        <?php if ($flashSuccess): ?>
            <div class="auth-alert auth-alert-success">
                <?= e($flashSuccess) ?>
            </div>
        <?php endif; ?>

        <form
            action="/unihub-php/verify-email"
            method="POST"
            class="auth-form"
        >
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="token">Verification code</label>

                <input
                    type="text"
                    id="token"
                    name="token"
                    class="verification-code-input"
                    placeholder="000000"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    maxlength="6"
                    pattern="[0-9]{6}"
                    required
                    autofocus
                >

                <p class="form-hint">
                    Enter the 6-digit code from your email.
                </p>
            </div>

            <button
                type="submit"
                class="button button-primary button-full"
            >
                Verify email
                <i data-lucide="arrow-right"></i>
            </button>
        </form>

        <div class="verification-resend">
            <p>Didn't receive the code?</p>

            <form
                action="/unihub-php/verify-email/resend"
                method="POST"
            >
                <?= csrf_field() ?>

                <button
                    type="submit"
                    class="verification-resend-button"
                >
                    Resend verification code
                </button>
            </form>
        </div>

        <p class="auth-switch">
            Already verified?
            <a href="/unihub-php/login">Log in</a>
        </p>
    </div>
</section>

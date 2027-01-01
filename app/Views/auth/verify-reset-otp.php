
<?php
$flashError = $_SESSION['flash_error'] ?? null;
$flashSuccess = $_SESSION['flash_success'] ?? null;

unset($_SESSION['flash_error'], $_SESSION['flash_success']);
?>

<section class="auth-wrap">
    <div class="auth-intro">
        <span class="eyebrow">EMAIL VERIFICATION</span>
        <h1>Check your inbox.</h1>
        <p>
            We've sent a six-digit password reset code
            to your registered email address.
        </p>
        <div class="auth-intro-note">
            The verification code expires in 10 minutes.
        </div>
    </div>

    <div class="auth-card">
        <div class="auth-card-heading">
            <h2>Enter verification code</h2>
            <p>
                Code sent to
                <strong><?= e($email) ?></strong>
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
            action="/unihub-php/verify-reset-otp"
            method="POST"
            class="auth-form"
        >
            <?= csrf_field() ?>

            <label for="token">6-digit verification code</label>

            <input
                id="token"
                type="text"
                name="token"
                placeholder="000000"
                inputmode="numeric"
                autocomplete="one-time-code"
                maxlength="6"
                pattern="[0-9]{6}"
                required
            >

            <button type="submit" class="button button-primary">
                Verify code
            </button>
        </form>

        <p class="auth-switch">
            <a href="/unihub-php/forgot-password">
                Request another code
            </a>
        </p>
    </div>
</section>

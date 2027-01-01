
<?php
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_error']);
?>

<section class="auth-wrap">
    <div class="auth-intro">
        <span class="eyebrow">ACCOUNT RECOVERY</span>
        <h1>Forgot your password?</h1>
        <p>
            Don't worry. Enter your registered email address
            and we'll send you a verification code.
        </p>
        <div class="auth-intro-note">
            Your UniHub account is just a few steps away.
        </div>
    </div>

    <div class="auth-card">
        <div class="auth-card-heading">
            <h2>Reset password</h2>
            <p>Enter the email associated with your account.</p>
        </div>

        <?php if ($flashError): ?>
            <div class="auth-alert auth-alert-error">
                <?= e($flashError) ?>
            </div>
        <?php endif; ?>

        <form
            action="/unihub-php/forgot-password"
            method="POST"
            class="auth-form"
        >
            <?= csrf_field() ?>

            <label for="email">Email address</label>
            <input
                id="email"
                type="email"
                name="email"
                placeholder="you@example.com"
                autocomplete="email"
                required
            >

            <button type="submit" class="button button-primary">
                Send verification code
            </button>
        </form>

        <p class="auth-switch">
            Remember your password?
            <a href="/unihub-php/login">Back to login</a>
        </p>
    </div>
</section>


<?php
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_error']);
?>

<section class="auth-wrap">
    <div class="auth-intro">
        <span class="eyebrow">NEW PASSWORD</span>
        <h1>Create a new password.</h1>
        <p>
            Choose a strong password to keep your
            UniHub account secure.
        </p>
        <div class="auth-intro-note">
            You're almost done!
        </div>
    </div>

    <div class="auth-card">
        <div class="auth-card-heading">
            <h2>Set new password</h2>
            <p>Your new password must contain at least 8 characters.</p>
        </div>

        <?php if ($flashError): ?>
            <div class="auth-alert auth-alert-error">
                <?= e($flashError) ?>
            </div>
        <?php endif; ?>

        <form
            action="/unihub-php/reset-password"
            method="POST"
            class="auth-form"
        >
            <?= csrf_field() ?>

            <label for="password">New password</label>
            <input
                id="password"
                type="password"
                name="password"
                minlength="8"
                maxlength="72"
                autocomplete="new-password"
                required
            >

            <label for="confirm_password">Confirm new password</label>
            <input
                id="confirm_password"
                type="password"
                name="confirm_password"
                minlength="8"
                maxlength="72"
                autocomplete="new-password"
                required
            >

            <button type="submit" class="button button-primary">
                Update password
            </button>
        </form>
    </div>
</section>

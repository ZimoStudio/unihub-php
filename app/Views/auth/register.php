
<?php
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_error']);
?>

<section class="auth-wrap">
    <div class="auth-intro">
        <span class="eyebrow">JOIN UNIHUB</span>

        <h1>Start your UniHub journey.</h1>

        <p>
            Create your account to discover products,
            connect with student sellers and be part of
            the UniHub community.
        </p>

        <div class="auth-intro-note">
            Your campus marketplace starts here.
        </div>
    </div>

    <div class="auth-card">
        <div class="auth-card-heading">
            <h2>Create an account</h2>
            <p>Enter your details to get started.</p>
        </div>

        <?php if ($flashError): ?>
            <div class="auth-alert auth-alert-error">
                <?= e($flashError) ?>
            </div>
        <?php endif; ?>

        <form
            action="/unihub-php/register"
            method="POST"
            class="auth-form"
        >
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="full_name">Full name</label>

                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    placeholder="Enter your full name"
                    value="<?= e($_POST['full_name'] ?? '') ?>"
                    minlength="2"
                    maxlength="80"
                    autocomplete="name"
                    required
                >
            </div>

            <div class="form-group">
                <label for="email">Email address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    value="<?= e($_POST['email'] ?? '') ?>"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>

                <div class="password-input-wrap">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Create a password"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                    <button
                        type="button"
                        class="password-toggle"
                        data-password-toggle="password"
                        aria-label="Show password"
                    >
                        <i data-lucide="eye"></i>
                    </button>
                </div>

                <p class="form-hint">
                    Use at least 8 characters.
                </p>
            </div>

            <div class="form-group">
                <label for="confirm_password">
                    Confirm password
                </label>

                <div class="password-input-wrap">
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        placeholder="Re-enter your password"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                    <button
                        type="button"
                        class="password-toggle"
                        data-password-toggle="confirm_password"
                        aria-label="Show password"
                    >
                        <i data-lucide="eye"></i>
                    </button>
                </div>
            </div>

            <button
                type="submit"
                class="button button-primary button-full"
            >
                Create account
                <i data-lucide="arrow-right"></i>
            </button>
        </form>

        <p class="auth-switch">
            Already have an account?
            <a href="/unihub-php/login">Log in</a>
        </p>
    </div>
</section>

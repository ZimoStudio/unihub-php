
<?php

$escape = static fn ($value) => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$fullName = $profile['full_name'] ?? '';
$username = $profile['username'] ?? '';
$phone = $profile['phone'] ?? '';
$aboutMe = $profile['about_me'] ?? '';
$email = $profile['email'] ?? '';
$avatar = $profile['avatar_url'] ?? '';
$university = $profile['university'] ?? '';
$isVerified = (bool) ($profile['is_student_verified'] ?? false);

$initial = strtoupper(substr($fullName ?: 'U', 0, 1));

$flashError = $_SESSION['flash_error'] ?? null;
$flashSuccess = $_SESSION['flash_success'] ?? null;

unset($_SESSION['flash_error'], $_SESSION['flash_success']);

?>

<div class="account-page">

    <div class="account-heading">
        <div>
            <span class="account-eyebrow">UNIHUB ACCOUNT</span>
            <h1>My Account</h1>
            <p>Manage your personal information and account details.</p>
        </div>

        <a href="/unihub-php/" class="button button-secondary">
            Back to Home
        </a>
    </div>

    <?php if ($flashError): ?>
        <div class="account-alert account-alert-error">
            <?= $escape($flashError) ?>
        </div>
    <?php endif; ?>

    <?php if ($flashSuccess): ?>
        <div class="account-alert account-alert-success">
            <?= $escape($flashSuccess) ?>
        </div>
    <?php endif; ?>

    <section class="account-profile-card">

        <div class="account-avatar">
            <?php if ($avatar): ?>
                <img
                    src="<?= $escape($avatar) ?>"
                    alt="Profile picture"
                >
            <?php else: ?>
                <span><?= $escape($initial) ?></span>
            <?php endif; ?>
        </div>

        <div class="account-profile-info">
            <h2><?= $escape($fullName ?: 'Your Name') ?></h2>

            <?php if ($username): ?>
                <p>@<?= $escape($username) ?></p>
            <?php endif; ?>

            <div class="account-verification">
                <?php if ($isVerified): ?>
                    <span class="verification-verified">
                        ✓ Verified Student
                    </span>
                <?php else: ?>
                    <span class="verification-pending">
                        Student Not Verified
                    </span>
                <?php endif; ?>
            </div>

            <?php if ($university): ?>
                <p class="account-university">
                    <?= $escape($university) ?>
                </p>
            <?php endif; ?>
        </div>

    </section>

    <section class="account-section">

        <div class="account-section-heading">
            <div>
                <h2>Personal Information</h2>
                <p>Update your personal details below.</p>
            </div>
        </div>

        <form
            action="/unihub-php/account/update"
            method="POST"
            class="account-form"
        >

            <?= csrf_field() ?>

            <div class="account-form-grid">

                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        value="<?= $escape($fullName) ?>"
                        maxlength="80"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="<?= $escape($username) ?>"
                        maxlength="50"
                        placeholder="Choose a username"
                    >
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        value="<?= $escape($email) ?>"
                        readonly
                    >
                    <small>Your registered email cannot be changed here.</small>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        value="<?= $escape($phone) ?>"
                        maxlength="30"
                        placeholder="Enter your phone number"
                    >
                </div>

                <div class="form-group account-form-full">
                    <label for="about_me">About Me</label>
                    <textarea
                        id="about_me"
                        name="about_me"
                        rows="4"
                        placeholder="Tell other students a little about yourself..."
                    ><?= $escape($aboutMe) ?></textarea>
                </div>

            </div>

            <div class="account-form-actions">
                <button
                    type="submit"
                    class="button button-primary"
                >
                    Save Changes
                </button>
            </div>

        </form>

    </section>

    <section class="account-section account-student-section">

        <div>
            <h2>Student Verification</h2>
            <p>
                <?= $isVerified
                    ? 'Your student account has been verified.'
                    : 'Verify your student identity to access student features.' ?>
            </p>
        </div>

        <div class="account-student-details">
            <div>
                <span>Student Email</span>
                <strong>
                    <?= $escape($profile['student_email'] ?: 'Not provided') ?>
                </strong>
            </div>

            <div>
                <span>Verification Status</span>
                <strong>
                    <?= $isVerified ? 'Verified' : 'Not Verified' ?>
                </strong>
            </div>
        </div>

    </section>

</div>

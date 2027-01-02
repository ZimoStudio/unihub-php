<?php
$base = '/unihub-php';

$e = static fn ($value) => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);
?>

<main class="support-page support-form-page">

    <a href="<?= $base ?>/support" class="support-back-link">
        <i data-lucide="arrow-left"></i>
        Back to Help & Support
    </a>

    <section class="support-form-card">

        <span class="support-eyebrow">CONTACT UNIHUB</span>

        <h1>Submit a Support Ticket</h1>

        <p>
            Tell us what happened. Our support team will review
            your request and respond through this ticket.
        </p>

        <form
            action="<?= $base ?>/support/new"
            method="POST"
            class="support-form"
        >

            <?= csrf_field() ?>

            <div class="support-field">
                <label for="subject">Subject</label>

                <input
                    type="text"
                    id="subject"
                    name="subject"
                    minlength="5"
                    maxlength="180"
                    placeholder="Briefly describe your issue"
                    required
                >
            </div>

            <div class="support-field">
                <label for="category">Category</label>

                <select id="category" name="category" required>
                    <option value="account">Account</option>
                    <option value="orders">Orders & COD</option>
                    <option value="payment">Payment</option>
                    <option value="listing">Product Listing</option>
                    <option value="technical">Technical Issue</option>
                    <option value="other">Other</option>
                </select>
            </div>

            <div class="support-field">
                <label for="message">Description</label>

                <textarea
                    id="message"
                    name="message"
                    rows="7"
                    minlength="10"
                    maxlength="10000"
                    placeholder="Explain the issue and include relevant details..."
                    required
                ></textarea>

                <small>
                    Please do not include your password or OTP in the message.
                </small>
            </div>

            <div class="support-form-actions">
                <a href="<?= $base ?>/support" class="support-cancel-button">
                    Cancel
                </a>

                <button type="submit" class="support-primary-button">
                    Submit Ticket
                    <i data-lucide="arrow-right"></i>
                </button>
            </div>

        </form>

    </section>

</main>
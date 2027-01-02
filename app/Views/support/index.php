<?php
$base = '/unihub-php';

$e = static fn ($value) => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$statusLabels = [
    'open' => 'Open',
    'in_progress' => 'In Progress',
    'resolved' => 'Resolved',
    'closed' => 'Closed',
];

$categoryLabels = [
    'account' => 'Account',
    'orders' => 'Orders',
    'payment' => 'Payment',
    'listing' => 'Listing',
    'technical' => 'Technical',
    'other' => 'Other',
];
?>

<main class="support-page">

    <section class="support-hero">
        <span class="support-eyebrow">UNIHUB SUPPORT</span>
        <h1>How can we help?</h1>
        <p>
            Find answers to common questions or contact our support team
            if you need further assistance.
        </p>

        <a href="<?= $base ?>/support/new" class="support-primary-button">
            <i data-lucide="message-square-plus"></i>
            Submit a Ticket
        </a>
    </section>

    <section class="support-section">
        <div class="support-section-heading">
            <div>
                <span class="support-eyebrow">SELF SERVICE</span>
                <h2>Frequently Asked Questions</h2>
                <p>Quick answers to common UniHub questions.</p>
            </div>
        </div>

        <div class="support-faq-list">

            <details class="support-faq-item">
                <summary>How do I become a verified student?</summary>
                <p>
                    Open your account settings and complete the student
                    verification process using your university student email.
                </p>
            </details>

            <details class="support-faq-item">
                <summary>How do I sell an item on UniHub?</summary>
                <p>
                    Select Sell an Item, complete the listing details,
                    upload product images and publish your listing.
                </p>
            </details>

            <details class="support-faq-item">
                <summary>How does a COD order work?</summary>
                <p>
                    The buyer submits an order, and the seller can accept
                    or reject it. After acceptance, both parties can follow
                    the order handover and confirmation process.
                </p>
            </details>

            <details class="support-faq-item">
                <summary>Can I cancel a COD order?</summary>
                <p>
                    Cancellation availability depends on the current order
                    status and the actions supported by UniHub.
                </p>
            </details>

            <details class="support-faq-item">
                <summary>What should I do if I suspect a scam?</summary>
                <p>
                    Do not share passwords or verification codes.
                    Keep relevant transaction evidence and contact UniHub
                    Support with the details.
                </p>
            </details>

        </div>
    </section>

    <section class="support-section">
        <div class="support-section-heading support-ticket-heading">
            <div>
                <span class="support-eyebrow">YOUR REQUESTS</span>
                <h2>My Support Tickets</h2>
                <p>Track your submitted support requests.</p>
            </div>

            <a href="<?= $base ?>/support/new" class="support-secondary-button">
                New Ticket
            </a>
        </div>

        <?php if (empty($tickets)): ?>

            <div class="support-empty">
                <i data-lucide="inbox"></i>
                <h3>No support tickets yet</h3>
                <p>
                    If you need help, submit a ticket and our team
                    will review your request.
                </p>
                <a href="<?= $base ?>/support/new">
                    Contact Support
                </a>
            </div>

        <?php else: ?>

            <div class="support-ticket-list">

                <?php foreach ($tickets as $ticket): ?>

                    <a
                        class="support-ticket-card"
                        href="<?= $base ?>/support/ticket/<?= $e($ticket['id']) ?>"
                    >
                        <div class="support-ticket-main">
                            <strong><?= $e($ticket['subject']) ?></strong>

                            <span>
                                <?= $e($categoryLabels[$ticket['category']] ?? 'Other') ?>
                                ·
                                <?= $e(date('d M Y', strtotime($ticket['created_at']))) ?>
                            </span>
                        </div>

                        <span class="support-status support-status-<?= $e($ticket['status']) ?>">
                            <?= $e($statusLabels[$ticket['status']] ?? $ticket['status']) ?>
                        </span>

                        <i data-lucide="chevron-right"></i>
                    </a>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>
    </section>

</main>
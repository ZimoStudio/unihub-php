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

$isClosed = in_array(
    $ticket['status'],
    ['resolved', 'closed'],
    true
);
?>

<main class="support-page support-conversation-page">

    <a href="<?= $base ?>/support" class="support-back-link">
        <i data-lucide="arrow-left"></i>
        Back to Support
    </a>

    <section class="support-conversation-header">

        <div>
            <span class="support-eyebrow">SUPPORT TICKET</span>

            <h1><?= $e($ticket['subject']) ?></h1>

            <p>
                <?= $e($categoryLabels[$ticket['category']] ?? 'Other') ?>
                ·
                Submitted
                <?= $e(date('d M Y, g:i A', strtotime($ticket['created_at']))) ?>
            </p>
        </div>

        <span class="support-status support-status-<?= $e($ticket['status']) ?>">
            <?= $e($statusLabels[$ticket['status']] ?? $ticket['status']) ?>
        </span>

    </section>

    <section class="support-conversation">

        <article class="support-message support-message-original">

            <div class="support-message-heading">
                <strong>Your Request</strong>
                <time>
                    <?= $e(date('d M Y, g:i A', strtotime($ticket['created_at']))) ?>
                </time>
            </div>

            <p><?= nl2br($e($ticket['message'])) ?></p>

        </article>

        <?php foreach ($replies as $reply): ?>

            <article class="support-message <?= !empty($reply['is_admin_reply']) ? 'support-message-admin' : 'support-message-user' ?>">

                <div class="support-message-heading">

                    <strong>
                        <?= !empty($reply['is_admin_reply'])
                            ? 'UniHub Support'
                            : $e($reply['sender_name']) ?>
                    </strong>

                    <time>
                        <?= $e(date('d M Y, g:i A', strtotime($reply['created_at']))) ?>
                    </time>

                </div>

                <p><?= nl2br($e($reply['message'])) ?></p>

            </article>

        <?php endforeach; ?>

    </section>

    <?php if (!$isClosed): ?>

        <section class="support-reply-card">

            <h2>Send a Reply</h2>

            <form
                action="<?= $base ?>/support/ticket/<?= $e($ticket['id']) ?>/reply"
                method="POST"
                class="support-form"
            >

                <?= csrf_field() ?>

                <div class="support-field">
                    <label for="message">Your Message</label>

                    <textarea
                        id="message"
                        name="message"
                        rows="5"
                        minlength="2"
                        maxlength="10000"
                        placeholder="Write your message..."
                        required
                    ></textarea>
                </div>

                <button type="submit" class="support-primary-button">
                    Send Reply
                    <i data-lucide="send"></i>
                </button>

            </form>

        </section>

    <?php else: ?>

        <div class="support-closed-notice">
            <i data-lucide="lock"></i>
            This ticket has been closed. Submit a new ticket if you need further assistance.
        </div>

    <?php endif; ?>

</main>

<?php

$base = '/unihub-php';

$e = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$notificationIcons = [
    // General order notifications
    'order' => 'shopping-bag',
    'order_created' => 'shopping-bag',
    'order_accepted' => 'check-circle',
    'order_rejected' => 'x-circle',
    'order_cancelled' => 'x-circle',
    'order_handover' => 'package-check',
    'order_completed' => 'check-check',

    // COD notifications
    'new_cod_order' => 'shopping-bag',
    'cod_order_accepted' => 'check-circle',
    'cod_order_rejected' => 'x-circle',
    'cod_handover_submitted' => 'package-check',
    'cod_order_completed' => 'check-check',

    // Other notifications
    'review' => 'star',
    'message' => 'message-circle',
    'system' => 'bell',
];

?>

<main class="notifications-page">

    <div class="notifications-heading">

        <div>
            <span class="notifications-eyebrow">
                YOUR UNIHUB
            </span>

            <h1>Notifications</h1>

            <p>
                Updates about your orders and activity.
            </p>

            <span class="notifications-count">
                <?= (int) ($unreadCount ?? 0) ?>
                unread notifications
            </span>
        </div>

        <?php if (($unreadCount ?? 0) > 0): ?>

            <form
                method="POST"
                action="<?= $base ?>/notifications/read-all"
            >
                <?= csrf_field() ?>

                <button
                    class="notifications-read-all"
                    type="submit"
                >
                    <i data-lucide="check-check"></i>
                    Mark all as read
                </button>
            </form>

        <?php endif; ?>

    </div>

    <?php if (empty($notifications)): ?>

        <section class="notifications-empty">

            <div class="notifications-empty-icon">
                <i data-lucide="bell"></i>
            </div>

            <h2>You're all caught up</h2>

            <p>
                New updates will appear here.
            </p>

            <a href="<?= $base ?>/marketplace">
                Explore Marketplace
            </a>

        </section>

    <?php else: ?>

        <section class="notifications-list">

            <?php foreach ($notifications as $item): ?>

                <?php
                $type = (string) ($item['type'] ?? 'system');

                $icon = $notificationIcons[$type] ?? 'bell';

                $isUnread = (int) ($item['is_read'] ?? 0) === 0;

                $createdAt = !empty($item['created_at'])
                    ? strtotime($item['created_at'])
                    : false;
                ?>

                <article
                    class="notification-item <?= $isUnread ? 'unread' : 'read' ?>"
                >

                    <div class="notification-icon">
                        <i data-lucide="<?= $e($icon) ?>"></i>
                    </div>

                    <div class="notification-copy">

                        <div class="notification-title-row">

                            <strong>
                                <?= $e($item['title']) ?>
                            </strong>

                            <?php if ($isUnread): ?>
                                <span class="notification-unread-dot"></span>
                            <?php endif; ?>

                        </div>

                        <p>
                            <?= nl2br($e($item['message'])) ?>
                        </p>

                        <?php if ($createdAt !== false): ?>

                            <time datetime="<?= $e(date('c', $createdAt)) ?>">
                                <?= $e(date('d M Y, g:i A', $createdAt)) ?>
                            </time>

                        <?php endif; ?>

                    </div>

                    <div class="notification-actions">

                        <?php if (!empty($item['action_url'])): ?>

                            <a href="<?= $e($item['action_url']) ?>">
                                View
                                <i data-lucide="arrow-up-right"></i>
                            </a>

                        <?php endif; ?>

                        <?php if ($isUnread): ?>

                            <form
                                method="POST"
                                action="<?= $base ?>/notifications/<?= $e($item['id']) ?>/read"
                            >
                                <?= csrf_field() ?>

                                <button type="submit">
                                    Mark read
                                </button>

                            </form>

                        <?php else: ?>

                            <span class="notification-read-label">
                                <i data-lucide="check"></i>
                                Read
                            </span>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endforeach; ?>

        </section>

    <?php endif; ?>

</main>

<?php
$base = '/unihub-php';
$e = static fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<main class="notifications-page">
    <div class="notifications-heading">
        <div>
            <span class="notifications-eyebrow">YOUR UNIHUB</span>
            <h1>Notifications</h1>
            <p>Updates about your orders and activity.</p>
        </div>
        <?php if (($unreadCount ?? 0) > 0): ?>
            <form method="POST" action="<?= $base ?>/notifications/read-all">
                <?= csrf_field() ?>
                <button class="notifications-read-all" type="submit">Mark all as read</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (empty($notifications)): ?>
        <section class="notifications-empty">
            <i data-lucide="bell"></i>
            <h2>You're all caught up</h2>
            <p>New updates will appear here.</p>
        </section>
    <?php else: ?>
        <section class="notifications-list">
            <?php foreach ($notifications as $item): ?>
                <article class="notification-item <?= empty($item['is_read']) ? 'unread' : '' ?>">
                    <div class="notification-icon"><i data-lucide="bell"></i></div>
                    <div class="notification-copy">
                        <strong><?= $e($item['title']) ?></strong>
                        <p><?= $e($item['message']) ?></p>
                        <time><?= $e(date('d M Y, g:i A', strtotime($item['created_at']))) ?></time>
                    </div>
                    <div class="notification-actions">
                        <?php if (!empty($item['action_url'])): ?>
                            <a href="<?= $e($item['action_url']) ?>">View</a>
                        <?php endif; ?>
                        <?php if (empty($item['is_read'])): ?>
                            <form method="POST" action="<?= $base ?>/notifications/<?= $e($item['id']) ?>/read">
                                <?= csrf_field() ?>
                                <button type="submit">Mark read</button>
                            </form>
                        <?php else: ?>
                            <span class="notification-read-label">Read</span>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>

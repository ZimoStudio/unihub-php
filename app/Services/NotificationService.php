<?php

final class NotificationService
{
    public function __construct(private PDO $db)
    {
    }

    private function uuid(): string
    {
        $data = random_bytes(16);

        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        $hex = bin2hex($data);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12)
        );
    }

    public function create(
        string $userId,
        string $type,
        string $title,
        string $message,
        ?string $actorId = null,
        ?string $actionUrl = null,
        ?string $relatedId = null
    ): void {
        if ($userId === '') {
            throw new InvalidArgumentException(
                'Notification recipient is required.'
            );
        }

        $stmt = $this->db->prepare("
            INSERT INTO notifications (
                id,
                user_id,
                actor_id,
                type,
                title,
                message,
                action_url,
                related_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $this->uuid(),
            $userId,
            $actorId,
            mb_substr($type, 0, 60),
            mb_substr($title, 0, 160),
            mb_substr($message, 0, 500),
            $actionUrl !== null
                ? mb_substr($actionUrl, 0, 500)
                : null,
            $relatedId,
        ]);
    }

    public function latest(
        string $userId,
        int $limit = 30
    ): array {
        $limit = max(1, min(100, $limit));

        $stmt = $this->db->prepare("
            SELECT
                id,
                actor_id,
                type,
                title,
                message,
                action_url,
                related_id,
                is_read,
                read_at,
                created_at
            FROM notifications
            WHERE user_id = ?
            ORDER BY created_at DESC, id DESC
            LIMIT {$limit}
        ");

        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function unreadCount(string $userId): int
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM notifications
            WHERE user_id = ?
            AND is_read = 0
        ");

        $stmt->execute([$userId]);

        return (int) $stmt->fetchColumn();
    }

    public function markRead(
        string $userId,
        string $notificationId
    ): bool {
        $stmt = $this->db->prepare("
            UPDATE notifications
            SET
                is_read = 1,
                read_at = COALESCE(read_at, NOW())
            WHERE id = ?
            AND user_id = ?
            AND is_read = 0
        ");

        $stmt->execute([
            $notificationId,
            $userId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function markAllRead(string $userId): void
    {
        $stmt = $this->db->prepare("
            UPDATE notifications
            SET
                is_read = 1,
                read_at = COALESCE(read_at, NOW())
            WHERE user_id = ?
            AND is_read = 0
        ");

        $stmt->execute([$userId]);
    }
}
<?php

final class NotificationService
{
    public function __construct(private PDO $db)
    {
    }

    private function uuid(): string
    {
        return sprintf('%s-%s-%s-%s-%s',
            bin2hex(random_bytes(4)),
            bin2hex(random_bytes(2)),
            bin2hex(random_bytes(2)),
            bin2hex(random_bytes(2)),
            bin2hex(random_bytes(6))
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
        $stmt = $this->db->prepare("
            INSERT INTO notifications
                (id, user_id, actor_id, type, title, message, action_url, related_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $this->uuid(), $userId, $actorId, $type,
            mb_substr($title, 0, 160),
            mb_substr($message, 0, 500),
            $actionUrl, $relatedId
        ]);
    }

    public function latest(string $userId, int $limit = 30): array
    {
        $limit = max(1, min(100, $limit));
        $stmt = $this->db->prepare("
            SELECT id, actor_id, type, title, message, action_url,
                   related_id, is_read, created_at
            FROM notifications
            WHERE user_id = ?
            ORDER BY created_at DESC
            LIMIT {$limit}
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function unreadCount(string $userId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0"
        );
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    public function markRead(string $userId, string $notificationId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE notifications
            SET is_read = 1, read_at = COALESCE(read_at, NOW())
            WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([$notificationId, $userId]);
        return $stmt->rowCount() > 0;
    }

    public function markAllRead(string $userId): void
    {
        $stmt = $this->db->prepare("
            UPDATE notifications
            SET is_read = 1, read_at = COALESCE(read_at, NOW())
            WHERE user_id = ? AND is_read = 0
        ");
        $stmt->execute([$userId]);
    }
}

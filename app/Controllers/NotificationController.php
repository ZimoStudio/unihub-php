<?php

final class NotificationController
{
    private PDO $db;
    private NotificationService $notifications;
    private const BASE_URL = '/unihub-php';

    public function __construct()
    {
        $this->db = Database::connection();
        $this->notifications = new NotificationService($this->db);
    }

    private function userId(): string
    {
        $id = $_SESSION['auth']['user']['id'] ?? '';
        if (!is_string($id) || $id === '') {
            header('Location: ' . self::BASE_URL . '/login');
            exit;
        }
        return $id;
    }

    public function index(): void
    {
        $userId = $this->userId();
        view('notifications/index', [
            'pageTitle' => 'Notifications | UniHub',
            'notifications' => $this->notifications->latest($userId),
            'unreadCount' => $this->notifications->unreadCount($userId),
        ]);
    }

    public function markRead(string $id): void
    {
        verify_csrf();
        $userId = $this->userId();
        if (!preg_match('/^[0-9a-f-]{36}$/i', $id)) {
            http_response_code(404);
            return;
        }
        $this->notifications->markRead($userId, $id);
        header('Location: ' . self::BASE_URL . '/notifications');
        exit;
    }

    public function markAllRead(): void
    {
        verify_csrf();
        $this->notifications->markAllRead($this->userId());
        header('Location: ' . self::BASE_URL . '/notifications');
        exit;
    }
}

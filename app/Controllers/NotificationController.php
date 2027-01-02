<?php

final class NotificationController
{
    private PDO $db;
    private NotificationService $notifications;

    private const BASE_URL = '/unihub-php';

    public function __construct()
    {
        $this->db = Database::connection();

        $this->notifications = new NotificationService(
            $this->db
        );
    }

    private function userId(): string
    {
        $id = $_SESSION['auth']['user']['id'] ?? null;

        if (!is_string($id) || $id === '') {
            header('Location: ' . self::BASE_URL . '/login');
            exit;
        }

        return $id;
    }

    public function index(): void
    {
        $userId = $this->userId();

        $notifications = $this->notifications->latest($userId);

        $unreadCount = $this->notifications->unreadCount(
            $userId
        );

        view('notifications/index', [
            'pageTitle' => 'Notifications | UniHub',
            'currentPage' => 'notifications',
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
        ]);
    }

    public function markRead(string $id): void
    {
        verify_csrf();

        $userId = $this->userId();

        if (
            !preg_match(
                '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
                $id
            )
        ) {
            http_response_code(404);
            return;
        }

        $this->notifications->markRead(
            $userId,
            $id
        );

        header(
            'Location: ' . self::BASE_URL . '/notifications'
        );

        exit;
    }

    public function markAllRead(): void
    {
        verify_csrf();

        $userId = $this->userId();

        $this->notifications->markAllRead($userId);

        $_SESSION['flash_success'] =
            'Semua notifikasi telah ditandakan sebagai dibaca.';

        header(
            'Location: ' . self::BASE_URL . '/notifications'
        );

        exit;
    }
}
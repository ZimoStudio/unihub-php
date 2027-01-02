<?php

final class SupportController
{
    private PDO $db;

    private const BASE_URL = '/unihub-php';

    public function __construct()
    {
        $this->db = Database::connection();
    }

    private function requireLogin(): string
    {
        $userId = $_SESSION['auth']['user']['id'] ?? null;

        if (!is_string($userId) || $userId === '') {
            $_SESSION['flash_error'] = 'Sila log masuk untuk menggunakan Help & Support.';
            header('Location: ' . self::BASE_URL . '/login');
            exit;
        }

        return $userId;
    }

    private function redirect(string $path): void
    {
        header('Location: ' . self::BASE_URL . $path);
        exit;
    }

    private function uuid(): string
    {
        $data = random_bytes(16);

        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    public function index(): void
    {
        $userId = $this->requireLogin();

        $stmt = $this->db->prepare("
            SELECT
                id,
                subject,
                category,
                status,
                created_at,
                updated_at
            FROM support_tickets
            WHERE user_id = ?
            ORDER BY updated_at DESC
        ");

        $stmt->execute([$userId]);

        view('support/index', [
            'pageTitle' => 'Help & Support | UniHub',
            'tickets' => $stmt->fetchAll(PDO::FETCH_ASSOC),
        ]);
    }

    public function create(): void
    {
        $this->requireLogin();

        view('support/create', [
            'pageTitle' => 'Submit a Ticket | UniHub',
        ]);
    }

    public function store(): void
    {
        verify_csrf();

        $userId = $this->requireLogin();

        $subject = trim((string) ($_POST['subject'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? 'other'));
        $message = trim((string) ($_POST['message'] ?? ''));

        $allowedCategories = [
            'account',
            'orders',
            'payment',
            'listing',
            'technical',
            'other',
        ];

        if (
            mb_strlen($subject) < 5 ||
            mb_strlen($subject) > 180
        ) {
            $_SESSION['flash_error'] =
                'Subject mestilah antara 5 hingga 180 aksara.';

            $this->redirect('/support/new');
        }

        if (!in_array($category, $allowedCategories, true)) {
            $_SESSION['flash_error'] = 'Kategori support tidak sah.';
            $this->redirect('/support/new');
        }

        if (
            mb_strlen($message) < 10 ||
            mb_strlen($message) > 10000
        ) {
            $_SESSION['flash_error'] =
                'Mesej mestilah antara 10 hingga 10,000 aksara.';

            $this->redirect('/support/new');
        }

        try {
            $this->db->beginTransaction();

            $ticketId = $this->uuid();

            $stmt = $this->db->prepare("
                INSERT INTO support_tickets (
                    id,
                    user_id,
                    subject,
                    category,
                    message,
                    status,
                    priority
                )
                VALUES (?, ?, ?, ?, ?, 'open', 'normal')
            ");

            $stmt->execute([
                $ticketId,
                $userId,
                $subject,
                $category,
                $message,
            ]);

            $this->db->commit();

            $_SESSION['flash_success'] =
                'Support ticket berjaya dihantar.';

            $this->redirect('/support/ticket/' . $ticketId);

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log('Support ticket creation error: ' . $e->getMessage());

            $_SESSION['flash_error'] =
                'Ticket tidak berjaya dihantar. Sila cuba lagi.';

            $this->redirect('/support/new');
        }
    }

    public function show(string $ticketId): void
    {
        $userId = $this->requireLogin();

        $stmt = $this->db->prepare("
            SELECT
                t.*,
                COALESCE(p.full_name, u.email) AS requester_name
            FROM support_tickets t
            INNER JOIN users u ON u.id = t.user_id
            LEFT JOIN profiles p ON p.user_id = u.id
            WHERE t.id = ?
              AND t.user_id = ?
            LIMIT 1
        ");

        $stmt->execute([$ticketId, $userId]);

        $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$ticket) {
            http_response_code(404);

            view('errors/404', [
                'pageTitle' => 'Ticket Not Found | UniHub',
            ]);

            return;
        }

        $replyStmt = $this->db->prepare("
            SELECT
                r.*,
                COALESCE(p.full_name, u.email) AS sender_name,
                p.avatar_url AS sender_avatar,
                u.role AS sender_role
            FROM support_ticket_replies r
            INNER JOIN users u ON u.id = r.user_id
            LEFT JOIN profiles p ON p.user_id = u.id
            WHERE r.ticket_id = ?
            ORDER BY r.created_at ASC
        ");

        $replyStmt->execute([$ticketId]);

        view('support/show', [
            'pageTitle' => 'Support Ticket | UniHub',
            'ticket' => $ticket,
            'replies' => $replyStmt->fetchAll(PDO::FETCH_ASSOC),
        ]);
    }

    public function reply(string $ticketId): void
    {
        verify_csrf();

        $userId = $this->requireLogin();

        $message = trim((string) ($_POST['message'] ?? ''));

        if (
            mb_strlen($message) < 2 ||
            mb_strlen($message) > 10000
        ) {
            $_SESSION['flash_error'] =
                'Balasan mestilah antara 2 hingga 10,000 aksara.';

            $this->redirect('/support/ticket/' . $ticketId);
        }

        try {
            $this->db->beginTransaction();

            $ticketStmt = $this->db->prepare("
                SELECT id, status
                FROM support_tickets
                WHERE id = ?
                  AND user_id = ?
                FOR UPDATE
            ");

            $ticketStmt->execute([$ticketId, $userId]);

            $ticket = $ticketStmt->fetch(PDO::FETCH_ASSOC);

            if (!$ticket) {
                throw new RuntimeException('Ticket tidak dijumpai.');
            }

            if (in_array($ticket['status'], ['resolved', 'closed'], true)) {
                throw new RuntimeException(
                    'Ticket ini telah ditutup. Sila hantar ticket baharu jika perlukan bantuan lanjut.'
                );
            }

            $replyStmt = $this->db->prepare("
                INSERT INTO support_ticket_replies (
                    id,
                    ticket_id,
                    user_id,
                    message,
                    is_admin_reply
                )
                VALUES (?, ?, ?, ?, 0)
            ");

            $replyStmt->execute([
                $this->uuid(),
                $ticketId,
                $userId,
                $message,
            ]);

            $this->db->prepare("
                UPDATE support_tickets
                SET updated_at = NOW()
                WHERE id = ?
            ")->execute([$ticketId]);

            $this->db->commit();

            $_SESSION['flash_success'] = 'Balasan berjaya dihantar.';

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log('Support reply error: ' . $e->getMessage());

            $_SESSION['flash_error'] = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Balasan tidak berjaya dihantar.';
        }

        $this->redirect('/support/ticket/' . $ticketId);
    }
}
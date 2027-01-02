
<?php

final class SellerReviewController
{
    private PDO $db;

    private const BASE_URL = '/unihub-php';

    public function __construct()
    {
        $this->db = Database::connection();
    }

    private function redirect(string $path): void
    {
        header('Location: ' . self::BASE_URL . $path);
        exit;
    }

    private function validUuid(string $id): bool
    {
        return (bool) preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $id
        );
    }

    private function generateUuid(): string
    {
        return sprintf(
            '%s-%s-%s-%s-%s',
            bin2hex(random_bytes(4)),
            bin2hex(random_bytes(2)),
            bin2hex(random_bytes(2)),
            bin2hex(random_bytes(2)),
            bin2hex(random_bytes(6))
        );
    }

    public function create(string $orderId): void
    {
        if (empty($_SESSION['auth']['user']['id'])) {
            $this->redirect('/login');
        }

        if (!$this->validUuid($orderId)) {
            http_response_code(404);
            view('errors/404', [
                'pageTitle' => 'Order not found | UniHub',
            ]);
            return;
        }

        $buyerId = $_SESSION['auth']['user']['id'];

        try {
            $stmt = $this->db->prepare("
                SELECT
                    o.id,
                    o.buyer_id,
                    o.seller_id,
                    o.status,
                    o.created_at,
                    COALESCE(p.full_name, u.email) AS seller_name,
                    p.username AS seller_username,
                    p.avatar_url AS seller_avatar
                FROM cod_orders o
                INNER JOIN users u
                    ON u.id = o.seller_id
                LEFT JOIN profiles p
                    ON p.user_id = u.id
                WHERE o.id = ?
                  AND o.buyer_id = ?
                LIMIT 1
            ");

            $stmt->execute([
                $orderId,
                $buyerId,
            ]);

            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                http_response_code(404);
                view('errors/404', [
                    'pageTitle' => 'Order not found | UniHub',
                ]);
                return;
            }

            if ($order['status'] !== 'completed') {
                $_SESSION['flash_error'] =
                    'Only completed orders can be reviewed.';

                $this->redirect('/orders');
            }

            $reviewStmt = $this->db->prepare("
                SELECT id
                FROM seller_reviews
                WHERE transaction_id = ?
                LIMIT 1
            ");

            $reviewStmt->execute([$orderId]);

            if ($reviewStmt->fetch()) {
                $_SESSION['flash_error'] =
                    'You have already reviewed this order.';

                $this->redirect('/orders');
            }

            view('reviews/create', [
                'pageTitle' => 'Write a Review | UniHub',
                'order' => $order,
            ]);

        } catch (Throwable $exception) {
            error_log(
                'Review create page error: ' . $exception->getMessage()
            );

            $_SESSION['flash_error'] =
                'Unable to load the review page.';

            $this->redirect('/orders');
        }
    }

    public function store(string $orderId): void
    {
        if (empty($_SESSION['auth']['user']['id'])) {
            $this->redirect('/login');
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        verify_csrf();

        if (!$this->validUuid($orderId)) {
            http_response_code(404);
            return;
        }

        $buyerId = $_SESSION['auth']['user']['id'];

        $rating = filter_var(
            $_POST['rating'] ?? null,
            FILTER_VALIDATE_INT
        );

        $comment = trim(
            (string) ($_POST['comment'] ?? '')
        );

        if ($rating === false || $rating < 1 || $rating > 5) {
            $_SESSION['flash_error'] =
                'Please select a rating between 1 and 5 stars.';

            $this->redirect('/orders/' . $orderId . '/review');
        }

        if (mb_strlen($comment) > 2000) {
            $_SESSION['flash_error'] =
                'Your review cannot exceed 2,000 characters.';

            $this->redirect('/orders/' . $orderId . '/review');
        }

        try {
            $this->db->beginTransaction();

            /*
             * Lock order row to prevent concurrent review submissions.
             */
            $orderStmt = $this->db->prepare("
                SELECT
                    id,
                    buyer_id,
                    seller_id,
                    status
                FROM cod_orders
                WHERE id = ?
                  AND buyer_id = ?
                LIMIT 1
                FOR UPDATE
            ");

            $orderStmt->execute([
                $orderId,
                $buyerId,
            ]);

            $order = $orderStmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                throw new RuntimeException(
                    'Order not found or access denied.'
                );
            }

            if ($order['status'] !== 'completed') {
                throw new RuntimeException(
                    'Only completed orders can be reviewed.'
                );
            }

            /*
             * Check for an existing review.
             */
            $duplicateStmt = $this->db->prepare("
                SELECT id
                FROM seller_reviews
                WHERE transaction_id = ?
                LIMIT 1
            ");

            $duplicateStmt->execute([$orderId]);

            if ($duplicateStmt->fetch()) {
                throw new RuntimeException(
                    'This order has already been reviewed.'
                );
            }

            $reviewId = $this->generateUuid();

            $insertStmt = $this->db->prepare("
                INSERT INTO seller_reviews (
                    id,
                    transaction_id,
                    buyer_id,
                    seller_id,
                    rating,
                    comment
                )
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $insertStmt->execute([
                $reviewId,
                $orderId,
                $buyerId,
                $order['seller_id'],
                $rating,
                $comment !== '' ? $comment : null,
            ]);

            $this->db->commit();

            $_SESSION['flash_success'] =
                'Your review has been submitted successfully.';

            $this->redirect('/orders');

        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log(
                'Review submission error: ' . $exception->getMessage()
            );

            $_SESSION['flash_error'] =
                $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'Unable to submit your review. Please try again.';

            $this->redirect('/orders/' . $orderId . '/review');
        }
    }
}

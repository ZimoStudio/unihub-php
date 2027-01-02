
<?php

class BuyerOrderController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function index(): void
    {
        if (empty($_SESSION['auth']['user']['id'])) {
            header('Location: /unihub-php/login');
            exit;
        }

        $buyerId = $_SESSION['auth']['user']['id'];

        $stmt = $this->db->prepare("
            SELECT
                o.*,
                COALESCE(p.full_name, u.email) AS seller_name,
                p.username AS seller_username,
                p.avatar_url AS seller_avatar,
                p.is_student_verified AS seller_verified,
                sr.id AS review_id,
                sr.rating AS review_rating,
                sr.comment AS review_comment
            FROM cod_orders o
            INNER JOIN users u
                ON u.id = o.seller_id
            LEFT JOIN profiles p
                ON p.user_id = u.id
            LEFT JOIN seller_reviews sr
                ON sr.transaction_id = o.id
            WHERE o.buyer_id = ?
            ORDER BY o.created_at DESC
        ");

        $stmt->execute([$buyerId]);

        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($orders)) {
            $orderIds = array_column($orders, 'id');

            $placeholders = implode(
                ',',
                array_fill(0, count($orderIds), '?')
            );

            $itemStmt = $this->db->prepare("
                SELECT
                    oi.*,
                    li.image_path
                FROM cod_order_items oi
                LEFT JOIN (
                    SELECT
                        listing_id,
                        MIN(sort_order) AS first_order
                    FROM listing_images
                    GROUP BY listing_id
                ) first_image
                    ON first_image.listing_id = oi.listing_id
                LEFT JOIN listing_images li
                    ON li.listing_id = first_image.listing_id
                    AND li.sort_order = first_image.first_order
                WHERE oi.order_id IN ($placeholders)
                ORDER BY oi.id ASC
            ");

            $itemStmt->execute($orderIds);

            $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

            $itemsByOrder = [];

            foreach ($items as $item) {
                $itemsByOrder[$item['order_id']][] = $item;
            }

            foreach ($orders as &$order) {
                $order['items'] =
                    $itemsByOrder[$order['id']] ?? [];
            }

            unset($order);
        }

        view('orders/index', [
            'orders' => $orders,
        ]);
    }
}

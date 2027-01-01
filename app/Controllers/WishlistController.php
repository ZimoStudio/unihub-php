
<?php

class WishlistController
{
    private PDO $db;

    private const BASE_URL = '/unihub-php';

    public function __construct()
    {
        $this->db = Database::connection();
    }

    private function userId(): ?string
    {
        return $_SESSION['auth']['user']['id'] ?? null;
    }

    private function requireLogin(): string
    {
        $userId = $this->userId();

        if (!$userId) {
            header('Location: ' . self::BASE_URL . '/login');
            exit;
        }

        return $userId;
    }

    public function index(): void
    {
        $userId = $this->requireLogin();

        $sql = "
            SELECT
                l.id,
                l.title,
                l.description,
                l.price,
                l.listing_type,
                l.condition_type,
                l.stock_quantity,
                l.reserved_quantity,
                l.location,
                l.status,
                l.created_at,
                c.name AS category_name,
                p.full_name AS seller_name,
                (
                    SELECT li.image_path
                    FROM listing_images li
                    WHERE li.listing_id = l.id
                    ORDER BY li.sort_order ASC, li.id ASC
                    LIMIT 1
                ) AS image_path
            FROM favorites f
            INNER JOIN listings l ON l.id = f.listing_id
            LEFT JOIN categories c ON c.id = l.category_id
            LEFT JOIN profiles p ON p.user_id = l.seller_id
            INNER JOIN users u ON u.id = l.seller_id
            WHERE f.user_id = :user_id
            ORDER BY f.created_at DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        view('wishlist/index', [
            'products' => $products,
        ]);
    }

    public function remove(string $listingId): void
    {
        $userId = $this->requireLogin();

        verify_csrf();

        if (!preg_match('/^[0-9a-fA-F-]{36}$/', $listingId)) {
            http_response_code(400);
            exit('Invalid listing ID.');
        }

        $stmt = $this->db->prepare("
            DELETE FROM favorites
            WHERE user_id = :user_id
              AND listing_id = :listing_id
        ");

        $stmt->execute([
            'user_id' => $userId,
            'listing_id' => $listingId,
        ]);

        header('Location: ' . self::BASE_URL . '/wishlist');
        exit;
    }
}


<?php

final class CartController
{
    private PDO $db;

    private const BASE_URL = '/unihub-php';
    private const CART_LIMIT = 20;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    private function userId(): ?string
    {
        $id = $_SESSION['auth']['user']['id'] ?? null;

        return is_string($id) && $id !== '' ? $id : null;
    }

    private function requireLogin(): ?string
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

        try {
            $stmt = $this->db->prepare("
                SELECT
                    ci.id AS cart_item_id,
                    ci.created_at AS added_at,

                    l.id,
                    l.title,
                    l.price,
                    l.listing_type,
                    l.condition_type,
                    l.stock_quantity,
                    l.reserved_quantity,
                    l.status,
                    l.seller_id,
                    l.location,

                    p.full_name AS seller_name,
                    p.avatar_url AS seller_avatar,

                    (
                        SELECT li.image_path
                        FROM listing_images li
                        WHERE li.listing_id = l.id
                        ORDER BY li.sort_order ASC, li.id ASC
                        LIMIT 1
                    ) AS cover_image

                FROM cart_items ci

                INNER JOIN listings l
                    ON l.id = ci.listing_id

                LEFT JOIN profiles p
                    ON p.user_id = l.seller_id

                INNER JOIN users u
                    ON u.id = l.seller_id

                WHERE ci.user_id = :user_id

                ORDER BY ci.created_at DESC
            ");

            $stmt->execute(['user_id' => $userId]);

            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $groups = [];

            foreach ($items as $item) {
                $sellerId = $item['seller_id'];

                if (!isset($groups[$sellerId])) {
                    $groups[$sellerId] = [
                        'seller_id' => $sellerId,
                        'seller_name' => $item['seller_name'] ?? 'UniHub Seller',
                        'seller_avatar' => $item['seller_avatar'] ?? null,
                        'items' => [],
                    ];
                }

                $item['available_stock'] = max(
                    0,
                    (int) $item['stock_quantity'] -
                    (int) $item['reserved_quantity']
                );

                $item['is_available'] =
                    $item['status'] === 'active'
                    && $item['available_stock'] > 0
                    && (
                        $item['listing_type'] !== 'stock'
                        || $item['available_stock'] > 0
                    );

                $groups[$sellerId]['items'][] = $item;
            }

            view('cart/index', [
                'pageTitle' => 'My Cart | UniHub',
                'currentPage' => 'cart',
                'groups' => array_values($groups),
                'cartCount' => count($items),
                'cartLimit' => self::CART_LIMIT,
            ]);

        } catch (Throwable $exception) {
            error_log('Cart error: ' . $exception->getMessage());

            http_response_code(500);

            view('errors/404', [
                'pageTitle' => 'Unable to load Cart | UniHub',
            ]);
        }
    }

    public function remove(string $listingId): void
    {
        verify_csrf();

        $userId = $this->requireLogin();

        if (!preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $listingId
        )) {
            http_response_code(404);
            exit('Product not found.');
        }

        try {
            $stmt = $this->db->prepare("
                DELETE FROM cart_items
                WHERE user_id = :user_id
                AND listing_id = :listing_id
            ");

            $stmt->execute([
                'user_id' => $userId,
                'listing_id' => $listingId,
            ]);

            $_SESSION['flash_success'] =
                'Produk telah dikeluarkan daripada Cart.';

        } catch (Throwable $exception) {
            error_log('Cart remove error: ' . $exception->getMessage());

            $_SESSION['flash_error'] =
                'Tidak berjaya membuang produk daripada Cart.';
        }

        header('Location: ' . self::BASE_URL . '/cart');
        exit;
    }
}

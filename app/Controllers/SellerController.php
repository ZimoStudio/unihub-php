
<?php

final class SellerController
{
    private PDO $db;

    private const BASE_URL = '/unihub-php';

    public function __construct()
    {
        $this->db = Database::connection();
    }

    private function validSellerId(string $id): bool
    {
        return (bool) preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $id
        );
    }

    public function show(string $id): void
    {
        if (!$this->validSellerId($id)) {
            http_response_code(404);

            view('errors/404', [
                'pageTitle' => 'Seller not found | UniHub',
            ]);

            return;
        }

        try {
            // Seller information
            $sellerStmt = $this->db->prepare("
                SELECT
                    u.id,
                    u.status AS account_status,
                    p.full_name,
                    p.username,
                    p.avatar_url,
                    p.phone,
                    p.about_me,
                    p.university,
                    p.is_student_verified
                FROM users u
                LEFT JOIN profiles p
                    ON p.user_id = u.id
                WHERE u.id = :seller_id
                AND u.status = 'active'
                LIMIT 1
            ");

            $sellerStmt->execute([
                'seller_id' => $id,
            ]);

            $seller = $sellerStmt->fetch(PDO::FETCH_ASSOC);

            if (!$seller) {
                http_response_code(404);

                view('errors/404', [
                    'pageTitle' => 'Seller not found | UniHub',
                ]);

                return;
            }

            // Active seller listings
            $listingStmt = $this->db->prepare("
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
                    l.created_at,
                    c.name AS category_name,
                    (
                        SELECT li.image_path
                        FROM listing_images li
                        WHERE li.listing_id = l.id
                        ORDER BY li.sort_order ASC, li.id ASC
                        LIMIT 1
                    ) AS image_path
                FROM listings l
                LEFT JOIN categories c
                    ON c.id = l.category_id
                WHERE l.seller_id = :seller_id
                AND l.status = 'active'
                ORDER BY l.created_at DESC
            ");

            $listingStmt->execute([
                'seller_id' => $id,
            ]);

            $listings = $listingStmt->fetchAll(PDO::FETCH_ASSOC);

            view('sellers/show', [
                'pageTitle' => ($seller['full_name'] ?: 'Seller')
                    . ' | UniHub',
                'seller' => $seller,
                'listings' => $listings,
                'listingCount' => count($listings),
            ]);

        } catch (Throwable $exception) {
            error_log(
                'Seller profile error: ' . $exception->getMessage()
            );

            http_response_code(500);

            view('errors/404', [
                'pageTitle' => 'Unable to load seller | UniHub',
            ]);
        }
    }
}

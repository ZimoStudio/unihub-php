
<?php

final class ProductController
{
    private SupabaseClient $supabase;
    private PDO $db;

    private const CART_LIMIT = 20;
    private const BASE_URL = '/unihub-php';

    public function __construct(SupabaseClient $supabase)
    {
        $this->supabase = $supabase;
        $this->db = Database::connection();
    }

    private function accessToken(): ?string
    {
        $token = $_SESSION['auth']['access_token'] ?? null;

        return is_string($token) && $token !== ''
            ? $token
            : null;
    }

    private function userId(): ?string
    {
        $userId = $_SESSION['auth']['user']['id'] ?? null;

        return is_string($userId) && $userId !== ''
            ? $userId
            : null;
    }

    private function queryString(array $params): string
    {
        return http_build_query(
            $params,
            '',
            '&',
            PHP_QUERY_RFC3986
        );
    }

    private function responseData(array $response): array
    {
        if (!$response['ok']) {
            $data = $response['data'] ?? [];

            $message = is_array($data)
                ? ($data['message'] ?? $data['msg'] ?? 'Supabase request failed.')
                : 'Supabase request failed.';

            throw new RuntimeException((string) $message);
        }

        return is_array($response['data'])
            ? $response['data']
            : [];
    }

    private function validListingId(string $id): bool
    {
        return (bool) preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $id
        );
    }

    private function fetchListingFromMySql(string $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                l.id,
                l.title,
                l.description,
                l.price,
                l.condition_type AS `condition`,
                l.location,
                l.created_at,
                l.seller_id,
                l.listing_type,
                l.stock_quantity,
                l.reserved_quantity,
                l.status,
                l.category_id,
                c.name AS category_name,
                p.full_name AS seller_name,
                p.avatar_url AS seller_avatar,
                p.is_student_verified,
                p.university
            FROM listings l
            INNER JOIN users u
                ON u.id = l.seller_id
            LEFT JOIN categories c
                ON c.id = l.category_id
            LEFT JOIN profiles p
                ON p.user_id = l.seller_id
            WHERE l.id = :id
            AND l.status IN ('active', 'sold')
            AND u.status = 'active'
            LIMIT 1
        ");

        $stmt->execute(['id' => $id]);

        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            return null;
        }

        // Load product images.
        $imageStmt = $this->db->prepare("
            SELECT image_path
            FROM listing_images
            WHERE listing_id = :listing_id
            ORDER BY sort_order ASC, id ASC
        ");

        $imageStmt->execute(['listing_id' => $id]);

        $images = $imageStmt->fetchAll(PDO::FETCH_COLUMN);

        $product['images'] = $images;
        $product['thumbnail_images'] = [];

        return $product;
    }

    private function redirectToProduct(string $id): void
    {
        header(
            'Location: ' . self::BASE_URL . '/listing/' . rawurlencode($id)
        );
        exit;
    }

    private function fetchListing(string $id, ?string $token): ?array
    {
        $response = $this->supabase->rest(
            'GET',
            'listings?' . $this->queryString([
                'select' => 'id,title,description,price,images,thumbnail_images,condition,location,created_at,seller_id,listing_type,stock_quantity,reserved_quantity,status,category_id',
                'id' => 'eq.' . $id,
                'deleted_at' => 'is.null',
                'status' => 'in.(active,sold)',
                'limit' => 1,
            ]),
            null,
            $token
        );

        $rows = $this->responseData($response);

        return $rows[0] ?? null;
    }

    private function fetchSavedState(
        string $userId,
        string $listingId
    ): array {
        $cartStmt = $this->db->prepare("
            SELECT
                COUNT(*) AS cart_count,
                COALESCE(
                    MAX(CASE WHEN listing_id = :listing_id THEN 1 ELSE 0 END),
                    0
                ) AS is_in_cart
            FROM cart_items
            WHERE user_id = :user_id
        ");

        $cartStmt->execute([
            'listing_id' => $listingId,
            'user_id' => $userId,
        ]);

        $cart = $cartStmt->fetch(PDO::FETCH_ASSOC);

        $favoriteStmt = $this->db->prepare("
            SELECT 1
            FROM favorites
            WHERE user_id = :user_id
            AND listing_id = :listing_id
            LIMIT 1
        ");

        $favoriteStmt->execute([
            'user_id' => $userId,
            'listing_id' => $listingId,
        ]);

        return [
            'isInCart' => (bool) ($cart['is_in_cart'] ?? false),
            'isFavorite' => (bool) $favoriteStmt->fetchColumn(),
            'cartCount' => (int) ($cart['cart_count'] ?? 0),
        ];
    }

    public function show(string $id): void
    {
        if (!$this->validListingId($id)) {
            http_response_code(404);

            view('errors/404', [
                'pageTitle' => 'Product not found | UniHub',
            ]);

            return;
        }

        $userId = $this->userId();

        try {
            // Product from MySQL.
            $product = $this->fetchListingFromMySql($id);

            if (!$product) {
                http_response_code(404);

                view('errors/404', [
                    'pageTitle' => 'Product not found | UniHub',
                ]);

                return;
            }

            // Category.
            $category = null;

            if (!empty($product['category_id'])) {
                $category = [
                    'id' => $product['category_id'],
                    'name' => $product['category_name'] ?? 'Uncategorized',
                ];
            }

            // Seller.
            $seller = null;

            if (!empty($product['seller_id'])) {
                $seller = [
                    'id' => $product['seller_id'],
                    'full_name' => $product['seller_name'] ?? 'UniHub Seller',
                    'avatar_url' => $product['seller_avatar'] ?? null,
                    'is_student_verified' => (bool) (
                        $product['is_student_verified'] ?? false
                    ),
                    'university' => $product['university'] ?? null,
                ];
            }

            // Seller rating from seller_reviews.
            $ratingService = new SellerRatingService($this->db);

            $summary = $ratingService->summary(
                (string) $product['seller_id']
            );

            $rating = [
                'average' => $summary['average_rating'],
                'count' => $summary['review_count'],
            ];

            // Cart and Favourite state — MySQL.
            $savedState = [
                'isInCart' => false,
                'isFavorite' => false,
                'cartCount' => 0,
            ];

            if ($userId) {
                $savedState = $this->fetchSavedState(
                    $userId,
                    $id
                );
            }

            $isOwner = $userId !== null
                && ($product['seller_id'] ?? null) === $userId;

            view('marketplace/product', [
                'pageTitle' => $product['title'] . ' | UniHub',
                'product' => $product,
                'category' => $category,
                'seller' => $seller,
                'rating' => $rating,
                'isAuthenticated' => $userId !== null,
                'isOwner' => $isOwner,
                'isInCart' => $savedState['isInCart'],
                'isFavorite' => $savedState['isFavorite'],
                'cartCount' => $savedState['cartCount'],
            ]);

        } catch (Throwable $exception) {
            error_log(
                'Product detail error: ' . $exception->getMessage()
            );

            http_response_code(500);

            view('errors/404', [
                'pageTitle' => 'Unable to load product | UniHub',
            ]);
        }
    }

    public function saveAction(string $id): void
    {
        verify_csrf();

        if (!$this->validListingId($id)) {
            http_response_code(404);
            exit('Product not found.');
        }

        $userId = $this->userId();

        if (!$userId) {
            $_SESSION['flash_error'] =
                'Sila log masuk untuk menggunakan fungsi ini.';

            header('Location: ' . self::BASE_URL . '/login');
            exit;
        }

        $action = $_POST['action'] ?? '';

        if (!in_array($action, ['cart', 'favorite'], true)) {
            $_SESSION['flash_error'] = 'Tindakan tidak sah.';
            $this->redirectToProduct($id);
        }

        try {
            // Get product from MySQL.
            $product = $this->fetchListingFromMySql($id);

            if (!$product) {
                $_SESSION['flash_error'] =
                    'Produk tidak dijumpai atau telah dipadam.';

                $this->redirectToProduct($id);
            }

            if (($product['seller_id'] ?? null) === $userId) {
                $_SESSION['flash_error'] =
                    'Anda tidak boleh menyimpan listing sendiri.';

                $this->redirectToProduct($id);
            }

            $savedState = $this->fetchSavedState(
                $userId,
                $id
            );

            if ($action === 'cart') {

                if ($savedState['isInCart']) {
                    // Remove from Cart.
                    $stmt = $this->db->prepare("
                        DELETE FROM cart_items
                        WHERE user_id = :user_id
                        AND listing_id = :listing_id
                    ");

                    $stmt->execute([
                        'user_id' => $userId,
                        'listing_id' => $id,
                    ]);

                    $_SESSION['flash_success'] =
                        'Produk telah dikeluarkan daripada Cart.';

                } else {
                    // Only active products can be added.
                    if (($product['status'] ?? '') !== 'active') {
                        $_SESSION['flash_error'] =
                            'Produk ini tidak lagi tersedia untuk dibeli.';

                        $this->redirectToProduct($id);
                    }

                    $isStockListing =
                        ($product['listing_type'] ?? '') === 'stock';

                    $availableStock = max(
                        0,
                        (int) ($product['stock_quantity'] ?? 0)
                        - (int) ($product['reserved_quantity'] ?? 0)
                    );

                    if ($isStockListing && $availableStock <= 0) {
                        $_SESSION['flash_error'] =
                            'Produk ini telah kehabisan stok.';

                        $this->redirectToProduct($id);
                    }

                    // Lock user row to prevent concurrent cart limit checks.
                    $this->db->beginTransaction();

                    $lockStmt = $this->db->prepare("
                        SELECT id
                        FROM users
                        WHERE id = :user_id
                        FOR UPDATE
                    ");

                    $lockStmt->execute([
                        'user_id' => $userId,
                    ]);

                    if (!$lockStmt->fetchColumn()) {
                        throw new RuntimeException('User tidak dijumpai.');
                    }

                    // Check whether item was added in another request.
                    $existsStmt = $this->db->prepare("
                        SELECT 1
                        FROM cart_items
                        WHERE user_id = :user_id
                        AND listing_id = :listing_id
                        LIMIT 1
                    ");

                    $existsStmt->execute([
                        'user_id' => $userId,
                        'listing_id' => $id,
                    ]);

                    if ($existsStmt->fetchColumn()) {
                        $this->db->commit();

                        $_SESSION['flash_success'] =
                            'Produk ini sudah berada dalam Cart.';

                        $this->redirectToProduct($id);
                    }

                    // Enforce Cart limit.
                    $countStmt = $this->db->prepare("
                        SELECT COUNT(*)
                        FROM cart_items
                        WHERE user_id = :user_id
                    ");

                    $countStmt->execute([
                        'user_id' => $userId,
                    ]);

                    $cartCount = (int) $countStmt->fetchColumn();

                    if ($cartCount >= self::CART_LIMIT) {
                        $this->db->rollBack();

                        $_SESSION['flash_error'] =
                            'Cart anda sudah mencapai had 20 produk.';

                        $this->redirectToProduct($id);
                    }

                    // Insert into Cart.
                    $insertStmt = $this->db->prepare("
                        INSERT INTO cart_items (
                            user_id,
                            listing_id
                        ) VALUES (
                            :user_id,
                            :listing_id
                        )
                    ");

                    $insertStmt->execute([
                        'user_id' => $userId,
                        'listing_id' => $id,
                    ]);

                    $this->db->commit();

                    $_SESSION['flash_success'] =
                        'Produk berjaya ditambah ke Cart.';
                }

            } else {

                if ($savedState['isFavorite']) {
                    // Remove Favourite.
                    $stmt = $this->db->prepare("
                        DELETE FROM favorites
                        WHERE user_id = :user_id
                        AND listing_id = :listing_id
                    ");

                    $stmt->execute([
                        'user_id' => $userId,
                        'listing_id' => $id,
                    ]);

                    $_SESSION['flash_success'] =
                        'Produk telah dibuang daripada Favourite.';

                } else {
                    // Add Favourite.
                    $stmt = $this->db->prepare("
                        INSERT INTO favorites (
                            user_id,
                            listing_id
                        ) VALUES (
                            :user_id,
                            :listing_id
                        )
                    ");

                    $stmt->execute([
                        'user_id' => $userId,
                        'listing_id' => $id,
                    ]);

                    $_SESSION['flash_success'] =
                        'Produk berjaya ditambah ke Favourite.';
                }
            }

        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log(
                'Product save action error: ' . $exception->getMessage()
            );

            $_SESSION['flash_error'] =
                'Tindakan tidak berjaya. Sila cuba lagi.';
        }

        $this->redirectToProduct($id);
    }
}

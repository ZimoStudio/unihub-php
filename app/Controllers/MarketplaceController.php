
<?php

final class MarketplaceController
{
    private PDO $db;

    private int $pageSize = 20;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    private function safeSearch(string $keyword): string
    {
        return trim($keyword);
    }

    private function loadCategories(): array
    {
        $stmt = $this->db->query(
            'SELECT id, name
             FROM categories
             WHERE is_active = 1
             ORDER BY sort_order ASC, name ASC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function loadProducts(
        string $keyword,
        array $filters,
        int $page
    ): array {
        $where = ["l.status = 'active'"];
        $params = [];

        if ($keyword !== '') {
            $where[] = 'l.title LIKE ?';
            $params[] = '%' . $keyword . '%';
        }

        if ($filters['category'] !== '') {
            $where[] = 'l.category_id = ?';
            $params[] = $filters['category'];
        }

        if ($filters['listing_type'] !== '') {
            $where[] = 'l.listing_type = ?';
            $params[] = $filters['listing_type'];
        }

        if ($filters['condition'] !== '') {
            $where[] = 'l.condition_type = ?';
            $params[] = $filters['condition'];
        }

        if ($filters['min_price'] !== '') {
            $where[] = 'l.price >= ?';
            $params[] = (float) $filters['min_price'];
        }

        if ($filters['max_price'] !== '') {
            $where[] = 'l.price <= ?';
            $params[] = (float) $filters['max_price'];
        }

        $whereSql = implode(' AND ', $where);

        $orderBy = match ($filters['sort']) {
            'price_asc' => 'l.price ASC, l.created_at DESC',
            'price_desc' => 'l.price DESC, l.created_at DESC',
            default => 'l.created_at DESC',
        };

        $offset = ($page - 1) * $this->pageSize;

        $sql = "
            SELECT
                l.id,
                l.title,
                l.price,
                l.listing_type,
                l.condition_type AS `condition`,
                l.location,
                l.created_at,
                l.seller_id,
                l.stock_quantity,
                l.reserved_quantity,
                l.category_id,

                p.full_name AS seller_name,
                p.avatar_url AS seller_avatar,
                p.is_student_verified AS seller_verified,
                p.university AS seller_university,

                (
                    SELECT li.image_path
                    FROM listing_images li
                    WHERE li.listing_id = l.id
                    ORDER BY li.sort_order ASC, li.id ASC
                    LIMIT 1
                ) AS cover_image

            FROM listings l

            INNER JOIN profiles p
                ON p.user_id = l.seller_id

            INNER JOIN users u
                ON u.id = l.seller_id

            WHERE {$whereSql}
                AND u.status = 'active'

            ORDER BY {$orderBy}
            LIMIT " . ($this->pageSize + 1) . "
            OFFSET {$offset}
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $hasMore = count($rows) > $this->pageSize;
        $products = array_slice($rows, 0, $this->pageSize);

        // Load seller ratings for sellers represented on this page.
        $ratingService = new SellerRatingService($this->db);
        $sellerRatings = $ratingService->summariesForSellers(
            array_column($products, 'seller_id')
        );

        foreach ($products as &$product) {
            $product['images'] = !empty($product['cover_image'])
                ? [$product['cover_image']]
                : [];

            $product['thumbnail_images'] = $product['images'];

            $product['seller'] = [
                'full_name' => $product['seller_name'] ?? 'UniHub Seller',
                'avatar_url' => $product['seller_avatar'] ?? null,
                'is_student_verified' => (bool) ($product['seller_verified'] ?? false),
                'university' => $product['seller_university'] ?? null,
            ];

            $rating = $sellerRatings[$product['seller_id']] ?? [
                'average_rating' => 0,
                'review_count' => 0,
            ];

            $product['seller_rating_average'] =
                (float) $rating['average_rating'];

            $product['seller_review_count'] =
                (int) $rating['review_count'];
        }

        unset($product);

        return [
            'items' => $products,
            'hasMore' => $hasMore,
        ];
    }

    private function loadSellers(string $keyword = ''): array
    {
        $sql = "
            SELECT
                p.user_id AS id,
                p.full_name,
                p.username,
                p.avatar_url,
                p.is_student_verified,
                p.university,
                COUNT(l.id) AS active_listing_count

            FROM profiles p

            INNER JOIN users u
                ON u.id = p.user_id

            INNER JOIN listings l
                ON l.seller_id = p.user_id
                AND l.status = 'active'

            WHERE u.status = 'active'
        ";

        $params = [];

        if ($keyword !== '') {
            $sql .= "
                AND (
                    p.full_name LIKE ?
                    OR p.username LIKE ?
                )
            ";

            $search = '%' . $keyword . '%';
            $params[] = $search;
            $params[] = $search;
        }

        $sql .= "
            GROUP BY
                p.user_id,
                p.full_name,
                p.username,
                p.avatar_url,
                p.is_student_verified,
                p.university

            ORDER BY
                active_listing_count DESC,
                p.full_name ASC

            LIMIT 50
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $sellers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Load ratings in one query instead of querying each seller.
        $ratingService = new SellerRatingService($this->db);
        $sellerRatings = $ratingService->summariesForSellers(
            array_column($sellers, 'id')
        );

        foreach ($sellers as &$seller) {
            $seller['shop_name'] = null;
            $seller['shop_avatar_url'] = null;
            $seller['shop_location'] = null;

            $rating = $sellerRatings[$seller['id']] ?? [
                'average_rating' => 0,
                'review_count' => 0,
            ];

            $seller['average_rating'] =
                (float) $rating['average_rating'];

            $seller['review_count'] =
                (int) $rating['review_count'];
        }

        unset($seller);

        return $sellers;
    }

    public function index(): void
    {
        $userId = $_SESSION['auth']['user']['id'] ?? null;

        $isAuthenticated = is_string($userId) && $userId !== '';

        $type = $_GET['type'] ?? 'products';

        if (!in_array($type, ['products', 'sellers'], true)) {
            $type = 'products';
        }

        $keyword = is_string($_GET['q'] ?? null)
            ? $this->safeSearch($_GET['q'])
            : '';

        $minPrice = $_GET['min_price'] ?? '';
        $maxPrice = $_GET['max_price'] ?? '';

        $filters = [
            'category' => is_string($_GET['category'] ?? null)
                ? trim($_GET['category'])
                : '',

            'condition' => is_string($_GET['condition'] ?? null)
                ? trim($_GET['condition'])
                : '',

            'listing_type' => is_string($_GET['listing_type'] ?? null)
                ? trim($_GET['listing_type'])
                : '',

            'min_price' => is_numeric($minPrice) && (float) $minPrice >= 0
                ? (string) (float) $minPrice
                : '',

            'max_price' => is_numeric($maxPrice) && (float) $maxPrice >= 0
                ? (string) (float) $maxPrice
                : '',

            'sort' => is_string($_GET['sort'] ?? null)
                ? $_GET['sort']
                : 'newest',
        ];

        if (!in_array(
            $filters['sort'],
            ['newest', 'price_asc', 'price_desc'],
            true
        )) {
            $filters['sort'] = 'newest';
        }

        if (!in_array(
            $filters['condition'],
            ['', 'new', 'like_new', 'good', 'fair'],
            true
        )) {
            $filters['condition'] = '';
        }

        if (!in_array(
            $filters['listing_type'],
            ['', 'used', 'stock'],
            true
        )) {
            $filters['listing_type'] = '';
        }

        $page = max(1, (int) ($_GET['page'] ?? 1));

        $products = [];
        $sellers = [];
        $categories = [];

        $hasMore = false;
        $error = null;

        try {
            $categories = $this->loadCategories();

            if ($type === 'products') {
                $result = $this->loadProducts(
                    $keyword,
                    $filters,
                    $page
                );

                $products = $result['items'];
                $hasMore = $result['hasMore'];
            } else {
                $sellers = $this->loadSellers($keyword);
            }
        } catch (Throwable $exception) {
            error_log(
                'Marketplace MySQL error: ' . $exception->getMessage()
            );

            $error = 'Unable to load marketplace data. Please try again.';
        }

        view('marketplace/index', [
            'pageTitle' => 'Marketplace | UniHub',
            'currentPage' => 'marketplace',
            'type' => $type,
            'query' => $keyword,
            'filters' => $filters,
            'page' => $page,
            'products' => $products,
            'sellers' => $sellers,
            'categories' => $categories,
            'hasMore' => $hasMore,
            'isAuthenticated' => $isAuthenticated,
            'error' => $error,
        ]);
    }
}

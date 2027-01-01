
<?php

class MarketplaceController
{
    private SupabaseClient $supabase;

    private int $pageSize = 20;

    public function __construct(SupabaseClient $supabase)
    {
        $this->supabase = $supabase;
    }

    private function accessToken(): ?string
    {
        $token = $_SESSION['access_token'] ?? null;

        return is_string($token) && $token !== ''
            ? $token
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
            $message = 'Supabase request failed.';

            if (is_array($response['data'])) {
                $message = $response['data']['message']
                    ?? $response['data']['msg']
                    ?? $response['data']['error_description']
                    ?? $message;
            }

            throw new RuntimeException($message);
        }

        return is_array($response['data'])
            ? $response['data']
            : [];
    }

    private function safeSearch(string $keyword): string
    {
        return trim(
            preg_replace('/[%_,()*]/', ' ', $keyword) ?? ''
        );
    }

    private function loadCategories(?string $token): array
    {
        $response = $this->supabase->rest(
            'GET',
            'categories?' . $this->queryString([
                'select' => 'id,name,icon',
                'order' => 'id.asc',
            ]),
            null,
            $token
        );

        return $this->responseData($response);
    }

    private function loadProducts(
        ?string $token,
        string $keyword,
        array $filters,
        int $page
    ): array {
        $params = [
            'select' => 'id,title,price,images,thumbnail_images,condition,location,created_at,seller_id,listing_type,stock_quantity,reserved_quantity,category_id',
            'status' => 'eq.active',
            'deleted_at' => 'is.null',
            'order' => $filters['sort'] === 'price_asc'
                ? 'price.asc,id.asc'
                : (
                    $filters['sort'] === 'price_desc'
                        ? 'price.desc,id.asc'
                        : 'created_at.desc,id.asc'
                ),
            'limit' => $this->pageSize + 1,
            'offset' => ($page - 1) * $this->pageSize,
        ];

        if ($keyword !== '') {
            $params['title'] = 'ilike.*' . $this->safeSearch($keyword) . '*';
        }

        if ($filters['category'] !== '') {
            $params['category_id'] = 'eq.' . (int) $filters['category'];
        }

        if ($filters['condition'] !== '') {
            $params['condition'] = 'eq.' . $filters['condition'];
        }

        $hasMinPrice = $filters['min_price'] !== '';
        $hasMaxPrice = $filters['max_price'] !== '';

        if ($hasMinPrice && $hasMaxPrice) {
            $params['and'] = sprintf(
                '(price.gte.%s,price.lte.%s)',
                (float) $filters['min_price'],
                (float) $filters['max_price']
            );
        } elseif ($hasMinPrice) {
            $params['price'] = 'gte.' . (float) $filters['min_price'];
        } elseif ($hasMaxPrice) {
            $params['price'] = 'lte.' . (float) $filters['max_price'];
        }

        $response = $this->supabase->rest(
            'GET',
            'listings?' . $this->queryString($params),
            null,
            $token
        );

        $rows = $this->responseData($response);

        $hasMore = count($rows) > $this->pageSize;

        $products = array_slice($rows, 0, $this->pageSize);

        // Load seller profiles only for authenticated users.
        if ($token && count($products) > 0) {
            $sellerIds = array_values(array_unique(
                array_column($products, 'seller_id')
            ));

            if (count($sellerIds) > 0) {
                $profileParams = [
                    'select' => 'id,full_name,avatar_url,is_student_verified,university',
                    'id' => 'in.(' . implode(',', $sellerIds) . ')',
                ];

                $profileResponse = $this->supabase->rest(
                    'GET',
                    'profiles?' . $this->queryString($profileParams),
                    null,
                    $token
                );

                if ($profileResponse['ok']) {
                    $profiles = $profileResponse['data'] ?? [];

                    $profileMap = [];

                    foreach ($profiles as $profile) {
                        $profileMap[$profile['id']] = $profile;
                    }

                    foreach ($products as &$product) {
                        $product['seller'] =
                            $profileMap[$product['seller_id']] ?? null;
                    }

                    unset($product);
                }
            }
        }

        // Load product rating summaries through the existing RPC.
        if (count($products) > 0) {
            $listingIds = array_column($products, 'id');

            $ratingResponse = $this->supabase->rpc(
                'get_product_rating_summaries',
                [
                    'p_listing_ids' => $listingIds,
                ],
                $token
            );

            if ($ratingResponse['ok']) {
                $ratingMap = [];

                foreach (($ratingResponse['data'] ?? []) as $rating) {
                    $ratingMap[$rating['listing_id']] = [
                        'average' => (float) ($rating['average_rating'] ?? 0),
                        'count' => (int) ($rating['review_count'] ?? 0),
                    ];
                }

                foreach ($products as &$product) {
                    $rating = $ratingMap[$product['id']] ?? null;

                    $product['product_rating_average'] =
                        $rating['average'] ?? 0;

                    $product['product_review_count'] =
                        $rating['count'] ?? 0;
                }

                unset($product);
            } else {
                foreach ($products as &$product) {
                    $product['product_rating_average'] = 0;
                    $product['product_review_count'] = 0;
                }

                unset($product);
            }
        }

        return [
            'items' => $products,
            'hasMore' => $hasMore,
        ];
    }

    private function loadSellers(
        string $keyword,
        ?string $token
    ): array {
        if (!$token) {
            return [];
        }

        $keyword = $this->safeSearch($keyword);

        if ($keyword === '') {
            return [];
        }

        $fields = 'id,full_name,avatar_url,is_student_verified,university,shop_name,shop_avatar_url,shop_location';

        $nameResponse = $this->supabase->rest(
            'GET',
            'profiles?' . $this->queryString([
                'select' => $fields,
                'full_name' => 'ilike.*' . $keyword . '*',
                'limit' => 30,
            ]),
            null,
            $token
        );

        $shopResponse = $this->supabase->rest(
            'GET',
            'profiles?' . $this->queryString([
                'select' => $fields,
                'shop_name' => 'ilike.*' . $keyword . '*',
                'limit' => 30,
            ]),
            null,
            $token
        );

        $nameResults = $this->responseData($nameResponse);
        $shopResults = $this->responseData($shopResponse);

        $unique = [];

        foreach (array_merge($nameResults, $shopResults) as $seller) {
            $unique[$seller['id']] = $seller;
        }

        $sellers = array_values($unique);

        if (count($sellers) === 0) {
            return [];
        }

        $sellerIds = array_column($sellers, 'id');

        $listingResponse = $this->supabase->rest(
            'GET',
            'listings?' . $this->queryString([
                'select' => 'seller_id',
                'seller_id' => 'in.(' . implode(',', $sellerIds) . ')',
                'status' => 'eq.active',
                'deleted_at' => 'is.null',
            ]),
            null,
            $token
        );

        $activeListings = $this->responseData($listingResponse);

        $activeSellerIds = [];

        foreach ($activeListings as $listing) {
            $activeSellerIds[$listing['seller_id']] = true;
        }

        return array_values(array_filter(
            $sellers,
            fn ($seller) => isset($activeSellerIds[$seller['id']])
        ));
    }

    public function index(): void
    {
        $token = $this->accessToken();

        $type = $_GET['type'] ?? 'products';

        if (!in_array($type, ['products', 'sellers'], true)) {
            $type = 'products';
        }

        $keyword = is_string($_GET['q'] ?? null)
        ? trim($_GET['q'])
        : '';

        $minPrice = $_GET['min_price'] ?? '';
        $maxPrice = $_GET['max_price'] ?? '';

        $filters = [
            'category' => is_string($_GET['category'] ?? null)
                ? $_GET['category']
                : '',

            'condition' => is_string($_GET['condition'] ?? null)
                ? $_GET['condition']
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
            ['', 'new', 'like_new', 'used'],
            true
        )) {
            $filters['condition'] = '';
        }

        $page = max(1, (int) ($_GET['page'] ?? 1));

        $products = [];
        $sellers = [];
        $categories = [];

        $hasMore = false;
        $error = null;

        try {
            $categories = $this->loadCategories($token);

            if ($type === 'products') {
                $result = $this->loadProducts(
                    $token,
                    $keyword,
                    $filters,
                    $page
                );

                $products = $result['items'];
                $hasMore = $result['hasMore'];
            } else {
                $sellers = $this->loadSellers($keyword, $token);
            }
        } catch (Throwable $exception) {
            error_log(
                'Marketplace error: ' . $exception->getMessage()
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
            'isAuthenticated' => (bool) $token,
            'error' => $error,
        ]);
    }
}

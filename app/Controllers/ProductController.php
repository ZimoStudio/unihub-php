
<?php

final class ProductController
{
    private SupabaseClient $supabase;

    private const CART_LIMIT = 20;
    private const BASE_URL = '/unihub-php';

    public function __construct(SupabaseClient $supabase)
    {
        $this->supabase = $supabase;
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
        string $listingId,
        string $token
    ): array {
        $state = [
            'isInCart' => false,
            'isFavorite' => false,
            'cartCount' => 0,
        ];

        $cartResponse = $this->supabase->rest(
            'GET',
            'cart_items?' . $this->queryString([
                'select' => 'listing_id',
                'user_id' => 'eq.' . $userId,
            ]),
            null,
            $token
        );

        $cartRows = $this->responseData($cartResponse);

        $state['cartCount'] = count($cartRows);

        foreach ($cartRows as $row) {
            if (($row['listing_id'] ?? null) === $listingId) {
                $state['isInCart'] = true;
                break;
            }
        }

        $favoriteResponse = $this->supabase->rest(
            'GET',
            'favorites?' . $this->queryString([
                'select' => 'listing_id',
                'user_id' => 'eq.' . $userId,
                'listing_id' => 'eq.' . $listingId,
                'limit' => 1,
            ]),
            null,
            $token
        );

        $favoriteRows = $this->responseData($favoriteResponse);

        $state['isFavorite'] = !empty($favoriteRows);

        return $state;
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

        $token = $this->accessToken();
        $userId = $this->userId();

        try {
            $product = $this->fetchListing($id, $token);

            if (!$product) {
                http_response_code(404);

                view('errors/404', [
                    'pageTitle' => 'Product not found | UniHub',
                ]);

                return;
            }

            // Category
            $category = null;

            if (!empty($product['category_id'])) {
                $categoryResponse = $this->supabase->rest(
                    'GET',
                    'categories?' . $this->queryString([
                        'select' => 'id,name,icon',
                        'id' => 'eq.' . $product['category_id'],
                        'limit' => 1,
                    ]),
                    null,
                    $token
                );

                $categoryRows = $this->responseData($categoryResponse);
                $category = $categoryRows[0] ?? null;
            }

            // Seller
            $seller = null;

            if ($token && !empty($product['seller_id'])) {
                $sellerResponse = $this->supabase->rest(
                    'GET',
                    'profiles?' . $this->queryString([
                        'select' => 'id,full_name,avatar_url,is_student_verified,university',
                        'id' => 'eq.' . $product['seller_id'],
                        'limit' => 1,
                    ]),
                    null,
                    $token
                );

                if ($sellerResponse['ok']) {
                    $sellerRows = $sellerResponse['data'] ?? [];

                    if (is_array($sellerRows)) {
                        $seller = $sellerRows[0] ?? null;
                    }
                }
            }

            // Rating
            $rating = [
                'average' => 0,
                'count' => 0,
            ];

            $ratingResponse = $this->supabase->rpc(
                'get_product_rating_summaries',
                [
                    'p_listing_ids' => [$product['id']],
                ],
                $token
            );

            if ($ratingResponse['ok']) {
                $ratingRows = $ratingResponse['data'] ?? [];

                if (is_array($ratingRows) && !empty($ratingRows)) {
                    $rating = [
                        'average' => (float) (
                            $ratingRows[0]['average_rating'] ?? 0
                        ),
                        'count' => (int) (
                            $ratingRows[0]['review_count'] ?? 0
                        ),
                    ];
                }
            }

            // Cart and Favourite state
            $savedState = [
                'isInCart' => false,
                'isFavorite' => false,
                'cartCount' => 0,
            ];

            if ($token && $userId) {
                $savedState = $this->fetchSavedState(
                    $userId,
                    $id,
                    $token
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
                'isAuthenticated' => (bool) ($token && $userId),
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

        $token = $this->accessToken();
        $userId = $this->userId();

        if (!$token || !$userId) {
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
            $product = $this->fetchListing($id, $token);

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
                $id,
                $token
            );

            if ($action === 'cart') {
                if ($savedState['isInCart']) {
                    // Remove from Cart
                    $response = $this->supabase->rest(
                        'DELETE',
                        'cart_items?' . $this->queryString([
                            'user_id' => 'eq.' . $userId,
                            'listing_id' => 'eq.' . $id,
                        ]),
                        null,
                        $token
                    );

                    $this->responseData($response);

                    $_SESSION['flash_success'] =
                        'Produk telah dikeluarkan daripada Cart.';

                } else {
                    // Only active products can be added to Cart.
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

                    if ($savedState['cartCount'] >= self::CART_LIMIT) {
                        $_SESSION['flash_error'] =
                            'Cart anda sudah mencapai had 20 produk.';

                        $this->redirectToProduct($id);
                    }

                    $response = $this->supabase->rest(
                        'POST',
                        'cart_items',
                        [
                            'user_id' => $userId,
                            'listing_id' => $id,
                        ],
                        $token
                    );

                    if (!$response['ok']) {
                        $data = $response['data'] ?? [];
                        $errorCode = is_array($data)
                            ? ($data['code'] ?? '')
                            : '';

                        // Treat duplicate record as already added.
                        if ($errorCode !== '23505') {
                            $this->responseData($response);
                        }
                    }

                    $_SESSION['flash_success'] =
                        'Produk berjaya ditambah ke Cart.';
                }

            } else {
                if ($savedState['isFavorite']) {
                    // Remove from Favourite
                    $response = $this->supabase->rest(
                        'DELETE',
                        'favorites?' . $this->queryString([
                            'user_id' => 'eq.' . $userId,
                            'listing_id' => 'eq.' . $id,
                        ]),
                        null,
                        $token
                    );

                    $this->responseData($response);

                    $_SESSION['flash_success'] =
                        'Produk telah dibuang daripada Favourite.';

                } else {
                    // Add to Favourite
                    $response = $this->supabase->rest(
                        'POST',
                        'favorites',
                        [
                            'user_id' => $userId,
                            'listing_id' => $id,
                        ],
                        $token
                    );

                    if (!$response['ok']) {
                        $data = $response['data'] ?? [];
                        $errorCode = is_array($data)
                            ? ($data['code'] ?? '')
                            : '';

                        if ($errorCode !== '23505') {
                            $this->responseData($response);
                        }
                    }

                    $_SESSION['flash_success'] =
                        'Produk berjaya ditambah ke Favourite.';
                }
            }

        } catch (Throwable $exception) {
            error_log(
                'Product save action error: ' . $exception->getMessage()
            );

            $_SESSION['flash_error'] =
                'Tindakan tidak berjaya. Sila cuba lagi.';
        }

        $this->redirectToProduct($id);
    }
}

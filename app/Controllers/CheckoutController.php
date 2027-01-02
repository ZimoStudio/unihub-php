
<?php

final class CheckoutController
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
            header('Location: ' . self::BASE_URL . '/login');
            exit;
        }

        return $userId;
    }

    public function index(): void
    {
        verify_csrf();

        $userId = $this->requireLogin();

        $listingIds = $_POST['listing_ids'] ?? [];

        if (!is_array($listingIds) || empty($listingIds)) {
            $_SESSION['flash_error'] = 'Sila pilih sekurang-kurangnya satu produk.';
            header('Location: ' . self::BASE_URL . '/cart');
            exit;
        }

        $listingIds = array_values(array_unique(array_filter(
            $listingIds,
            static fn ($id) => is_string($id) &&
                preg_match(
                    '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
                    $id
                )
        )));

        if (empty($listingIds) || count($listingIds) > 20) {
            $_SESSION['flash_error'] = 'Pilihan produk tidak sah.';
            header('Location: ' . self::BASE_URL . '/cart');
            exit;
        }

        try {
            $placeholders = implode(
                ', ',
                array_fill(0, count($listingIds), '?')
            );

            $stmt = $this->db->prepare("
                SELECT
                    l.id,
                    l.seller_id,
                    l.title,
                    l.price,
                    l.listing_type,
                    l.condition_type,
                    l.stock_quantity,
                    l.reserved_quantity,
                    l.status,
                    l.location,

                    p.full_name AS seller_name,
                    p.phone AS seller_phone,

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

                INNER JOIN users seller
                    ON seller.id = l.seller_id

                WHERE ci.user_id = ?
                AND l.id IN ($placeholders)
                AND l.seller_id <> ?
                AND l.status = 'active'
                AND seller.status = 'active'

                ORDER BY l.seller_id, l.created_at DESC
            ");

            $stmt->execute([
                $userId,
                ...$listingIds,
                $userId,
            ]);

            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($items) !== count($listingIds)) {
                $_SESSION['flash_error'] =
                    'Ada produk yang sudah tidak tersedia atau bukan dalam Cart anda.';

                header('Location: ' . self::BASE_URL . '/cart');
                exit;
            }

            $groups = [];

            foreach ($items as $item) {
                $availableStock = max(
                    0,
                    (int) $item['stock_quantity'] -
                    (int) $item['reserved_quantity']
                );

                if ($availableStock < 1) {
                    $_SESSION['flash_error'] =
                        'Ada produk yang sudah kehabisan stok. Sila semak Cart anda.';

                    header('Location: ' . self::BASE_URL . '/cart');
                    exit;
                }

                $sellerId = $item['seller_id'];

                if (!isset($groups[$sellerId])) {
                    $groups[$sellerId] = [
                        'seller_id' => $sellerId,
                        'seller_name' => $item['seller_name'] ?? 'UniHub Seller',
                        'items' => [],
                        'subtotal' => 0,
                    ];
                }

                $item['quantity'] = 1;
                $item['line_total'] = (float) $item['price'];

                $groups[$sellerId]['items'][] = $item;
                $groups[$sellerId]['subtotal'] += (float) $item['price'];
            }

            $addressStmt = $this->db->prepare("
                SELECT
                    id,
                    label,
                    recipient_name,
                    phone,
                    address_line,
                    postcode,
                    city,
                    state,
                    is_default
                FROM user_addresses
                WHERE user_id = ?
                ORDER BY is_default DESC, created_at DESC
            ");

            $addressStmt->execute([$userId]);
            $addresses = $addressStmt->fetchAll(PDO::FETCH_ASSOC);

            $defaultAddressId = null;

            foreach ($addresses as $savedAddress) {
                if ((int) $savedAddress['is_default'] === 1) {
                    $defaultAddressId = (int) $savedAddress['id'];
                    break;
                }
            }

            $_SESSION['checkout_listing_ids'] = array_column($items, 'id');

            view('checkout/index', [
                'pageTitle' => 'Checkout | UniHub',
                'currentPage' => 'cart',
                'groups' => array_values($groups),
                'items' => $items,
                'addresses' => $addresses,
                'defaultAddressId' => $defaultAddressId,
            ]);

        } catch (Throwable $exception) {
            error_log('Checkout index error: ' . $exception->getMessage());

            $_SESSION['flash_error'] =
                'Tidak berjaya memuatkan Checkout. Sila cuba lagi.';

            header('Location: ' . self::BASE_URL . '/cart');
            exit;
        }
    }

    private function generateUuid(): string
    {
        $data = random_bytes(16);

        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        $hex = bin2hex($data);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12)
        );
    }

    public function submit(): void
    {
        verify_csrf();
        $userId = $this->requireLogin();

        $listingIds = $_SESSION['checkout_listing_ids'] ?? [];

        if (!is_array($listingIds) || empty($listingIds)) {
            $_SESSION['flash_error'] = 'Sesi Checkout telah tamat. Sila cuba semula.';
            header('Location: ' . self::BASE_URL . '/cart');
            exit;
        }

        $listingIds = array_values(array_unique($listingIds));

        if (count($listingIds) > 20) {
            $_SESSION['flash_error'] = 'Pilihan produk tidak sah.';
            header('Location: ' . self::BASE_URL . '/cart');
            exit;
        }

        $ordersInput = $_POST['orders'] ?? [];

        if (!is_array($ordersInput)) {
            $_SESSION['flash_error'] = 'Maklumat pesanan tidak sah.';
            header('Location: ' . self::BASE_URL . '/cart');
            exit;
        }

        try {
            $this->db->beginTransaction();

            /*
             * Lock and revalidate every selected cart item.
             */
            $placeholders = implode(
                ', ',
                array_fill(0, count($listingIds), '?')
            );

            $stmt = $this->db->prepare("
                SELECT
                    l.id,
                    l.seller_id,
                    l.title,
                    l.price,
                    l.listing_type,
                    l.stock_quantity,
                    l.reserved_quantity,
                    l.status
                FROM cart_items ci
                INNER JOIN listings l ON l.id = ci.listing_id
                INNER JOIN users seller ON seller.id = l.seller_id
                WHERE ci.user_id = ?
                AND l.id IN ($placeholders)
                AND l.seller_id <> ?
                AND l.status = 'active'
                AND seller.status = 'active'
                ORDER BY l.seller_id, l.created_at DESC
                FOR UPDATE
            ");

            $stmt->execute([
                $userId,
                ...$listingIds,
                $userId,
            ]);

            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($items) !== count($listingIds)) {
                throw new RuntimeException(
                    'Ada produk yang tidak lagi tersedia dalam Cart anda.'
                );
            }

            /*
             * Rebuild seller groups.
             */
            $groups = [];

            foreach ($items as $item) {
                $sellerId = $item['seller_id'];

                $availableStock =
                    (int) $item['stock_quantity'] -
                    (int) $item['reserved_quantity'];

                if ($item['status'] !== 'active' || $availableStock < 1) {
                    throw new RuntimeException(
                        'Ada produk yang sudah kehabisan stok.'
                    );
                }

                if (!isset($groups[$sellerId])) {
                    $groups[$sellerId] = [
                        'seller_id' => $sellerId,
                        'items' => [],
                        'subtotal' => 0,
                    ];
                }

                $item['quantity'] = 1;
                $item['line_total'] = (float) $item['price'];

                $groups[$sellerId]['items'][] = $item;
                $groups[$sellerId]['subtotal'] += (float) $item['price'];
            }

            $groups = array_values($groups);

            if (count($ordersInput) !== count($groups)) {
                throw new RuntimeException(
                    'Maklumat penghantaran tidak lengkap. Sila ulang Checkout.'
                );
            }

            /*
             * Validate all seller order details before inserting.
             */
            $preparedOrders = [];

            foreach ($groups as $index => $group) {
                $input = $ordersInput[$index] ?? null;

                if (!is_array($input)) {
                    throw new RuntimeException(
                        'Maklumat pesanan seller tidak lengkap.'
                    );
                }

                $method = $input['method'] ?? '';

                if (!in_array($method, ['meetup', 'delivery'], true)) {
                    throw new RuntimeException(
                        'Sila pilih kaedah penerimaan produk.'
                    );
                }

                $buyerNote = trim((string) ($input['buyer_note'] ?? ''));

                $orderData = [
                    'seller_id' => $group['seller_id'],
                    'method' => $method,
                    'buyer_note' => $buyerNote !== '' ? $buyerNote : null,
                    'meetup_location' => null,
                    'meetup_datetime' => null,
                    'recipient_name' => null,
                    'phone' => null,
                    'delivery_address' => null,
                    'address_id' => null,
                    'items' => $group['items'],
                    'subtotal' => $group['subtotal'],
                ];

                if ($method === 'meetup') {
                    $location = trim(
                        (string) ($input['meetup_location'] ?? '')
                    );

                    $dateTime = trim(
                        (string) ($input['meetup_datetime'] ?? '')
                    );

                    if ($location === '' || mb_strlen($location) > 255) {
                        throw new RuntimeException(
                            'Sila masukkan lokasi Meet-up yang sah.'
                        );
                    }

                    $meetupDate = DateTime::createFromFormat(
                        '!Y-m-d\TH:i',
                        $dateTime
                    );

                    $dateErrors = DateTime::getLastErrors();

                    if (
                        !$meetupDate ||
                        ($dateErrors !== false &&
                            ($dateErrors['warning_count'] > 0 ||
                            $dateErrors['error_count'] > 0)) ||
                        $meetupDate->format('Y-m-d\TH:i') !== $dateTime ||
                        $meetupDate <= new DateTime()
                    ) {
                        throw new RuntimeException(
                            'Sila pilih tarikh dan masa Meet-up pada masa hadapan.'
                        );
                    }

                    $orderData['meetup_location'] = $location;
                    $orderData['meetup_datetime'] = $meetupDate->format(
                        'Y-m-d H:i:s'
                    );
                }

                if ($method === 'delivery') {
                    $addressId = filter_var(
                        $input['address_id'] ?? null,
                        FILTER_VALIDATE_INT
                    );

                    if (!$addressId || $addressId < 1) {
                        throw new RuntimeException(
                            'Sila pilih alamat penghantaran.'
                        );
                    }

                    $addressStmt = $this->db->prepare("
                        SELECT
                            recipient_name,
                            phone,
                            address_line,
                            postcode,
                            city,
                            state
                        FROM user_addresses
                        WHERE id = ?
                        AND user_id = ?
                        LIMIT 1
                        FOR UPDATE
                    ");

                    $addressStmt->execute([
                        $addressId,
                        $userId,
                    ]);

                    $address = $addressStmt->fetch(PDO::FETCH_ASSOC);

                    if (!$address) {
                        throw new RuntimeException(
                            'Alamat penghantaran tidak sah.'
                        );
                    }

                    $fullAddress = implode(', ', [
                        $address['address_line'],
                        $address['postcode'],
                        $address['city'],
                        $address['state'],
                    ]);

                    $orderData['address_id'] = $addressId;
                    $orderData['recipient_name'] = $address['recipient_name'];
                    $orderData['phone'] = $address['phone'];
                    $orderData['delivery_address'] = $fullAddress;
                }

                $preparedOrders[] = $orderData;
            }

            /*
             * Notification service uses the same database connection,
             * so notifications are committed or rolled back with COD orders.
             */
            $notificationService = new NotificationService($this->db);

            /*
             * Create one COD order per seller.
             */
            foreach ($preparedOrders as $orderData) {
                $orderId = $this->generateUuid();

                $subtotal = round((float) $orderData['subtotal'], 2);
                $deliveryFee = 0.00;
                $total = round($subtotal + $deliveryFee, 2);

                $stmt = $this->db->prepare("
                    INSERT INTO cod_orders (
                        id,
                        buyer_id,
                        seller_id,
                        fulfillment_method,
                        meetup_location,
                        meetup_datetime,
                        delivery_address,
                        delivery_recipient_name,
                        delivery_phone,
                        delivery_fee,
                        subtotal,
                        total_amount,
                        buyer_note,
                        status
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending'
                    )
                ");

                $stmt->execute([
                    $orderId,
                    $userId,
                    $orderData['seller_id'],
                    $orderData['method'],
                    $orderData['meetup_location'],
                    $orderData['meetup_datetime'],
                    $orderData['delivery_address'],
                    $orderData['recipient_name'],
                    $orderData['phone'],
                    $deliveryFee,
                    $subtotal,
                    $total,
                    $orderData['buyer_note'],
                ]);

                /*
                 * Store product snapshots and reserve one unit.
                 */
                foreach ($orderData['items'] as $item) {
                    $quantity = 1;
                    $unitPrice = (float) $item['price'];
                    $lineTotal = round($unitPrice * $quantity, 2);

                    $itemStmt = $this->db->prepare("
                        INSERT INTO cod_order_items (
                            order_id,
                            listing_id,
                            product_title,
                            listing_type,
                            quantity,
                            unit_price,
                            line_total
                        ) VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");

                    $itemStmt->execute([
                        $orderId,
                        $item['id'],
                        $item['title'],
                        $item['listing_type'],
                        $quantity,
                        $unitPrice,
                        $lineTotal,
                    ]);

                    $reserveStmt = $this->db->prepare("
                        UPDATE listings
                        SET reserved_quantity = reserved_quantity + 1
                        WHERE id = ?
                        AND status = 'active'
                        AND stock_quantity - reserved_quantity >= 1
                    ");

                    $reserveStmt->execute([$item['id']]);

                    if ($reserveStmt->rowCount() !== 1) {
                        throw new RuntimeException(
                            'Stok produk berubah. Sila cuba Checkout semula.'
                        );
                    }
                }

                /*
                 * Record initial order status.
                 */
                $logStmt = $this->db->prepare("
                    INSERT INTO cod_order_status_logs (
                        order_id,
                        actor_id,
                        old_status,
                        new_status,
                        note
                    ) VALUES (?, ?, NULL, 'pending', ?)
                ");

                $logStmt->execute([
                    $orderId,
                    $userId,
                    'COD request submitted.',
                ]);

                /*
                 * Notify this seller about the new COD request.
                 */
                $notificationService->create(
                    $orderData['seller_id'],
                    'new_cod_order',
                    'New COD order received',
                    'You have received a new COD order. Review the order and respond to the buyer.',
                    $userId,
                    self::BASE_URL . '/seller-orders',
                    $orderId
                );
            }

            /*
             * Remove only successfully ordered items from this buyer's cart.
             */
            $deleteStmt = $this->db->prepare("
                DELETE FROM cart_items
                WHERE user_id = ?
                AND listing_id IN ($placeholders)
            ");

            $deleteStmt->execute([
                $userId,
                ...$listingIds,
            ]);

            $this->db->commit();

            unset($_SESSION['checkout_listing_ids']);

            $_SESSION['flash_success'] =
                'Permintaan COD berjaya dihantar kepada seller.';

            header('Location: ' . self::BASE_URL . '/cart');
            exit;

        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log(
                'Checkout submit error: ' . $exception->getMessage()
            );

            $_SESSION['flash_error'] =
                $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'Tidak berjaya menghantar permintaan COD. Sila cuba lagi.';

            header('Location: ' . self::BASE_URL . '/cart');
            exit;
        }
    }
}
?>

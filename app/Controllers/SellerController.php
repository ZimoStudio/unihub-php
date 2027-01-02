
<?php

final class SellerController
{
    private PDO $db;

    private const BASE_URL = '/unihub-php';
    private const MAX_SHOP_IMAGE_SIZE = 5 * 1024 * 1024;
    private const SHOP_UPLOAD_DIRECTORY = '/public/assets/uploads/shops';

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

    private function uploadShopImage(string $field): ?string
    {
        $file = $_FILES[$field] ?? null;

        if (
            !$file ||
            ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE
        ) {
            return null;
        }

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Gambar gagal dimuat naik.');
        }

        $tmpPath = $file['tmp_name'] ?? '';
        $fileSize = (int) ($file['size'] ?? 0);

        if (
            !is_uploaded_file($tmpPath) ||
            $fileSize <= 0 ||
            $fileSize > self::MAX_SHOP_IMAGE_SIZE
        ) {
            throw new RuntimeException(
                'Setiap gambar mestilah tidak melebihi 5MB.'
            );
        }

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpPath);

        if (!isset($allowedTypes[$mime])) {
            throw new RuntimeException(
                'Format gambar hanya boleh JPG, PNG atau WEBP.'
            );
        }

        $directory = BASE_PATH . self::SHOP_UPLOAD_DIRECTORY;

        if (
            !is_dir($directory) &&
            !mkdir($directory, 0755, true) &&
            !is_dir($directory)
        ) {
            throw new RuntimeException(
                'Folder upload kedai tidak dapat disediakan.'
            );
        }

        $filename = bin2hex(random_bytes(16))
            . '.'
            . $allowedTypes[$mime];

        $destination = $directory . '/' . $filename;

        if (!move_uploaded_file($tmpPath, $destination)) {
            throw new RuntimeException(
                'Gagal menyimpan gambar kedai.'
            );
        }

        return 'assets/uploads/shops/' . $filename;
    }

    private function deleteShopImage(?string $relativePath): void
    {
        if (
            !$relativePath ||
            !preg_match(
                '#^assets/uploads/shops/[a-f0-9]{32}\.(jpg|png|webp)$#i',
                $relativePath
            )
        ) {
            return;
        }

        $fullPath = BASE_PATH . '/public/' . $relativePath;

        if (is_file($fullPath)) {
            unlink($fullPath);
        }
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
                    p.is_student_verified,
                    p.shop_name,
                    p.shop_description,
                    p.shop_logo_url,
                    p.shop_cover_url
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
                'pageTitle' => (
                    $seller['shop_name']
                    ?: $seller['full_name']
                    ?: 'Seller'
                ) . ' | UniHub',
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

    public function edit(): void
    {
        if (empty($_SESSION['auth']['user']['id'])) {
            header('Location: ' . self::BASE_URL . '/login');
            exit;
        }

        $userId = $_SESSION['auth']['user']['id'];

        try {
            $stmt = $this->db->prepare("
                SELECT
                    p.shop_name,
                    p.shop_description,
                    p.shop_logo_url,
                    p.shop_cover_url
                FROM users u
                LEFT JOIN profiles p
                    ON p.user_id = u.id
                WHERE u.id = :user_id
                LIMIT 1
            ");

            $stmt->execute([
                'user_id' => $userId,
            ]);

            $shop = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

            view('sellers/edit', [
                'pageTitle' => 'Shop Information | UniHub',
                'shop' => $shop,
            ]);

        } catch (Throwable $exception) {
            error_log(
                'Shop edit error: ' . $exception->getMessage()
            );

            $_SESSION['flash_error'] =
                'Unable to load shop information.';

            header('Location: ' . self::BASE_URL . '/account');
            exit;
        }
    }

    public function update(): void
    {
        if (empty($_SESSION['auth']['user']['id'])) {
            header('Location: ' . self::BASE_URL . '/login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        verify_csrf();

        $userId = $_SESSION['auth']['user']['id'];

        $shopName = trim(
            (string) ($_POST['shop_name'] ?? '')
        );

        $shopDescription = trim(
            (string) ($_POST['shop_description'] ?? '')
        );

        if (mb_strlen($shopName) > 100) {
            $_SESSION['flash_error'] =
                'Shop name cannot exceed 100 characters.';

            header('Location: ' . self::BASE_URL . '/shop/edit');
            exit;
        }

        if (mb_strlen($shopDescription) > 3000) {
            $_SESSION['flash_error'] =
                'Shop description is too long.';

            header('Location: ' . self::BASE_URL . '/shop/edit');
            exit;
        }

        $newFiles = [];
        $oldFiles = [];

        try {
            /*
             * Dapatkan maklumat kedai sedia ada.
             */
            $currentStmt = $this->db->prepare("
                SELECT
                    shop_logo_url,
                    shop_cover_url
                FROM profiles
                WHERE user_id = ?
                LIMIT 1
            ");

            $currentStmt->execute([$userId]);

            $currentShop = $currentStmt->fetch(PDO::FETCH_ASSOC) ?: [];

            $shopLogo = $currentShop['shop_logo_url'] ?? null;
            $shopCover = $currentShop['shop_cover_url'] ?? null;

            /*
             * Upload logo baharu.
             */
            $uploadedLogo = $this->uploadShopImage('shop_logo');

            if ($uploadedLogo !== null) {
                $newFiles[] = $uploadedLogo;

                if ($shopLogo) {
                    $oldFiles[] = $shopLogo;
                }

                $shopLogo = $uploadedLogo;

            } elseif (!empty($_POST['remove_shop_logo'])) {
                if ($shopLogo) {
                    $oldFiles[] = $shopLogo;
                }

                $shopLogo = null;
            }

            /*
             * Upload cover baharu.
             */
            $uploadedCover = $this->uploadShopImage('shop_cover');

            if ($uploadedCover !== null) {
                $newFiles[] = $uploadedCover;

                if ($shopCover) {
                    $oldFiles[] = $shopCover;
                }

                $shopCover = $uploadedCover;

            } elseif (!empty($_POST['remove_shop_cover'])) {
                if ($shopCover) {
                    $oldFiles[] = $shopCover;
                }

                $shopCover = null;
            }

            /*
             * Simpan maklumat kedai.
             */
            $this->db->beginTransaction();

            /*
             * Semak sama ada profile pengguna sudah wujud.
             */
            $profileStmt = $this->db->prepare("
                SELECT id
                FROM profiles
                WHERE user_id = ?
                LIMIT 1
            ");

            $profileStmt->execute([$userId]);

            $profile = $profileStmt->fetch(PDO::FETCH_ASSOC);

            if ($profile) {
                /*
                 * Profile sedia ada: kemas kini maklumat kedai.
                 */
                $stmt = $this->db->prepare("
                    UPDATE profiles
                    SET
                        shop_name = ?,
                        shop_description = ?,
                        shop_logo_url = ?,
                        shop_cover_url = ?
                    WHERE user_id = ?
                ");

                $stmt->execute([
                    $shopName !== '' ? $shopName : null,
                    $shopDescription !== '' ? $shopDescription : null,
                    $shopLogo,
                    $shopCover,
                    $userId,
                ]);

            } else {
                /*
                 * Profile belum wujud: cipta UUID untuk primary key.
                 */
                $profileId = sprintf(
                    '%s-%s-%s-%s-%s',
                    bin2hex(random_bytes(4)),
                    bin2hex(random_bytes(2)),
                    bin2hex(random_bytes(2)),
                    bin2hex(random_bytes(2)),
                    bin2hex(random_bytes(6))
                );

                $stmt = $this->db->prepare("
                    INSERT INTO profiles (
                        id,
                        user_id,
                        shop_name,
                        shop_description,
                        shop_logo_url,
                        shop_cover_url
                    )
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $profileId,
                    $userId,
                    $shopName !== '' ? $shopName : null,
                    $shopDescription !== '' ? $shopDescription : null,
                    $shopLogo,
                    $shopCover,
                ]);
            }

            $this->db->commit();

            /*
             * Padam gambar lama selepas database berjaya dikemas kini.
             */
            foreach (array_unique($oldFiles) as $oldFile) {
                if (!in_array($oldFile, $newFiles, true)) {
                    $this->deleteShopImage($oldFile);
                }
            }

            $_SESSION['flash_success'] =
                'Shop information updated successfully.';

            header('Location: ' . self::BASE_URL . '/shop/edit');
            exit;

        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            /*
             * Padam fail baharu jika proses simpan gagal.
             */
            foreach ($newFiles as $newFile) {
                $this->deleteShopImage($newFile);
            }

            error_log(
                'Shop update error: ' . $exception->getMessage()
            );

            $_SESSION['flash_error'] =
                'Unable to update shop information. Please try again.';

            header('Location: ' . self::BASE_URL . '/shop/edit');
            exit;
        }
    }
}


<?php

final class ListingController
{
    private PDO $db;

    private const MAX_IMAGES = 5;
    private const MAX_IMAGE_SIZE = 5 * 1024 * 1024;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    private function requireAuth(): string
    {
        $userId = $_SESSION['auth']['user']['id'] ?? null;

        if (!is_string($userId) || $userId === '') {
            $_SESSION['flash_error'] = 'Sila log masuk untuk menjual produk.';
            header('Location: /unihub-php/login');
            exit;
        }

        return $userId;
    }

    
    public function create(): void
    {
        $this->requireAuth();

        $stmt = $this->db->query(
            'SELECT id, name
            FROM categories
            WHERE is_active = 1
            ORDER BY sort_order ASC, name ASC'
        );

        $oldInput = $_SESSION['old_listing_input'] ?? [];
        unset($_SESSION['old_listing_input']);

        view('marketplace/create', [
            'pageTitle' => 'Sell Item',
            'categories' => $stmt->fetchAll(),
            'oldInput' => $oldInput,
        ]);
    }


    public function store(): void
    {
        verify_csrf();

        $userId = $this->requireAuth();


        $_SESSION['old_listing_input'] = [
            'title' => trim($_POST['title'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'category_id' => trim($_POST['category_id'] ?? ''),
            'price' => trim($_POST['price'] ?? ''),
            'listing_type' => trim($_POST['listing_type'] ?? 'used'),
            'condition_type' => trim($_POST['condition_type'] ?? 'good'),
            'stock_quantity' => trim($_POST['stock_quantity'] ?? '1'),
            'location' => trim($_POST['location'] ?? ''),
        ];


        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $categoryId = trim((string) ($_POST['category_id'] ?? ''));
        $priceInput = trim((string) ($_POST['price'] ?? ''));
        $listingType = (string) ($_POST['listing_type'] ?? 'used');
        $condition = (string) ($_POST['condition_type'] ?? 'good');
        $location = trim((string) ($_POST['location'] ?? ''));
        $stockInput = $_POST['stock_quantity'] ?? 1;

        $errors = [];

        if (mb_strlen($title) < 3 || mb_strlen($title) > 180) {
            $errors[] = 'Tajuk produk mestilah antara 3 hingga 180 aksara.';
        }

        if (mb_strlen($description) < 10) {
            $errors[] = 'Penerangan produk mestilah sekurang-kurangnya 10 aksara.';
        }

        if (mb_strlen($description) > 10000) {
            $errors[] = 'Penerangan produk terlalu panjang.';
        }

        if (!preg_match('/^\d+(\.\d{1,2})?$/', $priceInput)) {
            $errors[] = 'Sila masukkan harga yang sah.';
        } elseif ((float) $priceInput <= 0 || (float) $priceInput > 99999999.99) {
            $errors[] = 'Harga mestilah lebih daripada RM0.';
        }

        if (!in_array($listingType, ['used', 'stock'], true)) {
            $errors[] = 'Jenis listing tidak sah.';
        }

        if (!in_array($condition, ['new', 'like_new', 'good', 'fair'], true)) {
            $errors[] = 'Condition produk tidak sah.';
        }

        if (!ctype_digit((string) $stockInput)) {
            $errors[] = 'Kuantiti stok tidak sah.';
        }

        $stockQuantity = (int) $stockInput;

        if ($listingType === 'used') {
            $stockQuantity = 1;
        } elseif ($stockQuantity < 1 || $stockQuantity > 100000) {
            $errors[] = 'Kuantiti stok mestilah antara 1 hingga 100000.';
        }

        if (mb_strlen($location) > 150) {
            $errors[] = 'Lokasi terlalu panjang.';
        }

        $categoryStmt = $this->db->prepare(
            'SELECT id FROM categories
             WHERE id = ? AND is_active = 1
             LIMIT 1'
        );
        $categoryStmt->execute([$categoryId]);

        if (!$categoryStmt->fetch()) {
            $errors[] = 'Sila pilih kategori yang sah.';
        }

        $files = $_FILES['images'] ?? null;
        $validFiles = [];

        if (!$files || !isset($files['name']) || !is_array($files['name'])) {
            $errors[] = 'Sila pilih sekurang-kurangnya satu gambar produk.';
        } else {
            $fileCount = count($files['name']);

            if ($fileCount < 1 || $fileCount > self::MAX_IMAGES) {
                $errors[] = 'Sila muat naik antara 1 hingga 5 gambar.';
            } else {
                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                ];

                $finfo = new finfo(FILEINFO_MIME_TYPE);

                for ($i = 0; $i < $fileCount; $i++) {
                    if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                        $errors[] = 'Terdapat gambar yang gagal dimuat naik.';
                        continue;
                    }

                    $tmpPath = $files['tmp_name'][$i];

                    if (
                        !is_uploaded_file($tmpPath) ||
                        ($files['size'][$i] ?? 0) > self::MAX_IMAGE_SIZE
                    ) {
                        $errors[] = 'Setiap gambar mestilah tidak melebihi 5MB.';
                        continue;
                    }

                    $mime = $finfo->file($tmpPath);

                    if (!isset($allowedTypes[$mime])) {
                        $errors[] = 'Format gambar hanya boleh JPG, PNG atau WEBP.';
                        continue;
                    }

                    $validFiles[] = [
                        'tmp_name' => $tmpPath,
                        'extension' => $allowedTypes[$mime],
                    ];
                }
            }
        }

        if ($errors) {
            $_SESSION['flash_error'] = implode(' ', $errors);
            header('Location: /unihub-php/sell');
            exit;
        }

        $listingId = $this->uuid();
        $uploadDirectory = BASE_PATH . '/public/assets/uploads/listings';

        if (
            !is_dir($uploadDirectory) &&
            !mkdir($uploadDirectory, 0755, true) &&
            !is_dir($uploadDirectory)
        ) {
            $_SESSION['flash_error'] = 'Folder upload tidak dapat disediakan.';
            header('Location: /unihub-php/sell');
            exit;
        }

        $savedFiles = [];

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                'INSERT INTO listings (
                    id,
                    seller_id,
                    category_id,
                    title,
                    description,
                    price,
                    listing_type,
                    condition_type,
                    stock_quantity,
                    reserved_quantity,
                    location,
                    status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, "active")'
            );

            $stmt->execute([
                $listingId,
                $userId,
                $categoryId,
                $title,
                $description,
                $priceInput,
                $listingType,
                $condition,
                $stockQuantity,
                $location !== '' ? $location : null,
            ]);

            $imageStmt = $this->db->prepare(
                'INSERT INTO listing_images (
                    listing_id,
                    image_path,
                    sort_order
                ) VALUES (?, ?, ?)'
            );

            foreach ($validFiles as $index => $file) {
                $filename = bin2hex(random_bytes(16))
                    . '.'
                    . $file['extension'];

                $destination = $uploadDirectory . '/' . $filename;

                if (!move_uploaded_file($file['tmp_name'], $destination)) {
                    throw new RuntimeException('Gagal menyimpan gambar produk.');
                }

                $savedFiles[] = $destination;

                $relativePath = 'assets/uploads/listings/' . $filename;

                $imageStmt->execute([
                    $listingId,
                    $relativePath,
                    $index,
                ]);
            }

            $this->db->commit();

            $_SESSION['flash_success'] = 'Produk berjaya disenaraikan!';
            header('Location: /unihub-php/marketplace');
            exit;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            foreach ($savedFiles as $filePath) {
                if (is_file($filePath)) {
                    unlink($filePath);
                }
            }

            error_log('Listing creation failed: ' . $e->getMessage());

            $_SESSION['flash_error'] =
                'Produk tidak berjaya disenaraikan. Sila cuba lagi.';

            header('Location: /unihub-php/sell');
            exit;
        }
    }

    public function index(): void
    {
        $userId = $this->requireAuth();

        $stmt = $this->db->prepare(
            'SELECT
                l.id,
                l.title,
                l.price,
                l.listing_type,
                l.condition_type,
                l.stock_quantity,
                l.reserved_quantity,
                l.status,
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
            INNER JOIN categories c ON c.id = l.category_id
            WHERE l.seller_id = ?
            ORDER BY l.created_at DESC'
        );

        $stmt->execute([$userId]);

        view('marketplace/my-listings', [
            'pageTitle' => 'My Listings',
            'listings' => $stmt->fetchAll(),
        ]);
    }

    public function edit(): void
    {
        $userId = $this->requireAuth();
        $listingId = trim((string) ($_GET['id'] ?? ''));

        if (!preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $listingId
        )) {
            $_SESSION['flash_error'] = 'Listing tidak sah.';
            header('Location: /unihub-php/my-listings');
            exit;
        }

        $stmt = $this->db->prepare(
            'SELECT *
            FROM listings
            WHERE id = ? AND seller_id = ?
            LIMIT 1'
        );
        $stmt->execute([$listingId, $userId]);
        $listing = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$listing) {
            $_SESSION['flash_error'] = 'Listing tidak dijumpai atau tidak boleh diedit.';
            header('Location: /unihub-php/my-listings');
            exit;
        }

        $imageStmt = $this->db->prepare(
            'SELECT id, image_path
            FROM listing_images
            WHERE listing_id = ?
            ORDER BY sort_order ASC, id ASC'
        );
        $imageStmt->execute([$listingId]);

        $categoryStmt = $this->db->query(
            'SELECT id, name
            FROM categories
            WHERE is_active = 1
            ORDER BY sort_order ASC, name ASC'
        );

        view('marketplace/edit', [
            'pageTitle' => 'Edit Listing',
            'listing' => $listing,
            'images' => $imageStmt->fetchAll(PDO::FETCH_ASSOC),
            'categories' => $categoryStmt->fetchAll(PDO::FETCH_ASSOC),
        ]);
    }


    public function update(): void
    {
        verify_csrf();

        $userId = $this->requireAuth();
        $listingId = trim((string) ($_POST['listing_id'] ?? ''));

        if (!preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $listingId
        )) {
            $_SESSION['flash_error'] = 'Listing tidak sah.';
            header('Location: /unihub-php/my-listings');
            exit;
        }

        $stmt = $this->db->prepare(
            'SELECT *
            FROM listings
            WHERE id = ? AND seller_id = ?
            LIMIT 1'
        );
        $stmt->execute([$listingId, $userId]);
        $listing = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$listing) {
            $_SESSION['flash_error'] = 'Listing tidak dijumpai atau tidak boleh diedit.';
            header('Location: /unihub-php/my-listings');
            exit;
        }

        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $categoryId = trim((string) ($_POST['category_id'] ?? ''));
        $priceInput = trim((string) ($_POST['price'] ?? ''));
        $listingType = (string) ($_POST['listing_type'] ?? '');
        $condition = (string) ($_POST['condition_type'] ?? '');
        $location = trim((string) ($_POST['location'] ?? ''));
        $stockInput = (string) ($_POST['stock_quantity'] ?? '1');

        $errors = [];

        if (mb_strlen($title) < 3 || mb_strlen($title) > 180) {
            $errors[] = 'Tajuk mestilah antara 3 hingga 180 aksara.';
        }

        if (mb_strlen($description) < 10 || mb_strlen($description) > 10000) {
            $errors[] = 'Penerangan mestilah antara 10 hingga 10000 aksara.';
        }

        if (
            !preg_match('/^\d+(\.\d{1,2})?$/', $priceInput) ||
            (float) $priceInput <= 0 ||
            (float) $priceInput > 99999999.99
        ) {
            $errors[] = 'Harga yang dimasukkan tidak sah.';
        }

        if (!in_array($listingType, ['used', 'stock'], true)) {
            $errors[] = 'Jenis listing tidak sah.';
        }

        if (!in_array($condition, ['new', 'like_new', 'good', 'fair'], true)) {
            $errors[] = 'Condition produk tidak sah.';
        }

        if (!ctype_digit($stockInput)) {
            $errors[] = 'Kuantiti stok tidak sah.';
        }

        $stockQuantity = $listingType === 'used' ? 1 : (int) $stockInput;

        if (
            $listingType === 'stock' &&
            ($stockQuantity < 1 || $stockQuantity > 100000)
        ) {
            $errors[] = 'Kuantiti stok mestilah antara 1 hingga 100000.';
        }

        if ($listingType === 'stock' && $stockQuantity < (int) $listing['reserved_quantity']) {
            $errors[] = 'Kuantiti stok tidak boleh kurang daripada stok yang telah ditempah.';
        }

        if (mb_strlen($location) > 150) {
            $errors[] = 'Lokasi terlalu panjang.';
        }

        $categoryStmt = $this->db->prepare(
            'SELECT id FROM categories WHERE id = ? AND is_active = 1 LIMIT 1'
        );
        $categoryStmt->execute([$categoryId]);

        if (!$categoryStmt->fetch()) {
            $errors[] = 'Sila pilih kategori yang sah.';
        }

        // Dapatkan gambar sedia ada.
        $imageStmt = $this->db->prepare(
            'SELECT id, image_path
            FROM listing_images
            WHERE listing_id = ?
            ORDER BY sort_order ASC, id ASC'
        );
        $imageStmt->execute([$listingId]);
        $existingImages = $imageStmt->fetchAll(PDO::FETCH_ASSOC);

        $removeIds = $_POST['remove_image_ids'] ?? [];
        if (!is_array($removeIds)) {
            $removeIds = [];
        }

        $removeIds = array_map('strval', $removeIds);

        $remainingImages = array_values(array_filter(
            $existingImages,
            fn ($image) => !in_array((string) $image['id'], $removeIds, true)
        ));

        // Semak gambar baharu jika ada.
        $files = $_FILES['images'] ?? null;
        $validFiles = [];

        if ($files && isset($files['name']) && is_array($files['name'])) {
            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ];

            $finfo = new finfo(FILEINFO_MIME_TYPE);

            foreach ($files['name'] as $i => $name) {
                $error = $files['error'][$i] ?? UPLOAD_ERR_NO_FILE;

                if ($error === UPLOAD_ERR_NO_FILE) {
                    continue;
                }

                if ($error !== UPLOAD_ERR_OK) {
                    $errors[] = 'Terdapat gambar yang gagal dimuat naik.';
                    continue;
                }

                $tmpPath = $files['tmp_name'][$i] ?? '';

                if (
                    !is_uploaded_file($tmpPath) ||
                    ($files['size'][$i] ?? 0) > self::MAX_IMAGE_SIZE
                ) {
                    $errors[] = 'Setiap gambar mestilah tidak melebihi 5MB.';
                    continue;
                }

                $mime = $finfo->file($tmpPath);

                if (!isset($allowedTypes[$mime])) {
                    $errors[] = 'Format gambar hanya boleh JPG, PNG atau WEBP.';
                    continue;
                }

                $validFiles[] = [
                    'tmp_name' => $tmpPath,
                    'extension' => $allowedTypes[$mime],
                ];
            }
        }

        $totalImages = count($remainingImages) + count($validFiles);

        if ($totalImages < 1) {
            $errors[] = 'Listing mesti mempunyai sekurang-kurangnya satu gambar.';
        }

        if ($totalImages > self::MAX_IMAGES) {
            $errors[] = 'Maksimum 5 gambar sahaja dibenarkan.';
        }

        if ($errors) {
            $_SESSION['flash_error'] = implode(' ', $errors);
            header('Location: /unihub-php/my-listings/edit?id=' . urlencode($listingId));
            exit;
        }

        $uploadDirectory = BASE_PATH . '/public/assets/uploads/listings';

        if (
            !is_dir($uploadDirectory) &&
            !mkdir($uploadDirectory, 0755, true) &&
            !is_dir($uploadDirectory)
        ) {
            $_SESSION['flash_error'] = 'Folder upload tidak dapat disediakan.';
            header('Location: /unihub-php/my-listings/edit?id=' . urlencode($listingId));
            exit;
        }

        $savedFiles = [];
        $deletedImagePaths = [];

        try {
            $this->db->beginTransaction();

            $updateStmt = $this->db->prepare(
                'UPDATE listings
                SET category_id = ?,
                    title = ?,
                    description = ?,
                    price = ?,
                    listing_type = ?,
                    condition_type = ?,
                    stock_quantity = ?,
                    location = ?
                WHERE id = ? AND seller_id = ?'
            );

            $updateStmt->execute([
                $categoryId,
                $title,
                $description,
                $priceInput,
                $listingType,
                $condition,
                $stockQuantity,
                $location !== '' ? $location : null,
                $listingId,
                $userId,
            ]);

            // Padam rekod gambar yang dipilih untuk dibuang.
            foreach ($existingImages as $image) {
                if (in_array((string) $image['id'], $removeIds, true)) {
                    $deleteStmt = $this->db->prepare(
                        'DELETE FROM listing_images
                        WHERE id = ? AND listing_id = ?'
                    );
                    $deleteStmt->execute([$image['id'], $listingId]);

                    $deletedImagePaths[] = BASE_PATH . '/public/' . $image['image_path'];
                }
            }

            // Tambah gambar baharu.
            $insertImage = $this->db->prepare(
                'INSERT INTO listing_images (listing_id, image_path, sort_order)
                VALUES (?, ?, ?)'
            );

            $sortOrder = count($remainingImages);

            foreach ($validFiles as $file) {
                $filename = bin2hex(random_bytes(16)) . '.' . $file['extension'];
                $destination = $uploadDirectory . '/' . $filename;

                if (!move_uploaded_file($file['tmp_name'], $destination)) {
                    throw new RuntimeException('Gagal menyimpan gambar.');
                }

                $savedFiles[] = $destination;
                $relativePath = 'assets/uploads/listings/' . $filename;

                $insertImage->execute([
                    $listingId,
                    $relativePath,
                    $sortOrder++,
                ]);
            }

            // Susun semula turutan gambar yang dikekalkan.
            $reorderStmt = $this->db->prepare(
                'UPDATE listing_images SET sort_order = ? WHERE id = ? AND listing_id = ?'
            );

            foreach ($remainingImages as $index => $image) {
                $reorderStmt->execute([$index, $image['id'], $listingId]);
            }

            $this->db->commit();

            // Padam fail fizikal selepas transaksi berjaya.
            foreach ($deletedImagePaths as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }

            $_SESSION['flash_success'] = 'Listing berjaya dikemaskini!';
            header('Location: /unihub-php/my-listings');
            exit;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            foreach ($savedFiles as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }

            error_log('Listing update failed: ' . $e->getMessage());

            $_SESSION['flash_error'] = 'Listing tidak berjaya dikemaskini. Sila cuba lagi.';
            header('Location: /unihub-php/my-listings/edit?id=' . urlencode($listingId));
            exit;
        }
    }


    public function archive(): void
    {
        verify_csrf();

        $userId = $this->requireAuth();
        $listingId = trim((string) ($_POST['listing_id'] ?? ''));

        if (!preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $listingId
        )) {
            $_SESSION['flash_error'] = 'Listing tidak sah.';
            header('Location: /unihub-php/my-listings');
            exit;
        }

        $stmt = $this->db->prepare(
            'UPDATE listings
            SET status = "archived"
            WHERE id = ?
            AND seller_id = ?
            AND status IN ("active", "hidden")'
        );

        $stmt->execute([$listingId, $userId]);

        if ($stmt->rowCount() > 0) {
            $_SESSION['flash_success'] = 'Listing berjaya diarkibkan.';
        } else {
            $_SESSION['flash_error'] =
                'Listing tidak dijumpai atau tidak boleh diarkibkan.';
        }

        header('Location: /unihub-php/my-listings');
        exit;
    }

    public function unarchive(): void
    {
        verify_csrf();

        $userId = $this->requireAuth();
        $listingId = trim((string) ($_POST['listing_id'] ?? ''));

        if (!preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $listingId
        )) {
            $_SESSION['flash_error'] = 'Listing tidak sah.';
            header('Location: /unihub-php/my-listings');
            exit;
        }

        $stmt = $this->db->prepare(
            'UPDATE listings
            SET status = "active"
            WHERE id = ?
            AND seller_id = ?
            AND status = "archived"'
        );

        $stmt->execute([$listingId, $userId]);

        if ($stmt->rowCount() > 0) {
            $_SESSION['flash_success'] = 'Listing berjaya dipulihkan.';
        } else {
            $_SESSION['flash_error'] =
                'Listing tidak dijumpai atau tidak boleh dipulihkan.';
        }

        header('Location: /unihub-php/my-listings');
        exit;
    }

    public function delete(): void
    {
        verify_csrf();

        $userId = $this->requireAuth();
        $listingId = trim((string) ($_POST['listing_id'] ?? ''));

        if (!preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $listingId
        )) {
            $_SESSION['flash_error'] = 'Listing tidak sah.';
            header('Location: /unihub-php/my-listings');
            exit;
        }

        $deletedFiles = [];

        try {
            $this->db->beginTransaction();

            // Pastikan listing milik seller yang sedang login
            // dan sudah diarkibkan.
            $stmt = $this->db->prepare(
                'SELECT id
                FROM listings
                WHERE id = ?
                AND seller_id = ?
                AND status = "archived"
                LIMIT 1
                FOR UPDATE'
            );

            $stmt->execute([$listingId, $userId]);

            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                $this->db->rollBack();

                $_SESSION['flash_error'] =
                    'Hanya listing archived milik anda boleh dipadam.';

                header('Location: /unihub-php/my-listings');
                exit;
            }

            // Ambil laluan gambar untuk dipadam selepas transaksi.
            $imageStmt = $this->db->prepare(
                'SELECT image_path
                FROM listing_images
                WHERE listing_id = ?'
            );

            $imageStmt->execute([$listingId]);

            $images = $imageStmt->fetchAll(PDO::FETCH_COLUMN);

            // Padam rekod gambar.
            $deleteImages = $this->db->prepare(
                'DELETE FROM listing_images
                WHERE listing_id = ?'
            );

            $deleteImages->execute([$listingId]);

            // Padam listing dengan semakan ownership sekali lagi.
            $deleteListing = $this->db->prepare(
                'DELETE FROM listings
                WHERE id = ?
                AND seller_id = ?
                AND status = "archived"'
            );

            $deleteListing->execute([$listingId, $userId]);

            if ($deleteListing->rowCount() !== 1) {
                throw new RuntimeException('Listing gagal dipadam.');
            }

            $this->db->commit();

            // Padam fail gambar selepas database berjaya dikemas kini.
            foreach ($images as $imagePath) {
                $imagePath = (string) $imagePath;

                // Hanya padam gambar tempatan dalam folder uploads/listings.
                if (
                    str_starts_with($imagePath, 'assets/uploads/listings/') &&
                    !str_contains($imagePath, '..')
                ) {
                    $fullPath = BASE_PATH . '/public/' . $imagePath;

                    if (is_file($fullPath)) {
                        $deletedFiles[] = $fullPath;
                    }
                }
            }

            foreach ($deletedFiles as $filePath) {
                if (!unlink($filePath)) {
                    error_log('Unable to delete listing image: ' . $filePath);
                }
            }

            $_SESSION['flash_success'] =
                'Listing dan gambar berkaitan berjaya dipadam.';

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log('Listing deletion failed: ' . $e->getMessage());

            $_SESSION['flash_error'] =
                'Listing tidak berjaya dipadam. Sila cuba lagi.';
        }

        header('Location: /unihub-php/my-listings');
        exit;
    }

    private function uuid(): string
    {
        $data = random_bytes(16);

        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}

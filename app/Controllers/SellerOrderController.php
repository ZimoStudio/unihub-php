
<?php

class SellerOrderController
{
    private PDO $db;

    private const MAX_PROOF_SIZE = 5 * 1024 * 1024;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    private function requireLogin(): string
    {
        if (empty($_SESSION['auth']['user']['id'])) {
            header('Location: /unihub-php/login');
            exit;
        }

        return $_SESSION['auth']['user']['id'];
    }

    public function index(): void
    {
        $sellerId = $this->requireLogin();

        $stmt = $this->db->prepare("
            SELECT
                o.*,
                COALESCE(p.full_name, u.email) AS buyer_name,
                p.username AS buyer_username,
                p.avatar_url AS buyer_avatar
            FROM cod_orders o
            INNER JOIN users u ON u.id = o.buyer_id
            LEFT JOIN profiles p ON p.user_id = u.id
            WHERE o.seller_id = ?
            ORDER BY o.created_at DESC
        ");

        $stmt->execute([$sellerId]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($orders) {
            $ids = array_column($orders, 'id');
            $marks = implode(',', array_fill(0, count($ids), '?'));

            $stmt = $this->db->prepare("
                SELECT oi.*, li.image_path
                FROM cod_order_items oi
                LEFT JOIN (
                    SELECT listing_id, MIN(sort_order) AS first_order
                    FROM listing_images
                    GROUP BY listing_id
                ) fi ON fi.listing_id = oi.listing_id
                LEFT JOIN listing_images li
                    ON li.listing_id = fi.listing_id
                    AND li.sort_order = fi.first_order
                WHERE oi.order_id IN ($marks)
                ORDER BY oi.id ASC
            ");

            $stmt->execute($ids);

            $itemsByOrder = [];

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
                $itemsByOrder[$item['order_id']][] = $item;
            }

            $proofStmt = $this->db->prepare("
                SELECT *
                FROM cod_order_proofs
                WHERE order_id IN ($marks)
                ORDER BY created_at ASC
            ");

            $proofStmt->execute($ids);

            $proofsByOrder = [];

            foreach ($proofStmt->fetchAll(PDO::FETCH_ASSOC) as $proof) {
                $proofsByOrder[$proof['order_id']][] = $proof;
            }

            foreach ($orders as &$order) {
                $order['items'] = $itemsByOrder[$order['id']] ?? [];
                $order['proofs'] = $proofsByOrder[$order['id']] ?? [];
            }

            unset($order);
        }

        view('seller-orders/index', [
            'orders' => $orders
        ]);
    }

    public function respond(string $orderId): void
    {
        verify_csrf();

        $sellerId = $this->requireLogin();
        $action = $_POST['action'] ?? '';

        if (!in_array($action, ['accept', 'reject'], true)) {
            $_SESSION['flash_error'] = 'Tindakan tidak sah.';
            header('Location: /unihub-php/seller-orders');
            exit;
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                SELECT id, buyer_id, status
                FROM cod_orders
                WHERE id = ? AND seller_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$orderId, $sellerId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order || $order['status'] !== 'pending') {
                throw new RuntimeException('Pesanan telah diproses.');
            }

            $newStatus = $action === 'accept' ? 'accepted' : 'rejected';

            if ($action === 'reject') {
                $itemsStmt = $this->db->prepare("
                    SELECT listing_id, quantity
                    FROM cod_order_items
                    WHERE order_id = ?
                    AND listing_id IS NOT NULL
                    FOR UPDATE
                ");

                $itemsStmt->execute([$orderId]);

                $releaseStmt = $this->db->prepare("
                    UPDATE listings
                    SET reserved_quantity = reserved_quantity - ?
                    WHERE id = ?
                    AND reserved_quantity >= ?
                ");

                foreach ($itemsStmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
                    $qty = (int) $item['quantity'];

                    $releaseStmt->execute([
                        $qty,
                        $item['listing_id'],
                        $qty
                    ]);

                    if ($releaseStmt->rowCount() !== 1) {
                        throw new RuntimeException('Gagal melepaskan stok.');
                    }
                }
            }

            $update = $this->db->prepare("
                UPDATE cod_orders
                SET
                    status = ?,
                    seller_responded_at = NOW(),
                    accepted_at = CASE WHEN ? = 'accepted' THEN NOW()
                        ELSE accepted_at END,
                    rejected_at = CASE WHEN ? = 'rejected' THEN NOW()
                        ELSE rejected_at END
                WHERE id = ? AND seller_id = ? AND status = 'pending'
            ");

            $update->execute([
                $newStatus,
                $newStatus,
                $newStatus,
                $orderId,
                $sellerId
            ]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException('Gagal mengemaskini pesanan.');
            }

            $log = $this->db->prepare("
                INSERT INTO cod_order_status_logs
                    (order_id, actor_id, old_status, new_status, note)
                VALUES (?, ?, 'pending', ?, ?)
            ");

            $log->execute([
                $orderId,
                $sellerId,
                $newStatus,
                $action === 'accept'
                    ? 'Seller accepted the COD order.'
                    : 'Seller rejected the COD order. Reserved stock released.'
            ]);

            // NOTIFY BUYER
            $notificationService = new NotificationService($this->db);

            if ($action === 'accept') {
                $notificationService->create(
                    $order['buyer_id'],
                    'cod_order_accepted',
                    'COD order accepted',
                    'The seller has accepted your COD order. You can check the order for further details.',
                    $sellerId,
                    '/unihub-php/orders',
                    $orderId
                );
            } else {
                $notificationService->create(
                    $order['buyer_id'],
                    'cod_order_rejected',
                    'COD order rejected',
                    'The seller has rejected your COD order. The reserved product stock has been released.',
                    $sellerId,
                    '/unihub-php/orders',
                    $orderId
                );
            }

            $this->db->commit();

            $_SESSION['flash_success'] = $action === 'accept'
                ? 'Pesanan berjaya diterima.'
                : 'Pesanan telah ditolak.';

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log('Seller COD response: ' . $e->getMessage());
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: /unihub-php/seller-orders');
        exit;
    }

    public function handover(string $orderId): void
    {
        verify_csrf();

        $sellerId = $this->requireLogin();

        $stmt = $this->db->prepare("
            SELECT id
            FROM cod_orders
            WHERE id = ?
            AND seller_id = ?
            AND status = 'accepted'
            LIMIT 1
        ");

        $stmt->execute([$orderId, $sellerId]);

        if (!$stmt->fetch()) {
            $_SESSION['flash_error'] = 'Pesanan tidak boleh diserahkan sekarang.';
            header('Location: /unihub-php/seller-orders');
            exit;
        }

        $upload = $this->validateProofUpload();

        if (!$upload['valid']) {
            $_SESSION['flash_error'] = $upload['message'];
            header('Location: /unihub-php/seller-orders');
            exit;
        }

        $directory = BASE_PATH . '/public/assets/uploads/orders';

        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            $_SESSION['flash_error'] = 'Folder bukti pesanan tidak tersedia.';
            header('Location: /unihub-php/seller-orders');
            exit;
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $upload['extension'];
        $destination = $directory . '/' . $filename;
        $relativePath = 'assets/uploads/orders/' . $filename;

        try {
            $this->db->beginTransaction();

            $lock = $this->db->prepare("
                SELECT id, buyer_id, status
                FROM cod_orders
                WHERE id = ? AND seller_id = ?
                FOR UPDATE
            ");

            $lock->execute([$orderId, $sellerId]);
            $order = $lock->fetch(PDO::FETCH_ASSOC);

            if (!$order || $order['status'] !== 'accepted') {
                throw new RuntimeException('Status pesanan telah berubah.');
            }

            if (!move_uploaded_file($upload['tmp_name'], $destination)) {
                throw new RuntimeException('Gagal menyimpan gambar bukti.');
            }

            $proof = $this->db->prepare("
                INSERT INTO cod_order_proofs
                    (order_id, uploaded_by, proof_type, image_path, description)
                VALUES (?, ?, 'seller_handover', ?, ?)
            ");

            $proof->execute([
                $orderId,
                $sellerId,
                $relativePath,
                trim((string) ($_POST['description'] ?? ''))
            ]);

            $update = $this->db->prepare("
                UPDATE cod_orders
                SET status = 'needs_review'
                WHERE id = ? AND seller_id = ? AND status = 'accepted'
            ");

            $update->execute([$orderId, $sellerId]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException('Gagal mengemaskini status pesanan.');
            }

            $log = $this->db->prepare("
                INSERT INTO cod_order_status_logs
                    (order_id, actor_id, old_status, new_status, note)
                VALUES (?, ?, 'accepted', 'needs_review', ?)
            ");

            $log->execute([
                $orderId,
                $sellerId,
                'Seller uploaded handover proof. Awaiting buyer confirmation.'
            ]);

            // NOTIFY BUYER
            $notificationService = new NotificationService($this->db);

            $notificationService->create(
                $order['buyer_id'],
                'cod_handover_submitted',
                'Order handover proof submitted',
                'The seller has submitted proof of handover. Please review the proof and confirm receipt when appropriate.',
                $sellerId,
                '/unihub-php/orders',
                $orderId
            );

            $this->db->commit();

            $_SESSION['flash_success'] = 'Bukti serahan berjaya dihantar. Menunggu pengesahan buyer.';

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            if (is_file($destination)) {
                unlink($destination);
            }

            error_log('COD handover error: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Bukti serahan tidak berjaya dihantar.';
        }

        header('Location: /unihub-php/seller-orders');
        exit;
    }

    private function validateProofUpload(): array
    {
        $file = $_FILES['proof_image'] ?? null;

        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return [
                'valid' => false,
                'message' => 'Sila pilih gambar bukti serahan.'
            ];
        }

        if (
            !is_uploaded_file($file['tmp_name']) ||
            (int) $file['size'] > self::MAX_PROOF_SIZE
        ) {
            return [
                'valid' => false,
                'message' => 'Gambar mestilah tidak melebihi 5MB.'
            ];
        }

        $types = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);

        if (!isset($types[$mime])) {
            return [
                'valid' => false,
                'message' => 'Format gambar hanya JPG, PNG atau WEBP.'
            ];
        }

        return [
            'valid' => true,
            'tmp_name' => $file['tmp_name'],
            'extension' => $types[$mime]
        ];
    }
}
?>

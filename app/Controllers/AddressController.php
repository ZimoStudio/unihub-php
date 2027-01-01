
<?php

final class AddressController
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
        $userId = $this->requireLogin();

        $stmt = $this->db->prepare("
            SELECT *
            FROM user_addresses
            WHERE user_id = ?
            ORDER BY is_default DESC, created_at DESC
        ");

        $stmt->execute([$userId]);

        view('addresses/index', [
            'pageTitle' => 'Alamat Saya | UniHub',
            'currentPage' => 'profile',
            'addresses' => $stmt->fetchAll(PDO::FETCH_ASSOC),
        ]);
    }

    public function store(): void
    {
        verify_csrf();
        $userId = $this->requireLogin();

        $data = $this->validateInput();

        if ($data === null) {
            header('Location: ' . self::BASE_URL . '/addresses');
            exit;
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM user_addresses
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);

            $isFirst = (int) $stmt->fetchColumn() === 0;
            $isDefault = $isFirst || isset($_POST['is_default']);

            if ($isDefault) {
                $stmt = $this->db->prepare("
                    UPDATE user_addresses
                    SET is_default = 0
                    WHERE user_id = ?
                ");
                $stmt->execute([$userId]);
            }

            $stmt = $this->db->prepare("
                INSERT INTO user_addresses (
                    user_id,
                    label,
                    recipient_name,
                    phone,
                    address_line,
                    postcode,
                    city,
                    state,
                    is_default
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $userId,
                $data['label'],
                $data['recipient_name'],
                $data['phone'],
                $data['address_line'],
                $data['postcode'],
                $data['city'],
                $data['state'],
                $isDefault ? 1 : 0,
            ]);

            $this->db->commit();

            $_SESSION['flash_success'] = 'Alamat berjaya ditambah.';

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log('Address store error: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Tidak berjaya menyimpan alamat.';
        }

        header('Location: ' . self::BASE_URL . '/addresses');
        exit;
    }

    public function update(string $id): void
    {
        verify_csrf();
        $userId = $this->requireLogin();

        $data = $this->validateInput();

        if ($data === null) {
            header('Location: ' . self::BASE_URL . '/addresses');
            exit;
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                SELECT id
                FROM user_addresses
                WHERE id = ? AND user_id = ?
                FOR UPDATE
            ");
            $stmt->execute([$id, $userId]);

            if (!$stmt->fetchColumn()) {
                $this->db->rollBack();
                $_SESSION['flash_error'] = 'Alamat tidak dijumpai.';
                header('Location: ' . self::BASE_URL . '/addresses');
                exit;
            }

            $isDefault = isset($_POST['is_default']);

            if ($isDefault) {
                $stmt = $this->db->prepare("
                    UPDATE user_addresses
                    SET is_default = 0
                    WHERE user_id = ?
                ");
                $stmt->execute([$userId]);
            }

            $stmt = $this->db->prepare("
                UPDATE user_addresses
                SET
                    label = ?,
                    recipient_name = ?,
                    phone = ?,
                    address_line = ?,
                    postcode = ?,
                    city = ?,
                    state = ?,
                    is_default = ?
                WHERE id = ? AND user_id = ?
            ");

            $stmt->execute([
                $data['label'],
                $data['recipient_name'],
                $data['phone'],
                $data['address_line'],
                $data['postcode'],
                $data['city'],
                $data['state'],
                $isDefault ? 1 : 0,
                $id,
                $userId,
            ]);

            $this->db->commit();

            $_SESSION['flash_success'] = 'Alamat berjaya dikemas kini.';

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log('Address update error: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Tidak berjaya mengemas kini alamat.';
        }

        header('Location: ' . self::BASE_URL . '/addresses');
        exit;
    }

    public function delete(string $id): void
    {
        verify_csrf();
        $userId = $this->requireLogin();

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                DELETE FROM user_addresses
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$id, $userId]);

            $this->db->commit();

            $_SESSION['flash_success'] = $stmt->rowCount() > 0
                ? 'Alamat berjaya dipadam.'
                : 'Alamat tidak dijumpai.';

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log('Address delete error: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Tidak berjaya memadam alamat.';
        }

        header('Location: ' . self::BASE_URL . '/addresses');
        exit;
    }

    private function validateInput(): ?array
    {
        $fields = [
            'label' => trim($_POST['label'] ?? 'Rumah'),
            'recipient_name' => trim($_POST['recipient_name'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'address_line' => trim($_POST['address_line'] ?? ''),
            'postcode' => trim($_POST['postcode'] ?? ''),
            'city' => trim($_POST['city'] ?? ''),
            'state' => trim($_POST['state'] ?? ''),
        ];

        foreach ($fields as $value) {
            if ($value === '') {
                $_SESSION['flash_error'] = 'Sila lengkapkan semua maklumat alamat.';
                return null;
            }
        }

        if (
            mb_strlen($fields['recipient_name']) > 150 ||
            mb_strlen($fields['label']) > 50 ||
            mb_strlen($fields['phone']) > 30 ||
            mb_strlen($fields['postcode']) > 10 ||
            mb_strlen($fields['city']) > 100 ||
            mb_strlen($fields['state']) > 100
        ) {
            $_SESSION['flash_error'] = 'Ada maklumat yang terlalu panjang.';
            return null;
        }

        return $fields;
    }
}

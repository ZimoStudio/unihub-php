
<?php

final class MySqlAuthService
{
    private PDO $db;
    private string $appKey;

    public function __construct()
    {
        $this->db = Database::connection();
        $this->appKey = env('APP_KEY', '');

        if (strlen($this->appKey) < 32) {
            throw new RuntimeException(
                'APP_KEY belum dikonfigurasi dengan betul.'
            );
        }
    }

    private function generateUuid(): string
    {
        $data = random_bytes(16);

        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    private function hashOtp(string $userId, string $code): string
    {
        return hash_hmac(
            'sha256',
            $userId . ':' . $code,
            $this->appKey
        );
    }

    private function createEmailOtp(string $userId, string $email): string
    {
        $stmt = $this->db->prepare(
            'SELECT created_at
             FROM email_otps
             WHERE user_id = ?
             ORDER BY id DESC
             LIMIT 1'
        );

        $stmt->execute([$userId]);
        $latest = $stmt->fetch();

        if ($latest) {
            $lastSent = strtotime($latest['created_at']);

            if (time() - $lastSent < 60) {
                throw new RuntimeException(
                    'Sila tunggu 60 saat sebelum meminta OTP baharu.'
                );
            }
        }

        $stmt = $this->db->prepare(
            'SELECT COUNT(*)
             FROM email_otps
             WHERE user_id = ?
             AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)'
        );

        $stmt->execute([$userId]);

        if ((int) $stmt->fetchColumn() >= 5) {
            throw new RuntimeException(
                'Had permintaan OTP telah dicapai. Cuba lagi kemudian.'
            );
        }

        // Tamatkan OTP terdahulu.
        $stmt = $this->db->prepare(
            'UPDATE email_otps
             SET expires_at = NOW()
             WHERE user_id = ?
             AND verified_at IS NULL'
        );

        $stmt->execute([$userId]);

        $code = str_pad(
            (string) random_int(0, 999999),
            6,
            '0',
            STR_PAD_LEFT
        );

        $stmt = $this->db->prepare(
            'INSERT INTO email_otps
             (user_id, email, code_hash, expires_at)
             VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))'
        );

        $stmt->execute([
            $userId,
            $email,
            $this->hashOtp($userId, $code)
        ]);

        return $code;
    }

    public function register(
        string $email,
        string $password,
        string $fullName
    ): array {
        $email = strtolower(trim($email));
        $fullName = trim($fullName);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Alamat email tidak sah.');
        }

        if (strlen($password) < 8 || strlen($password) > 72) {
            throw new InvalidArgumentException(
                'Password mestilah antara 8 hingga 72 aksara.'
            );
        }

        if ($fullName === '' || mb_strlen($fullName) > 150) {
            throw new InvalidArgumentException(
                'Nama penuh diperlukan.'
            );
        }

        $userId = $this->generateUuid();

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO users (id, email, password_hash)
                 VALUES (?, ?, ?)'
            );

            $stmt->execute([
                $userId,
                $email,
                password_hash($password, PASSWORD_DEFAULT)
            ]);

            $stmt = $this->db->prepare(
                'INSERT INTO profiles (id, user_id, full_name)
                 VALUES (?, ?, ?)'
            );

            $stmt->execute([
                $this->generateUuid(),
                $userId,
                $fullName
            ]);

            $otp = $this->createEmailOtp($userId, $email);

            $this->db->commit();

            return [
                'user_id' => $userId,
                'email' => $email,
                'otp' => $otp
            ];

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            if ($e instanceof PDOException && $e->getCode() === '23000') {
                throw new RuntimeException(
                    'Email ini telah didaftarkan.'
                );
            }

            throw $e;
        }
    }

    public function verifyEmailOtp(string $email, string $code): bool
    {
        $email = strtolower(trim($email));

        if (!preg_match('/^\d{6}$/', $code)) {
            throw new InvalidArgumentException(
                'Kod OTP mestilah 6 digit.'
            );
        }

        $stmt = $this->db->prepare(
            'SELECT u.id, u.email_verified_at,
                    o.id AS otp_id, o.code_hash,
                    o.expires_at, o.attempts, o.verified_at
             FROM users u
             INNER JOIN email_otps o ON o.user_id = u.id
             WHERE u.email = ?
             ORDER BY o.id DESC
             LIMIT 1'
        );

        $stmt->execute([$email]);
        $record = $stmt->fetch();

        if (!$record) {
            throw new RuntimeException('Rekod OTP tidak dijumpai.');
        }

        if ($record['email_verified_at'] !== null) {
            return true;
        }

        if ($record['verified_at'] !== null) {
            throw new RuntimeException('OTP ini telah digunakan.');
        }

        if (strtotime($record['expires_at']) < time()) {
            throw new RuntimeException('OTP telah tamat tempoh.');
        }

        if ((int) $record['attempts'] >= 5) {
            throw new RuntimeException(
                'Had percubaan OTP telah dicapai.'
            );
        }

        $expectedHash = $this->hashOtp($record['id'], $code);

        if (!hash_equals($record['code_hash'], $expectedHash)) {
            $stmt = $this->db->prepare(
                'UPDATE email_otps
                 SET attempts = attempts + 1
                 WHERE id = ?'
            );

            $stmt->execute([$record['otp_id']]);

            throw new RuntimeException('Kod OTP tidak tepat.');
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                'UPDATE email_otps
                 SET verified_at = NOW()
                 WHERE id = ?'
            );

            $stmt->execute([$record['otp_id']]);

            $stmt = $this->db->prepare(
                'UPDATE users
                 SET email_verified_at = NOW()
                 WHERE id = ?'
            );

            $stmt->execute([$record['id']]);

            $this->db->commit();

            return true;

        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function login(string $email, string $password): array
    {
        $email = strtolower(trim($email));

        $stmt = $this->db->prepare(
            'SELECT u.id, u.email, u.password_hash,
                    u.role, u.status, u.email_verified_at,
                    p.full_name
             FROM users u
             LEFT JOIN profiles p ON p.user_id = u.id
             WHERE u.email = ?
             LIMIT 1'
        );

        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            throw new RuntimeException(
                'Email atau password tidak tepat.'
            );
        }

        if ($user['email_verified_at'] === null) {
            throw new RuntimeException(
                'Sila sahkan email anda sebelum log masuk.'
            );
        }

        if (in_array($user['status'], ['blocked', 'deleted'], true)) {
            throw new RuntimeException(
                'Akaun anda tidak dibenarkan untuk log masuk.'
            );
        }

        $stmt = $this->db->prepare(
            'UPDATE users SET last_login_at = NOW() WHERE id = ?'
        );

        $stmt->execute([$user['id']]);

        unset($user['password_hash']);

        return $user;
    }

    public function resendVerificationOtp(string $email): array
    {
        $email = strtolower(trim($email));

        $stmt = $this->db->prepare(
            'SELECT u.id, u.email, u.email_verified_at,
                    p.full_name
            FROM users u
            LEFT JOIN profiles p ON p.user_id = u.id
            WHERE u.email = ?
            LIMIT 1'
        );

        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            throw new RuntimeException(
                'Akaun tidak dijumpai.'
            );
        }

        if ($user['email_verified_at'] !== null) {
            throw new RuntimeException(
                'Email ini telah disahkan.'
            );
        }

        $code = $this->createEmailOtp(
            $user['id'],
            $user['email']
        );

        return [
            'otp' => $code,
            'full_name' => $user['full_name'] ?? 'UniHub User',
            'email' => $user['email'],
        ];
    }


    /**
     * Hantar OTP untuk reset password.
     */
    public function requestPasswordResetOtp(string $email): ?array
    {
        $email = strtolower(trim($email));

        $stmt = $this->db->prepare(
            'SELECT u.id, u.email, u.email_verified_at, u.status,
                    p.full_name
            FROM users u
            LEFT JOIN profiles p ON p.user_id = u.id
            WHERE u.email = ?
            LIMIT 1'
        );

        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Jangan dedahkan sama ada email wujud atau tidak.
        if (!$user || $user['email_verified_at'] === null) {
            return null;
        }

        if (in_array($user['status'], ['blocked', 'deleted'], true)) {
            return null;
        }

        // Had permintaan OTP: 1 minit cooldown.
        $cooldown = $this->db->prepare(
            'SELECT created_at
            FROM password_resets
            WHERE user_id = ?
            ORDER BY created_at DESC
            LIMIT 1'
        );

        $cooldown->execute([$user['id']]);
        $latest = $cooldown->fetch();

        if (
            $latest &&
            strtotime($latest['created_at']) > time() - 60
        ) {
            throw new RuntimeException(
                'Sila tunggu 60 saat sebelum meminta OTP baharu.'
            );
        }

        // Maksimum 5 permintaan dalam tempoh sejam.
        $limit = $this->db->prepare(
            'SELECT COUNT(*)
            FROM password_resets
            WHERE user_id = ?
            AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)'
        );

        $limit->execute([$user['id']]);

        if ((int) $limit->fetchColumn() >= 5) {
            throw new RuntimeException(
                'Had permintaan OTP telah dicapai. Cuba lagi selepas sejam.'
            );
        }

        $code = str_pad(
            (string) random_int(0, 999999),
            6,
            '0',
            STR_PAD_LEFT
        );

        $codeHash = $this->hashOtp($user['id'], $code);

        $insert = $this->db->prepare(
            'INSERT INTO password_resets
                (user_id, code_hash, expires_at)
            VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))'
        );

        $insert->execute([
            $user['id'],
            $codeHash,
        ]);

        return [
            'user_id' => $user['id'],
            'email' => $user['email'],
            'full_name' => $user['full_name'] ?? 'UniHub User',
            'otp' => $code,
        ];
    }

    /**
     * Sahkan OTP reset password.
     */
    public function verifyPasswordResetOtp(
        string $email,
        string $code
    ): ?string {
        $email = strtolower(trim($email));
        $code = trim($code);

        if (!preg_match('/^\d{6}$/', $code)) {
            throw new RuntimeException('OTP mesti mengandungi 6 digit.');
        }

        $stmt = $this->db->prepare(
            'SELECT pr.id AS reset_id,
                    pr.user_id,
                    pr.code_hash,
                    pr.expires_at,
                    pr.attempts,
                    pr.used_at
            FROM password_resets pr
            INNER JOIN users u ON u.id = pr.user_id
            WHERE u.email = ?
            ORDER BY pr.created_at DESC
            LIMIT 1'
        );

        $stmt->execute([$email]);
        $reset = $stmt->fetch();

        if (!$reset || $reset['used_at'] !== null) {
            throw new RuntimeException('OTP tidak sah atau telah digunakan.');
        }

        if (strtotime($reset['expires_at']) < time()) {
            throw new RuntimeException('OTP telah tamat tempoh. Sila minta OTP baharu.');
        }

        if ((int) $reset['attempts'] >= 5) {
            throw new RuntimeException('Terlalu banyak percubaan. Sila minta OTP baharu.');
        }

        $expectedHash = $this->hashOtp($reset['user_id'], $code);

        if (!hash_equals($reset['code_hash'], $expectedHash)) {
            $update = $this->db->prepare(
                'UPDATE password_resets
                SET attempts = attempts + 1
                WHERE id = ?'
            );

            $update->execute([$reset['reset_id']]);

            throw new RuntimeException('Kod OTP yang dimasukkan tidak tepat.');
        }

        return $reset['user_id'];
    }

    /**
     * Tetapkan password baharu selepas OTP disahkan.
     */
    public function completePasswordReset(
        string $userId,
        string $code,
        string $newPassword
    ): void {
        if (strlen($newPassword) < 8 || strlen($newPassword) > 72) {
            throw new RuntimeException(
                'Password mesti mengandungi antara 8 hingga 72 aksara.'
            );
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                'SELECT id, code_hash, expires_at, attempts, used_at
                FROM password_resets
                WHERE user_id = ?
                ORDER BY created_at DESC
                LIMIT 1
                FOR UPDATE'
            );

            $stmt->execute([$userId]);
            $reset = $stmt->fetch();

            if (
                !$reset ||
                $reset['used_at'] !== null ||
                strtotime($reset['expires_at']) < time() ||
                (int) $reset['attempts'] >= 5
            ) {
                throw new RuntimeException(
                    'Sesi reset password tidak sah atau telah tamat.'
                );
            }

            $expectedHash = $this->hashOtp($userId, $code);

            if (!hash_equals($reset['code_hash'], $expectedHash)) {
                $update = $this->db->prepare(
                    'UPDATE password_resets
                    SET attempts = attempts + 1
                    WHERE id = ?'
                );

                $update->execute([$reset['id']]);

                throw new RuntimeException('Pengesahan OTP gagal.');
            }

            $passwordHash = password_hash(
                $newPassword,
                PASSWORD_DEFAULT
            );

            $updateUser = $this->db->prepare(
                'UPDATE users
                SET password_hash = ?
                WHERE id = ?'
            );

            $updateUser->execute([
                $passwordHash,
                $userId,
            ]);

            $markUsed = $this->db->prepare(
                'UPDATE password_resets
                SET used_at = NOW()
                WHERE id = ?'
            );

            $markUsed->execute([$reset['id']]);

            $this->db->commit();

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

}

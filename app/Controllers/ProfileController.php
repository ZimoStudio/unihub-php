
<?php

final class ProfileController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    private function requireAuth(): string
    {
        $userId = $_SESSION['auth']['user']['id'] ?? null;

        if (!is_string($userId) || $userId === '') {
            $_SESSION['flash_error'] =
                'Sila log masuk untuk melihat profil anda.';

            header('Location: /unihub-php/login');
            exit;
        }

        return $userId;
    }

    public function index(): void
    {
        $userId = $this->requireAuth();

        $stmt = $this->db->prepare(
            'SELECT
                u.id,
                u.email,
                u.role,
                u.status,
                u.email_verified_at,
                p.full_name,
                p.username,
                p.phone,
                p.about_me,
                p.avatar_url,
                p.student_email,
                p.university,
                p.is_student_verified
             FROM users u
             INNER JOIN profiles p ON p.user_id = u.id
             WHERE u.id = ?
             LIMIT 1'
        );

        $stmt->execute([$userId]);

        $profile = $stmt->fetch();

        if (!$profile) {
            http_response_code(404);

            view('errors/404', [
                'pageTitle' => 'Account tidak dijumpai',
            ]);

            return;
        }

        view('profile/index', [
            'pageTitle' => 'Account',
            'profile' => $profile,
        ]);
    }

    public function update(): void
    {
        verify_csrf();

        $userId = $this->requireAuth();

        $fullName = trim(
            (string) ($_POST['full_name'] ?? '')
        );

        $username = trim(
            (string) ($_POST['username'] ?? '')
        );

        $phone = trim(
            (string) ($_POST['phone'] ?? '')
        );

        if (
            mb_strlen($fullName) < 2 ||
            mb_strlen($fullName) > 80
        ) {
            $_SESSION['flash_error'] =
                'Nama mestilah antara 2 hingga 80 aksara.';

            header('Location: /unihub-php/profile');
            exit;
        }

        if (
            $username !== '' &&
            (
                mb_strlen($username) > 50 ||
                !preg_match('/^[a-zA-Z0-9_]+$/', $username)
            )
        ) {
            $_SESSION['flash_error'] =
                'Username hanya boleh mengandungi huruf, nombor dan underscore.';

            header('Location: /unihub-php/profile');
            exit;
        }

        if (mb_strlen($phone) > 30) {
            $_SESSION['flash_error'] =
                'Nombor telefon terlalu panjang.';

            header('Location: /unihub-php/profile');
            exit;
        }

        try {
            $stmt = $this->db->prepare(
                'UPDATE profiles
                SET full_name = ?,
                    username = ?,
                    phone = ?,
                    about_me = ?
                WHERE user_id = ?'
            );

            $stmt->execute([
                $fullName,
                $username !== '' ? $username : null,
                $phone !== '' ? $phone : null,
                $aboutMe !== '' ? $aboutMe : null,
                $userId,
            ]);

            $_SESSION['auth']['user']['full_name'] = $fullName;
            $_SESSION['auth']['user']['username'] =
                $username !== '' ? $username : null;

            $_SESSION['flash_success'] =
                'Profil berjaya dikemas kini.';

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $_SESSION['flash_error'] =
                    'Username tersebut sudah digunakan.';
            } else {
                error_log('Profile update failed: ' . $e->getMessage());

                $_SESSION['flash_error'] =
                    'Profil tidak berjaya dikemas kini.';
            }
        }

        header('Location: /unihub-php/profile');
        exit;
    }
}


<?php

final class AuthController
{
    public function __construct(
        private MySqlAuthService $auth,
        private EmailService $emailService
    ) {}

    public function loginForm(): void
    {
        view('auth/login', [
            'pageTitle' => 'Log masuk',
        ]);
    }

    public function registerForm(): void
    {
        view('auth/register', [
            'pageTitle' => 'Daftar akaun',
        ]);
    }

    public function register(): void
    {
        verify_csrf();

        $fullName = trim(
            (string) ($_POST['full_name'] ?? '')
        );

        $email = strtolower(trim(
            (string) ($_POST['email'] ?? '')
        ));

        $password = (string) ($_POST['password'] ?? '');

        $confirmPassword = (string) (
            $_POST['confirm_password'] ?? ''
        );

        if (
            mb_strlen($fullName) < 2 ||
            mb_strlen($fullName) > 80
        ) {
            $_SESSION['flash_error'] =
                'Nama penuh mestilah antara 2 hingga 80 aksara.';

            header('Location: /unihub-php/register');
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash_error'] =
                'Sila masukkan alamat emel yang sah.';

            header('Location: /unihub-php/register');
            exit;
        }

        if (strlen($password) < 8 || strlen($password) > 72) {
            $_SESSION['flash_error'] =
                'Kata laluan mestilah antara 8 hingga 72 aksara.';

            header('Location: /unihub-php/register');
            exit;
        }

        if ($password !== $confirmPassword) {
            $_SESSION['flash_error'] =
                'Pengesahan kata laluan tidak sepadan.';

            header('Location: /unihub-php/register');
            exit;
        }

        try {
            $result = $this->auth->register(
                $email,
                $password,
                $fullName
            );

            // Simpan sesi verification sebelum menghantar email.
            $_SESSION['pending_verification_email'] = $email;
            $_SESSION['signup_otp_last_sent_at'] = time();

            $this->emailService->sendVerificationOtp(
                $email,
                $result['otp'],
                $fullName
            );

            $_SESSION['flash_success'] =
                'Pendaftaran berjaya. Kod pengesahan telah dihantar ke email anda.';

            header(
                'Location: /unihub-php/verify-email'
            );
            exit;

        } catch (Throwable $e) {
            $_SESSION['flash_error'] =
                env('APP_DEBUG', 'true') === 'true'
                    ? $e->getMessage()
                    : 'Pendaftaran tidak berjaya. Sila cuba lagi.';

            header('Location: /unihub-php/register');
            exit;
        }
    }

    public function verifyEmailForm(): void
    {
        $email = $_SESSION['pending_verification_email'] ?? null;

        if (
            !is_string($email) ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $_SESSION['flash_error'] =
                'Sesi pengesahan tidak dijumpai. Sila daftar semula.';

            header('Location: /unihub-php/register');
            exit;
        }

        view('auth/verify-email', [
            'pageTitle' => 'Sahkan emel',
            'email' => $email,
        ]);
    }

    public function verifyEmail(): void
    {
        verify_csrf();

        $email = $_SESSION['pending_verification_email'] ?? null;
        $code = trim((string) ($_POST['token'] ?? ''));

        if (
            !is_string($email) ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $_SESSION['flash_error'] =
                'Sesi pengesahan tamat. Sila daftar semula.';

            header('Location: /unihub-php/register');
            exit;
        }

        if (!preg_match('/^\d{6}$/', $code)) {
            $_SESSION['flash_error'] =
                'Sila masukkan kod pengesahan 6 digit yang sah.';

            header('Location: /unihub-php/verify-email');
            exit;
        }

        try {
            $this->auth->verifyEmailOtp($email, $code);

            unset(
                $_SESSION['pending_verification_email'],
                $_SESSION['signup_otp_last_sent_at']
            );

            $_SESSION['flash_success'] =
                'Email berjaya disahkan. Anda kini boleh log masuk.';

            header('Location: /unihub-php/login');
            exit;

        } catch (Throwable $e) {
            $_SESSION['flash_error'] =
                env('APP_DEBUG', 'true') === 'true'
                    ? $e->getMessage()
                    : 'Kod pengesahan tidak sah atau telah tamat tempoh.';

            header('Location: /unihub-php/verify-email');
            exit;
        }
    }

    public function resendVerification(): void
    {
        verify_csrf();

        $email = $_SESSION['pending_verification_email'] ?? null;

        if (
            !is_string($email) ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $_SESSION['flash_error'] =
                'Sesi pengesahan tamat. Sila daftar semula.';

            header('Location: /unihub-php/register');
            exit;
        }

        try {
            $result = $this->auth->resendVerificationOtp($email);

            // Cooldown bermula apabila OTP berjaya dijana.
            $_SESSION['signup_otp_last_sent_at'] = time();

            $this->emailService->sendVerificationOtp(
                $result['email'],
                $result['otp'],
                $result['full_name']
            );

            $_SESSION['flash_success'] =
                'Kod pengesahan baharu telah dihantar.';

        } catch (Throwable $e) {
            $_SESSION['flash_error'] =
                env('APP_DEBUG', 'true') === 'true'
                    ? $e->getMessage()
                    : 'Tidak dapat menghantar kod pengesahan.';

        }

        header('Location: /unihub-php/verify-email');
        exit;
    }

    public function forgotPasswordForm(): void
    {
        if (!empty($_SESSION['auth']['user']['id'])) {
            header('Location: /unihub-php/marketplace');
            exit;
        }

        view('auth/forgot-password', [
            'pageTitle' => 'Forgot Password',
        ]);
    }

    public function requestPasswordReset(): void
    {
        verify_csrf();

        $email = strtolower(trim(
            (string) ($_POST['email'] ?? '')
        ));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash_error'] = 'Sila masukkan alamat email yang sah.';
            header('Location: /unihub-php/forgot-password');
            exit;
        }

        try {
            $result = $this->auth->requestPasswordResetOtp($email);

            if ($result !== null) {
                $this->emailService->sendPasswordResetOtp(
                    $result['email'],
                    $result['otp'],
                    $result['full_name']
                );
            }

            $_SESSION['pending_reset_email'] = $email;

            $_SESSION['flash_success'] =
                'Jika akaun yang disahkan wujud, kod reset password telah dihantar ke email anda.';

            header('Location: /unihub-php/verify-reset-otp');
            exit;

        } catch (Throwable $e) {
            $_SESSION['flash_error'] =
                env('APP_DEBUG', 'true') === 'true'
                    ? $e->getMessage()
                    : 'Permintaan tidak berjaya. Sila cuba lagi.';

            header('Location: /unihub-php/forgot-password');
            exit;
        }
    }

    public function verifyResetOtpForm(): void
    {
        $email = $_SESSION['pending_reset_email'] ?? null;

        if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash_error'] = 'Sesi reset password tidak dijumpai.';
            header('Location: /unihub-php/forgot-password');
            exit;
        }

        view('auth/verify-reset-otp', [
            'pageTitle' => 'Verify Reset Code',
            'email' => $email,
        ]);
    }

    public function verifyResetOtp(): void
    {
        verify_csrf();

        $email = $_SESSION['pending_reset_email'] ?? null;
        $code = trim((string) ($_POST['token'] ?? ''));

        if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash_error'] = 'Sesi reset password telah tamat.';
            header('Location: /unihub-php/forgot-password');
            exit;
        }

        if (!preg_match('/^\d{6}$/', $code)) {
            $_SESSION['flash_error'] = 'Sila masukkan OTP 6 digit yang sah.';
            header('Location: /unihub-php/verify-reset-otp');
            exit;
        }

        try {
            $userId = $this->auth->verifyPasswordResetOtp($email, $code);

            session_regenerate_id(true);

            // Simpan sementara dalam session server-side.
            // OTP akan disahkan semula apabila password disimpan.
            $_SESSION['password_reset_user_id'] = $userId;
            $_SESSION['password_reset_code'] = $code;
            $_SESSION['password_reset_verified_at'] = time();

            header('Location: /unihub-php/reset-password');
            exit;

        } catch (Throwable $e) {
            $_SESSION['flash_error'] =
                env('APP_DEBUG', 'true') === 'true'
                    ? $e->getMessage()
                    : 'OTP tidak sah atau telah tamat tempoh.';

            header('Location: /unihub-php/verify-reset-otp');
            exit;
        }
    }

    public function resetPasswordForm(): void
    {
        $userId = $_SESSION['password_reset_user_id'] ?? null;
        $verifiedAt = (int) ($_SESSION['password_reset_verified_at'] ?? 0);

        if (
            !is_string($userId) ||
            $userId === '' ||
            $verifiedAt < time() - 600
        ) {
            unset(
                $_SESSION['password_reset_user_id'],
                $_SESSION['password_reset_code'],
                $_SESSION['password_reset_verified_at']
            );

            $_SESSION['flash_error'] =
                'Sesi reset password telah tamat. Sila mulakan semula.';

            header('Location: /unihub-php/forgot-password');
            exit;
        }

        view('auth/reset-password', [
            'pageTitle' => 'Create New Password',
        ]);
    }

    public function resetPassword(): void
    {
        verify_csrf();

        $userId = $_SESSION['password_reset_user_id'] ?? null;
        $code = $_SESSION['password_reset_code'] ?? null;
        $verifiedAt = (int) ($_SESSION['password_reset_verified_at'] ?? 0);

        if (
            !is_string($userId) ||
            $userId === '' ||
            !is_string($code) ||
            $code === '' ||
            $verifiedAt < time() - 600
        ) {
            unset(
                $_SESSION['password_reset_user_id'],
                $_SESSION['password_reset_code'],
                $_SESSION['password_reset_verified_at'],
                $_SESSION['pending_reset_email']
            );

            $_SESSION['flash_error'] =
                'Sesi reset password telah tamat. Sila cuba semula.';

            header('Location: /unihub-php/forgot-password');
            exit;
        }

        $password = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if (strlen($password) < 8 || strlen($password) > 72) {
            $_SESSION['flash_error'] =
                'Password mestilah antara 8 hingga 72 aksara.';

            header('Location: /unihub-php/reset-password');
            exit;
        }

        if ($password !== $confirmPassword) {
            $_SESSION['flash_error'] =
                'Pengesahan password tidak sepadan.';

            header('Location: /unihub-php/reset-password');
            exit;
        }

        try {
            $this->auth->completePasswordReset(
                $userId,
                $code,
                $password
            );

            unset(
                $_SESSION['password_reset_user_id'],
                $_SESSION['password_reset_code'],
                $_SESSION['password_reset_verified_at'],
                $_SESSION['pending_reset_email']
            );

            $_SESSION['flash_success'] =
                'Password berjaya ditukar. Sila log masuk dengan password baharu.';

            header('Location: /unihub-php/login');
            exit;

        } catch (Throwable $e) {
            $_SESSION['flash_error'] =
                env('APP_DEBUG', 'true') === 'true'
                    ? $e->getMessage()
                    : 'Password tidak berjaya dikemas kini. Sila cuba lagi.';

            header('Location: /unihub-php/reset-password');
            exit;
        }
    }


    public function login(): void
    {
        verify_csrf();

        $email = strtolower(trim(
            (string) ($_POST['email'] ?? '')
        ));

        $password = (string) ($_POST['password'] ?? '');

        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            $password === ''
        ) {
            $_SESSION['flash_error'] =
                'Sila masukkan emel dan kata laluan yang sah.';

            header('Location: /unihub-php/login');
            exit;
        }

        try {
            $user = $this->auth->login(
                $email,
                $password
            );

            session_regenerate_id(true);

            $_SESSION['auth'] = [
                'user' => $user,
                'account_status' => $user['status'],
            ];

            $_SESSION['flash_success'] =
                'Selamat kembali ke UniHub!';

            header('Location: /unihub-php/marketplace');
            exit;

        } catch (Throwable $e) {
            $_SESSION['flash_error'] =
                env('APP_DEBUG', 'true') === 'true'
                    ? $e->getMessage()
                    : 'Log masuk gagal. Sila semak maklumat anda.';

            header('Location: /unihub-php/login');
            exit;
        }
    }

    public function logout(): void
    {
        verify_csrf();

        unset($_SESSION['auth']);

        session_regenerate_id(true);

        $_SESSION['flash_success'] =
            'Anda telah berjaya log keluar.';

        header('Location: /unihub-php/');
        exit;
    }
}

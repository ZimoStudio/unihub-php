
<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

final class EmailService
{
    private function sendOtpEmail(
        string $email,
        string $code,
        string $name,
        string $subject,
        string $heading,
        string $description,
        string $footer
    ): void {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();

            $mail->Host = env('SMTP_HOST', 'smtp.gmail.com');
            $mail->SMTPAuth = true;
            $mail->Username = env('SMTP_USERNAME', '');
            $mail->Password = env('SMTP_PASSWORD', '');

            $encryption = env('SMTP_ENCRYPTION', 'tls');

            if ($encryption === 'tls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } elseif ($encryption === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            }

            $mail->Port = (int) env('SMTP_PORT', '587');
            $mail->CharSet = 'UTF-8';

            $mail->setFrom(
                env('SMTP_FROM_EMAIL', ''),
                env('SMTP_FROM_NAME', 'UniHub')
            );

            $mail->addAddress($email, $name);
            $mail->isHTML(true);

            $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
            $safeCode = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');

            $mail->Subject = $subject;

            $mail->Body = '
                <div style="
                    max-width:520px;
                    margin:auto;
                    padding:32px;
                    font-family:Arial,sans-serif;
                    color:#1e2125;
                    background:#f7f9fc;
                    border-radius:12px;
                ">
                    <h2 style="color:#006be6;">' . $heading . '</h2>

                    <p>Hello ' . $safeName . ',</p>

                    <p>' . $description . '</p>

                    <div style="
                        padding:20px;
                        margin:24px 0;
                        text-align:center;
                        background:#ffffff;
                        border-radius:10px;
                        font-size:32px;
                        font-weight:bold;
                        letter-spacing:8px;
                        color:#006be6;
                    ">
                        ' . $safeCode . '
                    </div>

                    <p>
                        This code expires in <strong>10 minutes</strong>.
                    </p>

                    <p>' . $footer . '</p>

                    <hr style="border:0;border-top:1px solid #e5e9f0;">

                    <p style="font-size:12px;color:#667085;">
                        UniHub — Your Campus Marketplace
                    </p>
                </div>
            ';

            $mail->AltBody =
                "Hello {$name}, your UniHub code is {$code}. "
                . "This code expires in 10 minutes.";

            $mail->send();

        } catch (Exception $e) {
            error_log('Email sending failed: ' . $mail->ErrorInfo);

            throw new RuntimeException(
                'Email tidak dapat dihantar. Sila cuba lagi.'
            );
        }
    }

    public function sendVerificationOtp(
        string $email,
        string $code,
        string $name
    ): void {
        $this->sendOtpEmail(
            $email,
            $code,
            $name,
            'Verify your UniHub account',
            'Welcome to UniHub!',
            'Use the verification code below to verify your email address.',
            'If you did not create a UniHub account, you can ignore this email.'
        );
    }

    public function sendPasswordResetOtp(
        string $email,
        string $code,
        string $name
    ): void {
        $this->sendOtpEmail(
            $email,
            $code,
            $name,
            'Reset your UniHub password',
            'Password Reset Request',
            'Use the code below to verify your identity and reset your UniHub password.',
            'If you did not request a password reset, you can ignore this email.'
        );
    }
}

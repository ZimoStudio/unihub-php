<?php

declare(strict_types=1);

final class AuthService
{
    public function __construct(
        private SupabaseClient $supabase
    ) {}

    public function signIn(
        string $email,
        string $password
    ): array {

        return $this->supabase->auth(
            'POST',
            '/token?grant_type=password',
            [
                'email' => $email,
                'password' => $password,
            ]
        );
    }

    public function getAccountStatus(string $accessToken): array
    {
        return $this->supabase->rpc(
            'get_my_account_status',
            [],
            $accessToken
        );
    }
    

    public function signUp(
        string $email,
        string $password,
        string $fullName
    ): array {

        return $this->supabase->auth(
            'POST',
            '/signup',
            [
                'email' => $email,
                'password' => $password,
                'data' => [
                    'full_name' => $fullName,
                ],
            ]
        );
    }

    public function verifySignupOtp(
        string $email,
        string $token
    ): array {
        return $this->supabase->auth(
            'POST',
            '/verify',
            [
                'type' => 'signup',
                'email' => $email,
                'token' => $token,
            ]
        );
    }

    public function resendSignupOtp(
        string $email
    ): array {
        return $this->supabase->auth(
            'POST',
            '/resend',
            [
                'type' => 'signup',
                'email' => $email,
            ]
        );
    }

    public function signOut(
        string $accessToken
    ): array {

        return $this->supabase->auth(
            'POST',
            '/logout',
            null,
            $accessToken
        );
    }
}
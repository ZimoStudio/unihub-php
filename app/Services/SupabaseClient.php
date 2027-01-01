<?php

declare(strict_types=1);

final class SupabaseClient
{
    private string $baseUrl;
    private string $publishableKey;

    public function __construct()
    {
        $this->baseUrl = rtrim(
            env('SUPABASE_URL', ''),
            '/'
        );

        $this->publishableKey = env(
            'SUPABASE_PUBLISHABLE_KEY',
            ''
        );

        if (
            $this->baseUrl === '' ||
            $this->publishableKey === ''
        ) {
            throw new RuntimeException(
                'Supabase configuration belum lengkap.'
            );
        }

        if (!function_exists('curl_init')) {
            throw new RuntimeException(
                'PHP cURL extension belum diaktifkan.'
            );
        }
    }

    public function request(
        string $method,
        string $path,
        ?array $body = null,
        ?string $accessToken = null,
        array $headers = []
    ): array {

        $url = $this->baseUrl . $path;

        $token = $accessToken ?: $this->publishableKey;

        $requestHeaders = array_merge([
            'apikey: ' . $this->publishableKey,
            'Authorization: Bearer ' . $token,
            'Accept: application/json',
            'Content-Type: application/json',
        ], $headers);

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_HTTPHEADER => $requestHeaders,
            CURLOPT_TIMEOUT => 25,
        ]);

        if ($body !== null) {
            curl_setopt(
                $ch,
                CURLOPT_POSTFIELDS,
                json_encode($body, JSON_THROW_ON_ERROR)
            );
        }

        $raw = curl_exec($ch);

        $status = (int) curl_getinfo(
            $ch,
            CURLINFO_HTTP_CODE
        );

        $error = curl_error($ch);

        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException(
                'Supabase connection failed: ' . $error
            );
        }

        $decoded = json_decode($raw, true);

        return [
            'ok' => $status >= 200 && $status < 300,
            'status' => $status,
            'data' => $decoded ?? $raw,
        ];
    }

    public function auth(
        string $method,
        string $path,
        ?array $body = null,
        ?string $accessToken = null
    ): array {

        return $this->request(
            $method,
            '/auth/v1' . $path,
            $body,
            $accessToken
        );
    }

    public function rest(
        string $method,
        string $path,
        ?array $body = null,
        ?string $accessToken = null,
        array $headers = []
    ): array {

        return $this->request(
            $method,
            '/rest/v1/' . ltrim($path, '/'),
            $body,
            $accessToken,
            $headers
        );
    }

    public function rpc(
        string $function,
        array $arguments = [],
        ?string $accessToken = null
    ): array {

        return $this->rest(
            'POST',
            'rpc/' . rawurlencode($function),
            $arguments,
            $accessToken
        );
    }
}
<?php

declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function view(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);

    $viewFile = BASE_PATH . '/app/Views/' . $name . '.php';

    if (!is_file($viewFile)) {
        http_response_code(500);
        echo 'View tidak dijumpai.';
        return;
    }

    require BASE_PATH . '/app/Views/layouts/main.php';
}
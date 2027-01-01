<?php

declare(strict_types=1);

require dirname(__DIR__) . '/config/bootstrap.php';

try {

    require BASE_PATH . '/routes/web.php';

} catch (Throwable $e) {

    http_response_code(500);

    if (env('APP_DEBUG', 'true') === 'true') {

        echo '<pre>' .
            e($e->getMessage()) .
            '</pre>';

    } else {

        echo 'Ralat sistem. Sila cuba lagi.';
    }
}
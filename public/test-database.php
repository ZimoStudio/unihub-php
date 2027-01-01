<?php

require_once dirname(__DIR__) . '/config/bootstrap.php';

try {
    $db = Database::connection();

    $result = $db->query(
        'SELECT DATABASE() AS database_name'
    )->fetch();

    echo '<h2>MySQL Connection Successful!</h2>';
    echo '<p>Database: ' .
        htmlspecialchars($result['database_name']) .
        '</p>';

} catch (Throwable $e) {
    http_response_code(500);

    echo '<h2>MySQL Connection Failed</h2>';
    echo '<pre>' .
        htmlspecialchars($e->getMessage()) .
        '</pre>';
}
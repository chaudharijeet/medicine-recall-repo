<?php
declare(strict_types=1);
// Lightweight readiness probe. Never create a guest workspace or expose database errors.
ini_set('display_errors', '0');
header_remove('X-Powered-By');
header('Content-Type: application/json');
header('Cache-Control: no-store');
require __DIR__.'/../app/database.php';
try {
    $latest = array_map('basename', glob(__DIR__.'/../database/*.sql'));
    $applied = array_column(rows('SELECT file FROM migrations'),'file');
    if (!$latest || array_diff($latest,$applied)) {
        throw new RuntimeException('Pending migrations');
    }
    run('SELECT id FROM alerts LIMIT 0');
    echo '{"ready":true}';
} catch (Throwable) {
    http_response_code(503);
    echo '{"ready":false}';
}

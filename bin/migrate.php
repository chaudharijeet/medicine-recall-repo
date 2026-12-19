<?php
declare(strict_types=1);
require __DIR__.'/../app/database.php';

db()->exec('CREATE TABLE IF NOT EXISTS migrations (file VARCHAR(100) PRIMARY KEY, applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)');
foreach (glob(__DIR__.'/../database/*.sql') as $file) {
    if (one('SELECT file FROM migrations WHERE file = ?', [basename($file)])) {
        continue;
    }
    $statements = preg_split('/;\s*(?:\n|$)/', trim(file_get_contents($file)), -1, PREG_SPLIT_NO_EMPTY);
    foreach ($statements as $sql) {
        db()->exec($sql);
    }
    run('INSERT INTO migrations (file) VALUES (?)', [basename($file)]);
    echo 'Applied '.basename($file).PHP_EOL;
}

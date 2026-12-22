<?php
declare(strict_types=1);
require_once __DIR__.'/../app/domain.php';

/** Split SQL text on semicolons outside quotes, backticks, and comments. */
function splitSqlStatements(string $sql): array
{
    $statements = [];
    $buffer = '';
    $quote = null;
    $length = strlen($sql);

    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];
        $next = $sql[$i + 1] ?? '';

        if ($quote !== null) {
            $buffer .= $char;
            if ($quote !== '`' && $char === '\\' && $i + 1 < $length) {
                $buffer .= $sql[++$i];
                continue;
            }
            if ($char === $quote) {
                if ($next === $quote) {
                    $buffer .= $sql[++$i];
                } else {
                    $quote = null;
                }
            }
            continue;
        }

        // MySQL line comments: '#' or '--' followed by whitespace, control char, or EOF.
        $isDashComment = $char === '-' && $next === '-' && (!isset($sql[$i + 2]) || ctype_space($sql[$i + 2]) || ctype_cntrl($sql[$i + 2]));
        if ($char === '#' || $isDashComment) {
            while ($i < $length && $sql[$i] !== "\n") {
                $i++;
            }
            $buffer .= "\n";
            continue;
        }

        // Block comments: /* ... */
        if ($char === '/' && $next === '*') {
            $i += 2;
            while ($i < $length - 1 && !($sql[$i] === '*' && $sql[$i + 1] === '/')) {
                $i++;
            }
            $i++;
            $buffer .= ' ';
            continue;
        }

        if ($char === "'" || $char === '"' || $char === '`') {
            $quote = $char;
            $buffer .= $char;
            continue;
        }
        if ($char === ';') {
            $trimmed = trim($buffer);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $buffer = '';
            continue;
        }
        $buffer .= $char;
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }
    return $statements;
}

// MySQL commits each ALTER separately. Resume the known schema steps even if
// the process stopped between a successful ALTER and the migration ledger write.
function runSchemaStep(string $file, string $sql): void
{
    if ($file === '003_hardening_indexes.sql' && preg_match('/^ALTER TABLE (\w+)\s+(.+)$/s', $sql, $m)) {
        $table = $m[1];
        foreach (preg_split('/,\s*(?=ADD )/', $m[2]) as $addition) {
            if (preg_match('/^ADD INDEX (\w+) \(([^)]+)\)$/', $addition, $parts)) {
                $columns = rows('SELECT COLUMN_NAME AS col FROM information_schema.STATISTICS
                    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=? ORDER BY SEQ_IN_INDEX',
                    [$table, $parts[1]]);
                if ($columns) {
                    if (array_column($columns, 'col') !== array_map('trim', explode(',', $parts[2]))) {
                        throw new RuntimeException('Conflicting index '.$parts[1]);
                    }
                    continue;
                }
            } elseif (preg_match('/^ADD CONSTRAINT (\w+) CHECK/', $addition, $parts) &&
                one("SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE()
                    AND TABLE_NAME=? AND CONSTRAINT_NAME=? AND CONSTRAINT_TYPE='CHECK'", [$table, $parts[1]])) {
                continue;
            }
            db()->exec('ALTER TABLE '.$table.' '.$addition);
        }
        return;
    }
    if ($file === '004_recall_history.sql' && str_starts_with($sql, 'ALTER TABLE alerts ADD COLUMN')
        && one("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()
            AND TABLE_NAME='alerts' AND COLUMN_NAME='batch_at_event'")) {
        return;
    }
    db()->exec($sql);
}

function prepareAlertHistory(): void
{
    // Corrections can return a packet to a previous state. Preserve every event.
    // Find the original unnamed unique index by its ordered columns.
    $index = one("SELECT INDEX_NAME AS idx FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='alerts' AND NON_UNIQUE=0
        GROUP BY INDEX_NAME HAVING GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX)='workspace_id,purchase_id,notice_id,kind'");
    if ($index) {
        db()->exec('ALTER TABLE alerts DROP INDEX `'.str_replace('`', '``', $index['idx']).'`');
    }
}

function upgradeCatalogue(?int $workspaceId = null): void
{
    // A legacy all-batches notice could predate a later batch entry. Only
    // reconstruct a value when the original event proves what it was.
    $params = $workspaceId === null ? [] : [$workspaceId];
    run("UPDATE alerts a JOIN purchases p ON p.workspace_id=a.workspace_id AND p.id=a.purchase_id
        JOIN notices n ON n.workspace_id=a.workspace_id AND n.id=a.notice_id
        SET a.batch_at_event=IF(a.kind='Exact',n.batch,p.batch)
        WHERE a.kind IN ('Exact','Different') AND a.batch_at_event IS NULL".
        ($params ? ' AND a.workspace_id=?' : ''), $params);
    $changed = [];
    $query = 'SELECT p.* FROM products p LEFT JOIN catalogue_aliases a ON a.old_id=p.id
        WHERE a.old_id IS NULL'.($params ? ' AND p.workspace_id=?' : '').' ORDER BY p.id';
    foreach (rows($query, $params) as $row) {
        if (catalogueName($row['name']) === $row['name']) continue;
        $w = (int)$row['workspace_id'];
        $old = (int)$row['id'];
        $id = newProduct($w, $row['name'], $row['maker'], $row['form'], $row['art']);
        if ($id === $old) {
            run('UPDATE products SET name=? WHERE workspace_id=? AND id=?', [catalogueName($row['name']),$w,$id]);
            continue;
        }
        run('INSERT INTO catalogue_aliases (workspace_id,old_id,canonical_id) VALUES (?,?,?)', [$w,$old,$id]);
        foreach (['purchases', 'receipts', 'notices'] as $table) {
            run("UPDATE $table SET product_id=? WHERE workspace_id=? AND product_id=?", [$id,$w,$old]);
        }
        $changed[$w][$id] = true;
    }
    foreach ($changed as $w => $ids) {
        foreach (array_keys($ids) as $id) reconcile($w, $id);
    }
}

$lock = one("SELECT GET_LOCK('dosemark_migrate', 30) AS acquired");
if ((int)($lock['acquired'] ?? 0) !== 1) {
    fwrite(STDERR, "Could not acquire migration lock.\n");
    exit(1);
}

try {
    db()->exec('CREATE TABLE IF NOT EXISTS migrations (file VARCHAR(100) PRIMARY KEY, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP)');
    $files = glob(__DIR__.'/../database/*.sql');
    if ($files === false) {
        throw new RuntimeException('Could not list migration files.');
    }
    sort($files, SORT_STRING);

    foreach ($files as $file) {
        $name = basename($file);
        if (one('SELECT file FROM migrations WHERE file = ?', [$name])) {
            continue;
        }
        $contents = file_get_contents($file);
        if ($contents === false) {
            throw new RuntimeException('Could not read migration file: '.$name);
        }
        foreach (splitSqlStatements($contents) as $statement) {
            runSchemaStep($name, $statement);
        }
        $upgrade = $name === '004_recall_history.sql';
        if ($upgrade) prepareAlertHistory();
        atomic(static function () use ($upgrade, $name): void {
            if ($upgrade) upgradeCatalogue();
            run('INSERT INTO migrations (file) VALUES (?)', [$name]);
        });
        echo 'Applied '.$name.PHP_EOL;
    }
} finally {
    try {
        db()->query("SELECT RELEASE_LOCK('dosemark_migrate')");
    } catch (Throwable) {
        // Preserve any original migration exception if the DB connection dropped.
    }
}

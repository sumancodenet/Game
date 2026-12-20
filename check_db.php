<?php
// check_db.php — CLI-only database diagnostic. Uses config/db.php for the
// connection; never hardcode credentials here.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo 'This diagnostic script can only be run from the command line.';
    exit;
}

require __DIR__ . '/config/db.php';

$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
echo "Tables: " . implode(", ", $tables) . "\n";
foreach ($tables as $table) {
    echo "Table: " . $table . "\n";
    $cols = $pdo->query("DESCRIBE " . $table)->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $col) {
        echo "  " . $col["Field"] . " (" . $col["Type"] . ")\n";
    }
}

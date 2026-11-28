<?php
$pdo = new PDO("mysql:host=localhost;dbname=gaming_db","root","");
$pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo "Tables: " . implode(", ", $tables) . "\n";
foreach ($tables as $table) {
    echo "Table: " . $table . "\n";
    $cols = $pdo->query("DESCRIBE " . $table)->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $col) {
        echo "  " . $col["Field"] . " (" . $col["Type"] . ")\n";
    }
}
?>
<?php
$pdo = new PDO("mysql:host=sql300.infinityfree.com;dbname=if0_43557950_gamming_db","if0_43557950","IuvzB7kCNmaXZ");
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
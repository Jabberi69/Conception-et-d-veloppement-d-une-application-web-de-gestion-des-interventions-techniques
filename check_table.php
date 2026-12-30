<?php
try {
    $pdo = new PDO('mysql:host=localhost;dbname=tunisair_handling;charset=utf8', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Show indexes on utilisateurs
    $stmt = $pdo->query("SHOW INDEX FROM utilisateurs");
    echo "=== Indexes on utilisateurs ===\n";
    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "Key: " . $r['Key_name'] . " | Column: " . $r['Column_name'] . " | Unique: " . ($r['Non_unique'] == 0 ? 'YES' : 'no') . "\n";
    }

    // Show CREATE TABLE
    echo "\n=== Table structure ===\n";
    $stmt2 = $pdo->query("SHOW COLUMNS FROM utilisateurs");
    while ($r = $stmt2->fetch(PDO::FETCH_ASSOC)) {
        echo $r['Field'] . " | " . $r['Type'] . " | Null=" . $r['Null'] . " | Key=" . $r['Key'] . "\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

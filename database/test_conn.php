<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "PDO Connected OK\n";
    $stmt = $pdo->query("SELECT 1 AS test");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Query result: " . $row['test'] . "\n";
} catch (Exception $e) {
    echo "FAIL: " . $e->getMessage() . "\n";
    exit(1);
}

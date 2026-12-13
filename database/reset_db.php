<?php
/**
 * Reset the hms_db database: drop if exists, recreate, then import schema and seed.
 * Usage: php reset_db.php
 */

$host = '127.0.0.1';
$port = '3306';
$user = 'root';
$pass = '';

// Connect to MySQL server (no database specified)
$dsn = "mysql:host=$host;port=$port;charset=utf8mb4";
try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    echo "Connected to MySQL server\n";
} catch (PDOException $e) {
    fwrite(STDERR, "Connection failed: " . $e->getMessage() . "\n");
    exit(1);
}

$dbName = 'hms_db';
// Drop if exists
try {
    $pdo->exec("DROP DATABASE IF EXISTS `$dbName`");
    echo "Database dropped if existed\n";
    $pdo->exec("CREATE DATABASE `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Database created\n";
} catch (PDOException $e) {
    fwrite(STDERR, "Database creation error: " . $e->getMessage() . "\n");
    exit(1);
}

// Load schema
$schemaPath = __DIR__ . DIRECTORY_SEPARATOR . 'schema.sql';
$seedPath   = __DIR__ . DIRECTORY_SEPARATOR . 'seed.sql';

$pdo->exec("USE `$dbName`");

$schemaSql = file_get_contents($schemaPath);
if ($schemaSql === false) {
    fwrite(STDERR, "Failed to read schema.sql\n");
    exit(1);
}
try {
    $pdo->exec($schemaSql);
    echo "Schema imported successfully\n";
} catch (PDOException $e) {
    fwrite(STDERR, "Schema import error: " . $e->getMessage() . "\n");
    exit(1);
}

$seedSql = file_get_contents($seedPath);
if ($seedSql === false) {
    fwrite(STDERR, "Failed to read seed.sql\n");
    exit(1);
}
try {
    $pdo->exec($seedSql);
    echo "Seed data imported successfully\n";
} catch (PDOException $e) {
    fwrite(STDERR, "Seed import error: " . $e->getMessage() . "\n");
    exit(1);
}

echo "Database reset completed.\n";
?>

<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

spl_autoload_register(function (string $class) {
    $prefix = 'App\\';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) return;
    $relativeClass = substr($class, strlen($prefix));
    $file = __DIR__ . '/../app/' . str_replace('\\', '/', $relativeClass) . '.php';
    if (file_exists($file)) require_once $file;
});

use App\Core\Database;

echo "Applying Migration 007: Phase 2A — ICU Module...\n";

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    $sql = file_get_contents(__DIR__ . '/migrations/007_icu_module.sql');

    $rawStatements = explode(';', $sql);
    foreach ($rawStatements as $raw) {
        $cleaned = preg_replace('/--[^\n]*\n/', "\n", $raw);
        $cleaned = trim($cleaned);
        if (!empty($cleaned)) {
            try {
                $pdo->exec($cleaned);
            } catch (PDOException $e) {
                if (!str_contains($e->getMessage(), 'Duplicate column') && !str_contains($e->getMessage(), 'Duplicate key')) {
                    echo "Statement error: " . $e->getMessage() . "\nSQL: " . substr($cleaned, 0, 80) . "...\n";
                }
            }
        }
    }
    echo "Migration 007 applied successfully.\n";
    exit(0);
} catch (\Throwable $e) {
    echo "Migration 007 failed: " . $e->getMessage() . "\n";
    exit(1);
}

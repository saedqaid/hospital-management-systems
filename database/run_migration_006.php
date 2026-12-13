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

$db = App\Core\Database::getInstance();
$pdo = $db->getConnection();

echo "Applying Migration 006: CPOE Lineage...\n";

$sql = file_get_contents(__DIR__ . '/migrations/006_cpoe_lineage.sql');
$rawStatements = explode(';', $sql);
foreach ($rawStatements as $raw) {
    $cleaned = preg_replace('/--[^\n]*\n/', "\n", $raw);
    $cleaned = trim($cleaned);
    if (!empty($cleaned)) {
        try {
            $pdo->exec($cleaned);
        } catch (PDOException $e) {
            if (!str_contains($e->getMessage(), 'Duplicate column') && !str_contains($e->getMessage(), 'Duplicate key')) {
                echo "Error: " . $e->getMessage() . "\n";
                exit(1);
            }
        }
    }
}
echo "Migration 006 applied successfully.\n";

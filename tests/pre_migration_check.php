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
$tables = $db->fetchAll('SHOW TABLES');
$total = 0;
$tableCounts = [];
foreach ($tables as $t) {
    $tbl = reset($t);
    $c = (int)$db->fetchColumn("SELECT COUNT(*) FROM `{$tbl}`");
    $total += $c;
    $tableCounts[$tbl] = $c;
}
file_put_contents(__DIR__ . '/pre_migration_counts.json', json_encode($tableCounts, JSON_PRETTY_PRINT));
echo "PRE-MIGRATION RECORD COUNT: {$total} across " . count($tables) . " tables.\n";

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
$audit = [
    'summary' => [
        'total_tables' => count($tables),
        'empty_tables' => [],
        'populated_tables' => []
    ],
    'tables' => []
];

foreach ($tables as $t) {
    $tbl = reset($t);
    $count = (int)$db->fetchColumn("SELECT COUNT(*) FROM `{$tbl}`");
    if ($count === 0) {
        $audit['summary']['empty_tables'][$tbl] = 0;
    } else {
        $audit['summary']['populated_tables'][$tbl] = $count;
    }

    $cols = $db->fetchAll("SHOW FULL COLUMNS FROM `{$tbl}`");
    $indexes = $db->fetchAll("SHOW INDEX FROM `{$tbl}`");
    $fks = $db->fetchAll("
        SELECT COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME, CONSTRAINT_NAME
        FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = 'hms_db' AND TABLE_NAME = '{$tbl}' AND REFERENCED_TABLE_NAME IS NOT NULL
    ");
    
    $audit['tables'][$tbl] = [
        'count' => $count,
        'columns' => array_map(function($c) {
            return [
                'field' => $c['Field'],
                'type' => $c['Type'],
                'null' => $c['Null'],
                'key' => $c['Key'],
                'default' => $c['Default'],
                'extra' => $c['Extra']
            ];
        }, $cols),
        'indexes' => array_map(function($i) {
            return [
                'name' => $i['Key_name'],
                'column' => $i['Column_name'],
                'non_unique' => (int)$i['Non_unique']
            ];
        }, $indexes),
        'foreign_keys' => $fks
    ];
}

file_put_contents(__DIR__ . '/audit_db_dump.json', json_encode($audit, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo "SUCCESS: audit_db_dump.json generated. Total tables: " . count($tables) . ", Populated: " . count($audit['summary']['populated_tables']) . ", Empty: " . count($audit['summary']['empty_tables']) . "\n";

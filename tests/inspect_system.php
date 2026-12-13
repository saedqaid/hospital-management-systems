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
$r = $db->fetchOne("SELECT * FROM icu_admissions ORDER BY id DESC LIMIT 1");
print_r($r);
try {
    $cs = new App\Services\ChargeCaptureService();
    $c = $cs->captureBedDayCharge((int)$r['admission_id'], 1);
    print_r($c);
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
}
exit(0);

echo "\n=== 2. DEPARTMENTS ===\n";
$t1 = $db->fetchAll("DESCRIBE permissions");
echo "permissions columns:\n";
foreach ($t1 as $c) echo "  {$c['Field']}: {$c['Type']}\n";



echo "\n=== 3. FOREIGN KEYS IN hms_db ===\n";
$fks = $db->fetchAll("
    SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME, CONSTRAINT_NAME
    FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = 'hms_db' AND REFERENCED_TABLE_NAME IS NOT NULL
    ORDER BY TABLE_NAME, COLUMN_NAME
");
foreach ($fks as $fk) {
    echo "{$fk['TABLE_NAME']}.{$fk['COLUMN_NAME']} -> {$fk['REFERENCED_TABLE_NAME']}.{$fk['REFERENCED_COLUMN_NAME']} ({$fk['CONSTRAINT_NAME']})\n";
}

echo "\n=== 4. UNIQUE CONSTRAINTS & INDEXES ===\n";
$dump = json_decode(file_get_contents(__DIR__ . '/audit_db_dump.json'), true);
foreach ($dump['tables'] as $tbl => $info) {
    $uniques = [];
    foreach ($info['indexes'] as $idx) {
        if ($idx['non_unique'] === 0 && $idx['name'] !== 'PRIMARY') {
            $uniques[] = $idx['name'] . '(' . $idx['column'] . ')';
        }
    }
    if (!empty($uniques)) {
        echo "{$tbl}: " . implode(', ', $uniques) . "\n";
    }
}

echo "\n=== 5. ENUM / STATUS COLUMNS ACROSS TABLES ===\n";
foreach ($dump['tables'] as $tbl => $info) {
    foreach ($info['columns'] as $c) {
        if (str_contains($c['type'], 'enum')) {
            echo "{$tbl}.{$c['field']}: {$c['type']} [Default: " . var_export($c['default'], true) . "]\n";
        }
    }
}


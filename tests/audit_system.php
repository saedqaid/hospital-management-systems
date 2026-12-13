<?php
/**
 * HMS Deep System Audit Tool
 * Audits Database, Architecture, Routes, RBAC, Models, Controllers, and Workflows
 */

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

echo "====================================================================\n";
echo "🏥 FULL SYSTEM AUDIT — HOSPITAL MANAGEMENT SYSTEM (HMS)\n";
echo "====================================================================\n\n";

// 1. Database Audit
$rawTables = $db->fetchAll("SHOW TABLES");
$tableStats = [];
$totalRows = 0;

echo "1. DATABASE SCHEMA AUDIT (hms_db):\n";
echo str_repeat('-', 68) . "\n";
printf("%-30s | %-8s | %-8s | %-8s\n", "Table Name", "Rows", "Columns", "FKs");
echo str_repeat('-', 68) . "\n";

foreach ($rawTables as $t) {
    $tbl = reset($t);
    $rowCount = (int)$db->fetchColumn("SELECT COUNT(*) FROM `{$tbl}`");
    $cols = $db->fetchAll("DESCRIBE `{$tbl}`");
    
    $fks = $db->fetchAll("
        SELECT COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
        FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = 'hms_db' AND TABLE_NAME = '{$tbl}' AND REFERENCED_TABLE_NAME IS NOT NULL
    ");

    $tableStats[$tbl] = [
        'rows' => $rowCount,
        'cols' => $cols,
        'fks'  => $fks
    ];
    $totalRows += $rowCount;

    printf("%-30s | %-8d | %-8d | %-8d\n", $tbl, $rowCount, count($cols), count($fks));
}

echo str_repeat('-', 68) . "\n";
echo "Total Tables: " . count($rawTables) . " | Total Records: {$totalRows}\n\n";

// 2. Roles & Permissions Audit
echo "2. RBAC & PERMISSIONS AUDIT:\n";
echo str_repeat('-', 68) . "\n";
$roles = $db->fetchAll("SELECT id, name, display_name FROM roles ORDER BY id ASC");
echo "Configured Roles (" . count($roles) . "):\n";
foreach ($roles as $r) {
    $userCount = $db->fetchColumn("SELECT COUNT(*) FROM users WHERE role_id = ?", [$r['id']]);
    $permCount = $db->fetchColumn("SELECT COUNT(*) FROM role_permissions WHERE role_id = ?", [$r['id']]);
    echo "  - [ID: {$r['id']}] {$r['name']} ({$r['display_name']}): {$userCount} users, {$permCount} permissions\n";
}

$permissions = $db->fetchAll("SELECT id, display_name, slug, module FROM permissions ORDER BY module, id ASC");
echo "\nConfigured Permissions (" . count($permissions) . ") across modules:\n";
$permModules = [];
foreach ($permissions as $p) {
    $permModules[$p['module']][] = $p['slug'];
}
foreach ($permModules as $mod => $slugs) {
    echo "  - Module [{$mod}]: " . count($slugs) . " permissions (" . implode(', ', array_slice($slugs, 0, 3)) . (count($slugs) > 3 ? '...' : '') . ")\n";
}

// 3. Controllers & Models Audit
echo "\n3. CODEBASE ARCHITECTURE AUDIT:\n";
echo str_repeat('-', 68) . "\n";
$controllers = glob(__DIR__ . '/../app/Controllers/*.php');
echo "Controllers (" . count($controllers) . "):\n";
foreach ($controllers as $c) {
    $cName = basename($c, '.php');
    require_once $c;
    $ref = new ReflectionClass("App\\Controllers\\{$cName}");
    $methods = $ref->getMethods(ReflectionMethod::IS_PUBLIC);
    $actions = [];
    foreach ($methods as $m) {
        if ($m->class === "App\\Controllers\\{$cName}" && !str_starts_with($m->name, '__')) {
            $actions[] = $m->name;
        }
    }
    echo "  - {$cName} (" . count($actions) . " actions: " . implode(', ', array_slice($actions, 0, 5)) . (count($actions) > 5 ? '...' : '') . ")\n";
}

$models = glob(__DIR__ . '/../app/Models/*.php');
echo "\nModels (" . count($models) . "):\n";
foreach ($models as $m) {
    $mName = basename($m, '.php');
    require_once $m;
    $ref = new ReflectionClass("App\\Models\\{$mName}");
    $methods = $ref->getMethods(ReflectionMethod::IS_PUBLIC);
    $customMethods = [];
    foreach ($methods as $met) {
        if ($met->class === "App\\Models\\{$mName}" && !str_starts_with($met->name, '__')) {
            $customMethods[] = $met->name;
        }
    }
    echo "  - {$mName} (" . count($customMethods) . " methods)\n";
}

// 4. Views Audit
echo "\n4. VIEWS & TEMPLATES AUDIT:\n";
echo str_repeat('-', 68) . "\n";
$viewFiles = glob(__DIR__ . '/../views/**/*.php');
echo "Total View Files: " . count($viewFiles) . "\n";
$viewDirs = glob(__DIR__ . '/../views/*', GLOB_ONLYDIR);
foreach ($viewDirs as $vd) {
    $filesInDir = glob("{$vd}/*.php");
    echo "  - views/" . basename($vd) . ": " . count($filesInDir) . " views (" . implode(', ', array_map(fn($f) => basename($f, '.php'), $filesInDir)) . ")\n";
}

// 5. Existing Routes Audit
$indexContent = file_get_contents(__DIR__ . '/../index.php');
preg_match_all('/\$router->(get|post)\s*\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]\s*\)/', $indexContent, $matches, PREG_SET_ORDER);
echo "\n5. ROUTES AUDIT:\n";
echo str_repeat('-', 68) . "\n";
echo "Total Registered Routes in index.php: " . count($matches) . "\n";

// Save full detailed stats to JSON for comprehensive analysis
file_put_contents(__DIR__ . '/full_system_audit.json', json_encode([
    'tableStats' => $tableStats,
    'roles' => $roles,
    'permissions' => $permModules,
    'routesCount' => count($matches),
    'controllersCount' => count($controllers),
    'modelsCount' => count($models),
    'viewsCount' => count($viewFiles)
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

echo "\nFull detailed system audit saved to tests/full_system_audit.json\n";

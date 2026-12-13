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

// Capture registered routes by overriding Router or reading index.php
$indexContent = file_get_contents(__DIR__ . '/../index.php');
preg_match_all('/\$router->(get|post)\s*\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]\s*\)/', $indexContent, $matches, PREG_SET_ORDER);

echo "🔍 Auditing All Registered Routes & Controller Methods\n";
echo "=========================================================\n";
echo "Total Registered Route Handlers: " . count($matches) . "\n\n";

$missingControllers = [];
$missingMethods = [];
$validCount = 0;

foreach ($matches as $m) {
    $httpMethod = strtoupper($m[1]);
    $routePath  = $m[2];
    $controller = $m[3];
    $action     = $m[4];
    
    $fullController = "App\\Controllers\\{$controller}";
    
    if (!class_exists($fullController)) {
        $missingControllers[] = "Route [{$httpMethod} {$routePath}] -> Controller [{$fullController}] NOT FOUND";
        echo "❌ Controller missing: {$fullController} for {$httpMethod} {$routePath}\n";
        continue;
    }
    
    if (!method_exists($fullController, $action)) {
        $missingMethods[] = "Route [{$httpMethod} {$routePath}] -> Method [{$action}] on [{$fullController}] NOT FOUND";
        echo "❌ Method missing: {$fullController}::{$action}() for {$httpMethod} {$routePath}\n";
        continue;
    }
    
    $validCount++;
}

echo "\n=========================================================\n";
echo "📊 AUDIT SUMMARY:\n";
echo "  ✅ Valid and callable route handlers: {$validCount} / " . count($matches) . "\n";

if (!empty($missingControllers) || !empty($missingMethods)) {
    echo "  ❌ MISSING CONTROLLERS: " . count($missingControllers) . "\n";
    foreach ($missingControllers as $err) echo "    - {$err}\n";
    echo "  ❌ MISSING METHODS: " . count($missingMethods) . "\n";
    foreach ($missingMethods as $err) echo "    - {$err}\n";
    exit(1);
} else {
    echo "  🎉 100% OF ALL REGISTERED ROUTES HAVE VALID CONTROLLERS AND ACTIONS!\n";
    exit(0);
}

<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// PSR-4 autoloader
spl_autoload_register(function (string $class) {
    $prefix = 'App\\';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }
    $relativeClass = substr($class, strlen($prefix));
    $file = __DIR__ . '/../app/' . str_replace('\\', '/', $relativeClass) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Set mock session for auth checks inside controllers
$_SESSION['user_id'] = 1;
$_SESSION['user_role'] = 'admin';
$_SESSION['role_name'] = 'admin';

$files = glob(__DIR__ . '/../app/Controllers/*.php');
$errors = [];
$successCount = 0;

foreach ($files as $file) {
    $className = 'App\\Controllers\\' . basename($file, '.php');
    if (class_exists($className)) {
        try {
            $ref = new ReflectionClass($className);
            if (!$ref->isAbstract()) {
                $instance = new $className();
                echo "✅ OK: {$className}\n";
                $successCount++;
            }
        } catch (\Throwable $e) {
            $errors[] = "{$className}: " . $e->getMessage();
            echo "❌ FAIL: {$className}: " . $e->getMessage() . "\n";
        }
    }
}

echo "\nSummary: {$successCount} controllers loaded successfully.\n";
if (!empty($errors)) {
    echo "Errors encountered (" . count($errors) . "):\n";
    foreach ($errors as $err) {
        echo " - {$err}\n";
    }
    exit(1);
} else {
    echo "🎉 ALL CONTROLLERS INSTANTIATED WITH ZERO ERRORS!\n";
    exit(0);
}

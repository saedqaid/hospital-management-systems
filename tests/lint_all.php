<?php
$dir = new RecursiveDirectoryIterator(__DIR__ . '/..');
$it = new RecursiveIteratorIterator($dir);
$count = 0;
$errors = 0;

foreach ($it as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $path = $file->getRealPath();
        if (strpos($path, 'vendor') !== false || strpos($path, '.git') !== false) {
            continue;
        }
        $count++;
        $output = [];
        $returnVar = 0;
        exec("C:\\xampp\\php\\php.exe -l " . escapeshellarg($path), $output, $returnVar);
        if ($returnVar !== 0) {
            echo "❌ Syntax error in {$path}: " . implode("\n", $output) . "\n";
            $errors++;
        }
    }
}

echo "\nLinted {$count} PHP files. Errors: {$errors}\n";
if ($errors > 0) exit(1);
echo "✅ All PHP files passed syntax linting perfectly!\n";

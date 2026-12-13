<?php
/**
 * Automated Database Backup Script
 * Generates SQL dump of hms_db with timestamp.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Core/Database.php';

use App\Core\Database;

$backupDir = __DIR__ . '/backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}

$timestamp = date('Ymd_His');
$backupFile = $backupDir . "/hms_backup_{$timestamp}.sql";

echo "Starting automated database backup for [" . DB_NAME . "]...\n";

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();

    $handle = fopen($backupFile, 'w');
    if (!$handle) {
        throw new \Exception("Cannot open backup file for writing: {$backupFile}");
    }

    fwrite($handle, "-- HMS Database Backup\n");
    fwrite($handle, "-- Generated: " . date('Y-m-d H:i:s') . "\n");
    fwrite($handle, "-- Database: " . DB_NAME . "\n\n");
    fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

    // Fetch all tables
    $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(\PDO::FETCH_COLUMN);

    foreach ($tables as $table) {
        fwrite($handle, "\n-- ------------------------------------------------------------\n");
        fwrite($handle, "-- Table structure for `{$table}`\n");
        fwrite($handle, "-- ------------------------------------------------------------\n");
        fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");

        $createTableStmt = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(\PDO::FETCH_ASSOC);
        fwrite($handle, $createTableStmt['Create Table'] . ";\n\n");

        // Fetch data
        $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(\PDO::FETCH_ASSOC);
        if (!empty($rows)) {
            fwrite($handle, "-- Dumping data for table `{$table}`\n");
            foreach ($rows as $row) {
                $columns = array_map(fn($col) => "`{$col}`", array_keys($row));
                $values = array_map(function($val) use ($pdo) {
                    if ($val === null) return "NULL";
                    return $pdo->quote($val);
                }, array_values($row));

                $insertSql = sprintf(
                    "INSERT INTO `%s` (%s) VALUES (%s);\n",
                    $table,
                    implode(', ', $columns),
                    implode(', ', $values)
                );
                fwrite($handle, $insertSql);
            }
            fwrite($handle, "\n");
        }
    }

    fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
    fclose($handle);

    $fileSize = filesize($backupFile);
    $formattedSize = round($fileSize / 1024, 2) . ' KB';
    echo "✓ Database backup created successfully!\n";
    echo "  File: {$backupFile}\n";
    echo "  Size: {$formattedSize}\n";
    echo "  Total Tables: " . count($tables) . "\n";

} catch (\Throwable $e) {
    echo "❌ Backup failed: " . $e->getMessage() . "\n";
    exit(1);
}

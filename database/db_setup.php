<?php
/**
 * HMS Database Setup Script
 * Runs schema.sql and seed.sql to initialize hms_db
 * Usage: php database/db_setup.php [--seed]
 */

define('XAMPP_MYSQL', 'C:\xampp\mysql\bin\mysql.exe');
define('DB_HOST',     '127.0.0.1');
define('DB_PORT',     '3306');
define('DB_USER',     'root');
define('DB_PASS',     '');

$runSeed = in_array('--seed', $argv);

$baseDir = dirname(__FILE__);
$schemaFile = $baseDir . DIRECTORY_SEPARATOR . 'schema.sql';
$seedFile   = $baseDir . DIRECTORY_SEPARATOR . 'seed.sql';

echo "=======================================================\n";
echo " Hospital Management System - Database Setup\n";
echo "=======================================================\n\n";

// Verify mysql binary
if (!file_exists(XAMPP_MYSQL)) {
    die("[ERROR] MySQL client not found at: " . XAMPP_MYSQL . "\n");
}

// Execute schema
echo "[1/2] Running schema.sql ...\n";
$cmd = sprintf(
    '"%s" -h %s -P %s -u %s %s < "%s" 2>&1',
    XAMPP_MYSQL, DB_HOST, DB_PORT, DB_USER,
    DB_PASS !== '' ? '-p' . escapeshellarg(DB_PASS) : '',
    $schemaFile
);
exec($cmd, $output, $code);
if ($code !== 0) {
    echo "[ERROR] Schema creation failed:\n";
    echo implode("\n", $output) . "\n";
    exit(1);
}
echo "[OK] Schema created successfully.\n\n";

// Execute seed
if ($runSeed) {
    echo "[2/2] Running seed.sql ...\n";
    $cmd = sprintf(
        '"%s" -h %s -P %s -u %s %s < "%s" 2>&1',
        XAMPP_MYSQL, DB_HOST, DB_PORT, DB_USER,
        DB_PASS !== '' ? '-p' . escapeshellarg(DB_PASS) : '',
        $seedFile
    );
    exec($cmd, $output2, $code2);
    if ($code2 !== 0) {
        echo "[ERROR] Seed data failed:\n";
        echo implode("\n", $output2) . "\n";
        exit(1);
    }
    echo "[OK] Seed data inserted successfully.\n\n";
} else {
    echo "[SKIP] Seed data skipped. Run with --seed to insert demo data.\n\n";
}

echo "=======================================================\n";
echo " Setup Complete! Database: hms_db\n";
echo "=======================================================\n";
echo " Default credentials (after seed):\n";
echo "   Admin:       admin@hms.local     / Admin@123\n";
echo "   Doctor:      doctor1@hms.local   / Doctor@123\n";
echo "   Patient:     patient1@hms.local  / Patient@123\n";
echo "   Lab Staff:   lab@hms.local       / Lab@123\n";
echo "   Pharmacist:  pharma@hms.local    / Pharma@123\n";
echo "   Receptionist:recept@hms.local    / Recept@123\n";
echo "=======================================================\n";

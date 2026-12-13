<?php
$pdo = new PDO("mysql:host=127.0.0.1;port=3306;charset=utf8mb4", "root", "", [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);
echo "Connected!\n";

// Execute schema
$schema = file_get_contents("D:/GraduationProject/HospitalManagementSystem/database/schema.sql");
// Split by delimiter
$statements = array_filter(array_map("trim", explode(";", $schema)));
foreach ($statements as $sql) {
    if (!empty($sql) && !preg_match("/^--/", $sql)) {
        try { $pdo->exec($sql . ";"); }
        catch (PDOException $e) { echo "WARN: " . $e->getMessage() . "\n"; }
    }
}
echo "Schema done.\n";

// Execute seed
$seed = file_get_contents("D:/GraduationProject/HospitalManagementSystem/database/seed.sql");
$stmts = array_filter(array_map("trim", explode(";", $seed)));
foreach ($stmts as $sql) {
    if (!empty($sql) && !preg_match("/^--/", $sql)) {
        try { $pdo->exec($sql . ";"); }
        catch (PDOException $e) { echo "SEED WARN: " . $e->getMessage() . "\n"; }
    }
}
echo "Seed done.\n";

// Verify
$r = $pdo->query("SELECT COUNT(*) FROM hms_db.users");
echo "Users: " . $r->fetchColumn() . "\n";
$r = $pdo->query("SELECT COUNT(*) FROM hms_db.patients");
echo "Patients: " . $r->fetchColumn() . "\n";
$r = $pdo->query("SELECT COUNT(*) FROM hms_db.medicines");
echo "Medicines: " . $r->fetchColumn() . "\n";
$r = $pdo->query("SELECT COUNT(*) FROM hms_db.laboratory_tests");
echo "Lab Tests: " . $r->fetchColumn() . "\n";
echo "DATABASE SETUP COMPLETE\n";

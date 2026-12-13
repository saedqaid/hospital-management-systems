$source = "C:\Users\Qursan\.gemini\antigravity\scratch\HMS"
$dest = "D:\GraduationProject\HospitalManagementSystem"

Write-Host "Copying HMS files from $source to $dest..." -ForegroundColor Cyan

Copy-Item -Path "$source\app\Controllers\ReportController.php" -Destination "$dest\app\Controllers\ReportController.php" -Force
Copy-Item -Path "$source\app\Controllers\UserController.php" -Destination "$dest\app\Controllers\UserController.php" -Force
Copy-Item -Path "$source\app\Models\User.php" -Destination "$dest\app\Models\User.php" -Force

if (!(Test-Path "$dest\views\reports")) {
    New-Item -ItemType Directory -Force -Path "$dest\views\reports"
}
if (!(Test-Path "$dest\views\users")) {
    New-Item -ItemType Directory -Force -Path "$dest\views\users"
}

Copy-Item -Path "$source\views\reports\index.php" -Destination "$dest\views\reports\index.php" -Force
Copy-Item -Path "$source\views\reports\patients.php" -Destination "$dest\views\reports\patients.php" -Force
Copy-Item -Path "$source\views\reports\financial.php" -Destination "$dest\views\reports\financial.php" -Force
Copy-Item -Path "$source\views\reports\appointments.php" -Destination "$dest\views\reports\appointments.php" -Force

Copy-Item -Path "$source\views\users\index.php" -Destination "$dest\views\users\index.php" -Force
Copy-Item -Path "$source\views\users\create.php" -Destination "$dest\views\users\create.php" -Force
Copy-Item -Path "$source\views\users\edit.php" -Destination "$dest\views\users\edit.php" -Force

Write-Host "All 10 HMS files copied successfully!" -ForegroundColor Green

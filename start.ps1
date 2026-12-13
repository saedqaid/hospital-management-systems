# HMS - Start Script
# Starts MySQL + PHP development server in a single window
# Run: powershell -ExecutionPolicy Bypass -File start.ps1

Write-Host "╔══════════════════════════════════════════════╗" -ForegroundColor Cyan
Write-Host "║   HMS - Hospital Management System           ║" -ForegroundColor Cyan
Write-Host "║   نظام إدارة المستشفى                       ║" -ForegroundColor Cyan
Write-Host "╚══════════════════════════════════════════════╝" -ForegroundColor Cyan
Write-Host ""

$PROJECT = "D:\GraduationProject\HospitalManagementSystem"
$PHP     = "C:\xampp\php\php.exe"
$MYSQLD  = "C:\xampp\mysql\bin\mysqld.exe"
$MYSQL   = "C:\xampp\mysql\bin\mysql.exe"
$PORT    = "8080"

# ── Stop any existing instances ────────────────────────────
Write-Host "Stopping existing processes..." -ForegroundColor Yellow
Get-Process mysqld -ErrorAction SilentlyContinue | Stop-Process -Force -ErrorAction SilentlyContinue
Start-Sleep 2
if (Test-Path "C:\xampp\mysql\data\mysql.pid") {
    Remove-Item "C:\xampp\mysql\data\mysql.pid" -Force
}

# ── Start MySQL ────────────────────────────────────────────
Write-Host "Starting MySQL (MariaDB 10.4)..." -ForegroundColor Yellow
$mysqlJob = Start-Job {
    & $using:MYSQLD "--defaults-file=C:\xampp\mysql\bin\my.ini" "--standalone"
}

# Wait for MySQL to be ready
$ready = $false
for ($i = 0; $i -lt 30; $i++) {
    Start-Sleep 1
    try {
        $tcp = New-Object System.Net.Sockets.TcpClient
        $tcp.Connect("127.0.0.1", 3306)
        $tcp.Close()
        $ready = $true
        break
    } catch { }
}

if (-not $ready) {
    Write-Host "ERROR: MySQL failed to start!" -ForegroundColor Red
    exit 1
}
Write-Host "✅ MySQL is ready on port 3306" -ForegroundColor Green

# ── Reset Database ─────────────────────────────────────────
Write-Host "Initializing database..." -ForegroundColor Yellow
$resetOutput = & $PHP "$PROJECT\database\reset_db.php" 2>&1
if ($LASTEXITCODE -eq 0) {
    Write-Host "✅ Database ready (hms_db)" -ForegroundColor Green
} else {
    Write-Host "⚠️  DB Warning: $resetOutput" -ForegroundColor Yellow
}

# ── Start PHP Server ───────────────────────────────────────
Write-Host "Starting PHP development server on port $PORT..." -ForegroundColor Yellow
$phpJob = Start-Job {
    & $using:PHP "-S" "0.0.0.0:$using:PORT" "-t" $using:PROJECT
}
Start-Sleep 2

Write-Host ""
Write-Host "╔══════════════════════════════════════════════╗" -ForegroundColor Green
Write-Host "║  🚀 HMS IS RUNNING!                          ║" -ForegroundColor Green
Write-Host "║  Open: http://127.0.0.1:$PORT/login           ║" -ForegroundColor Green
Write-Host "║                                              ║" -ForegroundColor Green
Write-Host "║  Admin:  admin@hms.local / Admin@123         ║" -ForegroundColor Green
Write-Host "║  Doctor: doctor1@hms.local / Doctor@123      ║" -ForegroundColor Green
Write-Host "║                                              ║" -ForegroundColor Green
Write-Host "║  Press Ctrl+C to stop all services           ║" -ForegroundColor Green
Write-Host "╚══════════════════════════════════════════════╝" -ForegroundColor Green
Write-Host ""

# Keep running and monitor jobs
try {
    while ($true) {
        Start-Sleep 5
        if ($mysqlJob.State -ne "Running") {
            Write-Host "⚠️  MySQL stopped! Restarting..." -ForegroundColor Yellow
            $mysqlJob = Start-Job { & $using:MYSQLD "--defaults-file=C:\xampp\mysql\bin\my.ini" "--standalone" }
            Start-Sleep 10
        }
    }
} finally {
    Write-Host "`nStopping HMS services..." -ForegroundColor Yellow
    Get-Process mysqld -ErrorAction SilentlyContinue | Stop-Process -Force
    Stop-Job $phpJob -ErrorAction SilentlyContinue
    Remove-Job $phpJob, $mysqlJob -ErrorAction SilentlyContinue
    Write-Host "HMS stopped." -ForegroundColor Gray
}

import subprocess, time, os, sys, socket

# Helper to wait for MySQL port
def wait_mysql(host='127.0.0.1', port=3306, timeout=30):
    for i in range(timeout):
        try:
            s = socket.create_connection((host, port), timeout=1)
            s.close()
            return True
        except:
            time.sleep(1)
    return False

# Kill stale mysqld and pid
pid_file = r"C:\xampp\mysql\data\mysql.pid"
if os.path.exists(pid_file):
    os.remove(pid_file)
subprocess.run(["taskkill", "/F", "/IM", "mysqld.exe"], capture_output=True)
time.sleep(2)

# Start mysqld using ProcessStartInfo approach (keeps it alive)
import ctypes
DETACHED_PROCESS = 0x00000008
CREATE_NO_WINDOW = 0x08000000

proc = subprocess.Popen(
    [
        r"C:\xampp\mysql\bin\mysqld.exe",
        r"--defaults-file=C:\xampp\mysql\bin\my.ini",
        "--standalone",
        "--bind-address=127.0.0.1",
        "--console"
    ],
    creationflags=CREATE_NO_WINDOW,
    close_fds=True
)
print(f"mysqld PID: {proc.pid}", flush=True)

if not wait_mysql():
    print("ERROR: MySQL did not start!", flush=True)
    sys.exit(1)

print("MySQL is ready!", flush=True)
MYSQL = r"C:\xampp\mysql\bin\mysql.exe"

# Run schema
schema = open(r"D:\GraduationProject\HospitalManagementSystem\database\schema.sql", encoding='utf-8').read()
r1 = subprocess.run([MYSQL, "-u", "root", "-h", "127.0.0.1", "-P", "3306"],
    input=schema, capture_output=True, text=True, encoding='utf-8')
if r1.returncode == 0:
    print("SCHEMA: OK", flush=True)
else:
    print("SCHEMA ERR:", r1.stderr, flush=True)

# Run seed  
seed = open(r"D:\GraduationProject\HospitalManagementSystem\database\seed.sql", encoding='utf-8').read()
r2 = subprocess.run([MYSQL, "-u", "root", "-h", "127.0.0.1", "-P", "3306"],
    input=seed, capture_output=True, text=True, encoding='utf-8')
if r2.returncode == 0:
    print("SEED: OK", flush=True)
else:
    print("SEED ERR:", r2.stderr[:500], flush=True)

# Verify
verify = subprocess.run(
    [MYSQL, "-u", "root", "-h", "127.0.0.1", "-P", "3306", "hms_db",
     "-e",
     "SHOW TABLES; SELECT COUNT(*) AS total_users FROM users; SELECT COUNT(*) AS total_patients FROM patients; SELECT COUNT(*) AS total_medicines FROM medicines;"],
    capture_output=True, text=True, encoding='utf-8'
)
print("=== VERIFICATION ===", flush=True)
print(verify.stdout, flush=True)
if verify.stderr:
    print("VERIFY WARNINGS:", verify.stderr[:200], flush=True)

# Keep alive so Apache can also initialize
print("Keeping MySQL alive for 60 more seconds...", flush=True)
try:
    time.sleep(60)
except KeyboardInterrupt:
    pass
finally:
    proc.terminate()
    print("mysqld stopped.", flush=True)

## حقوق الملكية والتطوير (Credits & Copyright)

- تحليل وتصميم وتطوير النظام: سعيد عبدالقادر الصبري (Saeed Abdulqader Al-Sabry).
- المشروع مرخص بموجب رخصة MIT (MIT License © 2026 Saeed Abdulqader Al-Sabry).

# 🏥 Hospital Management System (HMS)
# نظام إدارة المستشفى

**Web-Based Hospital Management System** built with PHP 8.2, MariaDB 10.4, Bootstrap 5.3 RTL

---

## 🚀 Quick Start

### الطريقة الأسرع (أمر واحد):
```powershell
cd D:\GraduationProject\HospitalManagementSystem
powershell -ExecutionPolicy Bypass -File start.ps1
```
ثم افتح: **http://127.0.0.1:8080/login**

---

## 👤 حسابات الدخول

| البريد | كلمة المرور | الدور |
|--------|-------------|-------|
| admin@hms.local | Admin@123 | مدير النظام |
| doctor1@hms.local | Doctor@123 | طبيب |
| patient1@hms.local | Patient@123 | مريض |
| lab@hms.local | Lab@123 | موظف مختبر |
| pharma@hms.local | Pharma@123 | صيدلاني |
| recept@hms.local | Recept@123 | موظف استقبال |

---

## 📋 متطلبات التشغيل

- **PHP** 8.0+ (XAMPP: `C:\xampp\php\php.exe`)
- **MariaDB** 10.4+ (XAMPP: `C:\xampp\mysql\`)
- **Windows** 10/11

---

## 🗂️ هيكل المشروع

```
HospitalManagementSystem/
├── index.php              ← Front Controller (نقطة الدخول)
├── start.ps1              ← سكربت التشغيل (MySQL + PHP Server)
├── run_all.php            ← Setup + Tests
├── .htaccess              ← URL Rewriting + Security
├── config/
│   ├── config.php         ← App Constants
│   └── database.php       ← DB Credentials
├── app/
│   ├── Core/              ← Core Framework (9 classes)
│   │   ├── Database.php
│   │   ├── Router.php
│   │   ├── Controller.php
│   │   ├── Model.php
│   │   ├── Session.php
│   │   ├── Auth.php
│   │   ├── Csrf.php
│   │   ├── Validator.php
│   │   └── Logger.php
│   ├── Controllers/       ← 11 Controllers
│   └── Models/            ← 9 Models
├── views/                 ← 35+ PHP Templates (Bootstrap 5.3 RTL)
├── assets/
│   ├── css/style.css
│   └── js/app.js
├── database/
│   ├── schema.sql         ← 15 tables
│   ├── seed.sql           ← Demo data
│   └── reset_db.php
├── tests/
│   ├── run_tests.php      ← 68 automated tests
│   └── test_cases.md
├── docs/
│   └── diagrams/          ← ERD, Use Case, DFD, Architecture
└── storage/logs/          ← Application logs
```

---

## 🔧 الوحدات

| الوحدة | الوصف | الأدوار المصرح لها |
|--------|-------|-------------------|
| Dashboard | لوحة تحكم مخصصة لكل دور | الجميع |
| Patients | إدارة المرضى CRUD | Admin, Doctor, Receptionist |
| Doctors | إدارة الأطباء CRUD | Admin, Receptionist |
| Appointments | المواعيد مع منع التضارب | Admin, Doctor, Patient, Receptionist |
| Prescriptions | الوصفات الطبية متعددة الأدوية | Admin, Doctor, Pharmacist |
| Medicines | إدارة المخزون الدوائي | Admin, Pharmacist |
| Laboratory | طلبات ونتائج المختبر | Admin, Doctor, Lab Staff |
| Billing | الفواتير والمدفوعات | Admin, Receptionist |
| Reports | تقارير مرضى، مالية، مواعيد | Admin |
| Users | إدارة المستخدمين والأدوار | Admin |

---

## 🛡️ الأمان

- ✅ SQL Injection Protection: PDO Prepared Statements
- ✅ XSS Protection: `htmlspecialchars()` على كل output
- ✅ CSRF Protection: Token validation على كل form
- ✅ Password Security: bcrypt `password_hash()`
- ✅ Session Security: strict mode, httponly, 30-min timeout
- ✅ RBAC: Role-Based Access Control
- ✅ Directory Protection: `.htaccess`          

---

## 🧪 الاختبارات

```powershell
# تشغيل الاختبارات (يتطلب MySQL نشط)
C:\xampp\php\php.exe tests\run_tests.php
```

**النتائج:** 68/68 اختبار ✅ (100%)

---

## 📊 المخططات

| المخطط | الملف |
|--------|-------|
| ERD | `docs/diagrams/erd.md` |
| Use Case | `docs/diagrams/use_case_diagram.md` |
| Architecture | `docs/diagrams/architecture_diagram.md` |
| DFD Level 0 & 1 | `docs/diagrams/dfd_diagrams.md` |

---

## 🗄️ قاعدة البيانات

**15 جدول:** roles, users, departments, doctors, patients, appointments, prescriptions, prescription_items, medicines, laboratory_tests, laboratory_requests, laboratory_results, invoices, invoice_items, audit_logs

---

## حقوق الملكية والتطوير (Credits & Copyright)

- تحليل وتصميم وتطوير النظام: سعيد عبدالقادر الصبري (Saeed Abdulqader Al-Sabry).
- المشروع مرخص بموجب رخصة MIT (MIT License © 2026 Saeed Abdulqader Al-Sabry).

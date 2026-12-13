# HMS - Test Cases Documentation

## Test Suite Overview

| Category | Tests | Description |
|----------|-------|-------------|
| Database Connection | 3 | PDO singleton, SELECT query, table count |
| Schema Integrity | 15 | Verify all 15 tables exist |
| Seed Data | 6 | Verify row counts for core tables |
| Authentication | 4 | Password verification, CSRF tokens |
| Core Classes | 5 | Router, Validator, Logger, Session |
| Model Layer | 3 | CRUD operations, pagination |
| Foreign Key Integrity | 3 | Referential integrity checks |
| File Structure | 25+ | Verify all required files exist |

---

## 1. Database Connection Tests

| # | Test Case | Expected Result |
|---|-----------|-----------------|
| TC-01 | Database singleton returns instance | `Database::getInstance()` returns valid object |
| TC-02 | Execute SELECT 1 | Returns row with `result = 1` |
| TC-03 | Database has 15+ tables | `SHOW TABLES` returns >= 15 |

## 2. Schema Integrity Tests

| # | Table | Expected |
|---|-------|----------|
| TC-04 to TC-18 | roles, users, departments, doctors, patients, appointments, prescriptions, prescription_items, medicines, laboratory_tests, laboratory_requests, laboratory_results, invoices, invoice_items, audit_logs | Each table exists in `hms_db` |

## 3. Seed Data Tests

| # | Test Case | Expected |
|---|-----------|----------|
| TC-19 | Users count | 9 records |
| TC-20 | Roles count | 6 records |
| TC-21 | Doctors count | 3 records |
| TC-22 | Patients count | 5 records |
| TC-23 | Medicines count | 15 records |
| TC-24 | Departments count | 7 records |

## 4. Authentication Tests

| # | Test Case | Expected |
|---|-----------|----------|
| TC-25 | Admin@123 password verification | `password_verify()` returns true |
| TC-26 | Doctor@123 password verification | `password_verify()` returns true |
| TC-27 | Patient@123 password verification | `password_verify()` returns true |
| TC-28 | CSRF token generation | 64-char hex string generated |

## 5. Core Class Tests

| # | Test Case | Expected |
|---|-----------|----------|
| TC-29 | Router registers routes | No exception on `$router->get()` |
| TC-30 | Validator required rule (empty) | Validation fails |
| TC-31 | Validator required rule (filled) | Validation passes |
| TC-32 | Validator email rule | Invalid email fails, valid passes |
| TC-33 | Logger writes to file | Log file created with entry |
| TC-34 | Session flash messages | Set, get, consumed on read |

## 6. Model Tests

| # | Test Case | Expected |
|---|-----------|----------|
| TC-35 | Fetch all users | Returns >= 9 records |
| TC-36 | Find user by ID | User 1 = admin@hms.local |
| TC-37 | Paginate users | Returns data, total, page keys |

## 7. Foreign Key Integrity Tests

| # | Test Case | Expected |
|---|-----------|----------|
| TC-38 | Doctors reference valid users | 0 orphan records |
| TC-39 | Patients reference valid users | 0 orphan records |
| TC-40 | Appointments reference valid patients/doctors | 0 orphan records |

## 8. File Structure Tests

| # | Test Case | Expected |
|---|-----------|----------|
| TC-41+ | Required project files exist | All controllers, models, views, config files present |

---

## Demo User Accounts

| Email | Password | Role |
|-------|----------|------|
| admin@hms.local | Admin@123 | System Administrator |
| doctor1@hms.local | Doctor@123 | Doctor |
| doctor2@hms.local | Doctor@123 | Doctor |
| doctor3@hms.local | Doctor@123 | Doctor |
| patient1@hms.local | Patient@123 | Patient |
| patient2@hms.local | Patient@123 | Patient |
| lab@hms.local | Lab@123 | Laboratory Staff |
| pharma@hms.local | Pharma@123 | Pharmacist |
| recept@hms.local | Recept@123 | Receptionist |

## Running Tests

```bash
cd D:\GraduationProject\HospitalManagementSystem
C:\xampp\php\php.exe tests/run_tests.php
```

Results are saved to `tests/test_results.json`.

# HMS - Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    ROLES ||--o{ USERS : "has"
    USERS ||--o| DOCTORS : "is"
    USERS ||--o| PATIENTS : "is"
    DEPARTMENTS ||--o{ DOCTORS : "contains"
    USERS ||--o{ DEPARTMENTS : "heads"

    PATIENTS ||--o{ APPOINTMENTS : "books"
    DOCTORS ||--o{ APPOINTMENTS : "attends"
    USERS ||--o{ APPOINTMENTS : "creates"

    PATIENTS ||--o{ PRESCRIPTIONS : "receives"
    DOCTORS ||--o{ PRESCRIPTIONS : "writes"
    APPOINTMENTS ||--o{ PRESCRIPTIONS : "generates"
    PRESCRIPTIONS ||--o{ PRESCRIPTION_ITEMS : "contains"
    MEDICINES ||--o{ PRESCRIPTION_ITEMS : "prescribed_in"

    PATIENTS ||--o{ LABORATORY_REQUESTS : "ordered_for"
    DOCTORS ||--o{ LABORATORY_REQUESTS : "orders"
    LABORATORY_TESTS ||--o{ LABORATORY_REQUESTS : "tested_by"
    LABORATORY_REQUESTS ||--|| LABORATORY_RESULTS : "produces"
    USERS ||--o{ LABORATORY_RESULTS : "reported_by"

    PATIENTS ||--o{ INVOICES : "billed_to"
    APPOINTMENTS ||--o{ INVOICES : "generates"
    INVOICES ||--o{ INVOICE_ITEMS : "contains"
    USERS ||--o{ AUDIT_LOGS : "performs"

    ROLES {
        tinyint id PK
        varchar name UK
        varchar display_name
    }
    USERS {
        int id PK
        tinyint role_id FK
        varchar first_name
        varchar last_name
        varchar email UK
        varchar password_hash
        enum status
    }
    DEPARTMENTS {
        smallint id PK
        varchar name UK
        int head_user_id FK
    }
    DOCTORS {
        int id PK
        int user_id FK_UK
        smallint department_id FK
        varchar specialization
        decimal consultation_fee
    }
    PATIENTS {
        int id PK
        int user_id FK
        varchar patient_number UK
        varchar national_id UK
        enum blood_type
        enum status
    }
    APPOINTMENTS {
        int id PK
        int patient_id FK
        int doctor_id FK
        date appointment_date
        time appointment_time
        enum status
    }
    PRESCRIPTIONS {
        int id PK
        int patient_id FK
        int doctor_id FK
        text diagnosis
        enum status
    }
    PRESCRIPTION_ITEMS {
        int id PK
        int prescription_id FK
        int medicine_id FK
        varchar dosage
        varchar frequency
    }
    MEDICINES {
        int id PK
        varchar generic_name
        varchar brand_name
        int stock_quantity
        decimal unit_price
        enum status
    }
    LABORATORY_TESTS {
        int id PK
        varchar name UK
        varchar category
        decimal price
    }
    LABORATORY_REQUESTS {
        int id PK
        int patient_id FK
        int doctor_id FK
        int test_id FK
        enum status
    }
    LABORATORY_RESULTS {
        int id PK
        int request_id FK_UK
        text result_value
        boolean is_abnormal
    }
    INVOICES {
        int id PK
        varchar invoice_number UK
        int patient_id FK
        decimal total_amount
        enum payment_status
    }
    INVOICE_ITEMS {
        int id PK
        int invoice_id FK
        enum item_type
        decimal total_price
    }
    AUDIT_LOGS {
        bigint id PK
        int user_id FK
        varchar action
        varchar module
    }
```

# HMS - Data Flow Diagrams

## DFD Level 0 (Context Diagram)
See [architecture_diagram.md](./architecture_diagram.md)

## DFD Level 1

```mermaid
flowchart TD
    subgraph External["External Entities"]
        Admin["🔧 Administrator"]
        Doctor["🩺 Doctor"]
        Patient["🏥 Patient"]
        Recept["📋 Receptionist"]
        Lab["🔬 Lab Staff"]
        Pharma["💊 Pharmacist"]
    end

    subgraph P1["1.0 Authentication"]
        Auth["Process Login<br>Validate Credentials<br>Manage Sessions"]
    end

    subgraph P2["2.0 Patient Management"]
        PatMgmt["Register Patients<br>Update Records<br>Medical History"]
    end

    subgraph P3["3.0 Appointment Management"]
        ApptMgmt["Schedule Appointments<br>Check Conflicts<br>Update Status"]
    end

    subgraph P4["4.0 Prescription Management"]
        RxMgmt["Create Prescriptions<br>Add Medicines<br>Track Dispensing"]
    end

    subgraph P5["5.0 Laboratory Management"]
        LabMgmt["Order Tests<br>Enter Results<br>Generate Reports"]
    end

    subgraph P6["6.0 Medicine Management"]
        MedMgmt["Track Inventory<br>Stock Alerts<br>Update Prices"]
    end

    subgraph P7["7.0 Billing Management"]
        BillMgmt["Generate Invoices<br>Process Payments<br>Track Revenue"]
    end

    subgraph P8["8.0 Report Generation"]
        Reports["Patient Stats<br>Financial Reports<br>Appointment Analytics"]
    end

    subgraph DataStores["Data Stores"]
        DS1[("D1: Users")]
        DS2[("D2: Patients")]
        DS3[("D3: Appointments")]
        DS4[("D4: Prescriptions")]
        DS5[("D5: Lab Requests")]
        DS6[("D6: Medicines")]
        DS7[("D7: Invoices")]
        DS8[("D8: Audit Logs")]
    end

    Admin & Doctor & Patient & Recept & Lab & Pharma --> Auth
    Auth --> DS1
    Auth --> DS8

    Recept --> PatMgmt
    PatMgmt --> DS2

    Recept & Doctor & Patient --> ApptMgmt
    ApptMgmt --> DS3
    ApptMgmt --> DS2

    Doctor --> RxMgmt
    Pharma --> RxMgmt
    RxMgmt --> DS4
    RxMgmt --> DS6

    Doctor --> LabMgmt
    Lab --> LabMgmt
    LabMgmt --> DS5

    Pharma --> MedMgmt
    MedMgmt --> DS6

    Recept --> BillMgmt
    BillMgmt --> DS7
    BillMgmt --> DS3

    Admin --> Reports
    Reports --> DS2
    Reports --> DS3
    Reports --> DS7
```

## DFD Level 1 - Process Descriptions

| Process | Input | Output | Description |
|---------|-------|--------|-------------|
| 1.0 Authentication | Email, Password | Session Token, Role | Validates user credentials via bcrypt, creates session, enforces RBAC |
| 2.0 Patient Management | Patient Data | Patient Record | CRUD operations on patient records with medical history |
| 3.0 Appointment Management | Date, Doctor, Patient | Appointment Record | Booking with conflict detection, status management |
| 4.0 Prescription Management | Diagnosis, Medicines | Prescription + Items | Multi-medicine prescriptions with dosage instructions |
| 5.0 Laboratory Management | Test Order, Results | Lab Request/Result | Order tracking, result entry, abnormal flagging |
| 6.0 Medicine Management | Medicine Data | Stock Records | Inventory tracking with reorder alerts |
| 7.0 Billing Management | Services, Payments | Invoice | Invoice generation with line items, payment tracking |
| 8.0 Report Generation | Query Parameters | Statistical Reports | Patient, financial, and appointment analytics |

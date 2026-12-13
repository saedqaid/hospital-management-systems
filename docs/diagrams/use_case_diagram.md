# HMS - Use Case Diagram

```mermaid
flowchart LR
    subgraph Actors
        Admin["🔧 System Admin"]
        Doctor["🩺 Doctor"]
        Patient["🏥 Patient"]
        Receptionist["📋 Receptionist"]
        LabStaff["🔬 Lab Staff"]
        Pharmacist["💊 Pharmacist"]
    end

    subgraph HMS["Hospital Management System"]
        UC1["Login / Logout"]
        UC2["Manage Users"]
        UC3["Manage Patients"]
        UC4["Manage Doctors"]
        UC5["Schedule Appointments"]
        UC6["View Appointments"]
        UC7["Write Prescriptions"]
        UC8["View Prescriptions"]
        UC9["Manage Medicines"]
        UC10["Order Lab Tests"]
        UC11["Enter Lab Results"]
        UC12["View Lab Results"]
        UC13["Generate Invoices"]
        UC14["Process Payments"]
        UC15["View Reports"]
        UC16["View Dashboard"]
        UC17["View Medical Records"]
    end

    Admin --> UC1
    Admin --> UC2
    Admin --> UC3
    Admin --> UC4
    Admin --> UC5
    Admin --> UC13
    Admin --> UC15
    Admin --> UC16

    Doctor --> UC1
    Doctor --> UC6
    Doctor --> UC7
    Doctor --> UC10
    Doctor --> UC12
    Doctor --> UC16
    Doctor --> UC17

    Patient --> UC1
    Patient --> UC6
    Patient --> UC8
    Patient --> UC12
    Patient --> UC16

    Receptionist --> UC1
    Receptionist --> UC3
    Receptionist --> UC5
    Receptionist --> UC13
    Receptionist --> UC14
    Receptionist --> UC16

    LabStaff --> UC1
    LabStaff --> UC11
    LabStaff --> UC12
    LabStaff --> UC16

    Pharmacist --> UC1
    Pharmacist --> UC8
    Pharmacist --> UC9
    Pharmacist --> UC16
```

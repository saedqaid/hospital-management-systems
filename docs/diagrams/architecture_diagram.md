# HMS - Architecture Diagram

```mermaid
flowchart TD
    subgraph Client["🌐 Client Layer"]
        Browser["Web Browser<br>HTML5 / Bootstrap 5.3 RTL"]
    end

    subgraph Server["🖥️ Server Layer - PHP 8.2"]
        subgraph FrontController["Front Controller"]
            Index["index.php<br>Autoloader + Router"]
        end

        subgraph Core["app/Core/"]
            Router["Router.php"]
            ControllerBase["Controller.php"]
            Model["Model.php"]
            Database["Database.php<br>PDO Singleton"]
            Session["Session.php"]
            Auth["Auth.php<br>RBAC"]
            Csrf["Csrf.php"]
            Validator["Validator.php"]
            Logger["Logger.php"]
        end

        subgraph Controllers["app/Controllers/"]
            AuthC["AuthController"]
            DashC["DashboardController"]
            PatientC["PatientController"]
            DoctorC["DoctorController"]
            ApptC["AppointmentController"]
            PrescC["PrescriptionController"]
            MedC["MedicineController"]
            LabC["LaboratoryController"]
            BillC["BillingController"]
            ReportC["ReportController"]
            UserC["UserController"]
        end

        subgraph Models["app/Models/"]
            PatientM["Patient"]
            DoctorM["Doctor"]
            ApptM["Appointment"]
            PrescM["Prescription"]
            MedM["Medicine"]
            LabReqM["LaboratoryRequest"]
            InvM["Invoice"]
            UserM["User"]
        end

        subgraph Views["views/"]
            Layout["layouts/app.php<br>RTL Sidebar Layout"]
            ViewFiles["Module Views<br>35+ PHP templates"]
        end
    end

    subgraph DB["💾 Database Layer"]
        MariaDB["MariaDB 10.4<br>hms_db<br>15 Tables"]
    end

    subgraph Assets["📦 Assets"]
        CSS["assets/css/style.css"]
        BootstrapCDN["Bootstrap 5.3 RTL CDN"]
        IconsCDN["Bootstrap Icons CDN"]
    end

    Browser -->|HTTP Request| Index
    Index --> Router
    Router -->|Dispatch| Controllers
    Controllers -->|Extend| ControllerBase
    Controllers -->|Use| Auth
    Controllers -->|Use| Csrf
    Controllers -->|Use| Validator
    Controllers -->|Use| Session
    ControllerBase -->|Render| Views
    Controllers -->|Query via| Models
    Models -->|Extend| Model
    Model -->|PDO| Database
    Database -->|TCP 3306| MariaDB
    Layout -->|Include| CSS
    Layout -->|CDN| BootstrapCDN
    Layout -->|CDN| IconsCDN
    Logger -->|Write| LogFiles["storage/logs/"]
```

# HMS - Context Diagram (DFD Level 0)

```mermaid
flowchart LR
    Admin["🔧 Administrator"]
    Doctor["🩺 Doctor"]
    Patient["🏥 Patient"]
    Recept["📋 Receptionist"]
    Lab["🔬 Lab Staff"]
    Pharma["💊 Pharmacist"]

    HMS{{"Hospital Management\nSystem (HMS)"}}

    Admin -->|"Manage Users, Settings, Reports"| HMS
    HMS -->|"System Reports, Audit Logs"| Admin

    Doctor -->|"View Schedule, Write Rx, Order Labs"| HMS
    HMS -->|"Patient Records, Lab Results, Dashboard"| Doctor

    Patient -->|"View Appointments, Medical History"| HMS
    HMS -->|"Upcoming Appointments, Prescriptions"| Patient

    Recept -->|"Register Patients, Book Appointments, Create Invoices"| HMS
    HMS -->|"Patient List, Schedule, Billing Status"| Recept

    Lab -->|"Enter Test Results"| HMS
    HMS -->|"Pending Tests, Test Catalog"| Lab

    Pharma -->|"Dispense Medicines"| HMS
    HMS -->|"Prescriptions, Stock Alerts"| Pharma
```

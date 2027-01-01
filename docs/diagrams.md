# NagarSewa — Diagrams for Word Report & 5-Slide Presentation

**How to export crisp images for Word and PowerPoint:**
- Paste any Mermaid diagram below (or open the corresponding `.mmd` file inside `docs/diagrams/`) at **https://mermaid.live** → click **Export PNG** or **SVG** with a white background.
- Or open **Draw.io** (`app.diagrams.net`) → **Arrange → Insert → Advanced → Mermaid**.

**Placement Summary:**
- **Word Report:** All 8 figures (`Figure 1.1` through `Figure 2.6`).
- **5-Slide Presentation:** Put **Figure 2.2 (Activity / Complaint Lifecycle)** and **Figure 2.6 (3-Tier Architecture)** (or **Figure 2.1 Use Case**) on **Slide 2: Tasks and Activities**.

---

## Figure 1.1 — Organizational Structure of Godawari Municipality Complaint Handling *(Word)*
File: `docs/diagrams/fig-1-1-org-structure.mmd`

```mermaid
flowchart TD
    A[Municipal Administrator<br/>Godawari Municipality, Lalitpur] --> B[Ward Offices<br/>Wards 1 – 14]
    A --> C[Technical Departments]
    B --> B1[Ward Officers<br/>Screen, Assign & Verify]
    C --> C1[Roads & Infrastructure]
    C --> C2[Water Supply & Sanitation]
    C --> C3[Waste Management & Environment]
    C --> C4[Electricity & Street Lighting]
    C --> C5[Health & Public Welfare]
    B1 --> D[Citizens<br/>Submit, Track & Give Feedback]
    C1 & C2 & C3 & C4 & C5 --> D
```

---

## Figure 1.2 — Iterative SDLC Framework *(Word)*
File: `docs/diagrams/fig-1-2-sdlc-framework.mmd`

```mermaid
flowchart LR
    A[1. Initiation &<br/>Planning] --> B[2. Analysis &<br/>UML/ER Design]
    B --> C[3. Iterative<br/>Implementation]
    C --> D[4. Testing &<br/>Review]
    D -. Feedback / Refinement .-> B
    D --> E[5. Deployment &<br/>Documentation]
```

---

## Figure 2.1 — Use Case Diagram *(Word + Slide 2)*
File: `docs/diagrams/fig-2-1-use-case.mmd`

```mermaid
flowchart LR
    Citizen((Citizen))
    Ward((Ward Officer))
    Dept((Department Staff))
    Admin((Administrator))

    subgraph NagarSewa["NagarSewa System"]
        UC1([Register Account])
        UC2([Login / Logout])
        UC3([Submit Complaint<br/>Photo + GPS Map])
        UC4([Track Status & Timeline])
        UC5([Submit Feedback])
        UC6([View Notifications])
        UC7([Review Ward Complaints])
        UC8([Assign to Department])
        UC9([Verify & Close Resolution])
        UC10([Claim Assigned Complaint])
        UC11([Post Progress & Resolve])
        UC12([Manage Users & Accounts])
        UC13([View Reports & Analytics])
        UC14([View Audit Logs])
    end

    Citizen --> UC1 & UC2 & UC3 & UC4 & UC5 & UC6
    Ward --> UC2 & UC6 & UC7 & UC8 & UC9
    Dept --> UC2 & UC6 & UC10 & UC11
    Admin --> UC2 & UC12 & UC13 & UC14
```

---

## Figure 2.2 — Activity Diagram: Complaint Lifecycle *(Word + Slide 2)*
File: `docs/diagrams/fig-2-2-activity.mmd`

```mermaid
flowchart TD
    S((Start)) --> L[Citizen Registers / Logs In]
    L --> C[Submit Complaint<br/>Category, Priority, Photo, GPS]
    C --> ST[Status: submitted]
    ST --> WR[Ward Officer Reviews<br/>Ward-Scoped Complaint]
    WR --> D1{Valid Issue?}
    D1 -- No --> REJ[Status: rejected<br/>Notify Citizen]
    D1 -- Yes --> ASS[Assign to Department + Note<br/>Status: assigned]
    ASS --> CL[Department Staff Claims<br/>Complaint]
    CL --> IP[Work on Field Issue<br/>Status: in_progress + Updates]
    IP --> RES[Mark Complete + Proof Photo<br/>Status: resolved]
    RES --> VER{Ward Officer<br/>Verifies Work?}
    VER -- Needs Rework --> IP
    VER -- Approved --> CLO[Status: closed<br/>Notify Citizen]
    CLO --> FB[Citizen Submits<br/>1–5 Rating & Comment]
    REJ --> E((End))
    FB --> E
```

---

## Figure 2.3 — Sequence Diagram: End-to-End Complaint Workflow *(Word)*
File: `docs/diagrams/fig-2-3-sequence.mmd`

```mermaid
sequenceDiagram
    actor C as Citizen
    participant S as NagarSewa System
    participant DB as MySQL Database
    actor W as Ward Officer
    actor D as Department Staff

    C->>S: Submit Complaint (Title, Photo, GPS)
    S->>DB: Insert complaint, image, update, audit log
    DB-->>S: Tracking Number (NS-...)
    S-->>C: Confirmation & Notification

    W->>S: Review & Assign to Department
    S->>DB: Insert assignment, update status='assigned', notify
    S-->>D: New Department Complaint Notification

    D->>S: Claim & Post Progress ('in_progress' → 'resolved')
    S->>DB: Save complaint_updates & proof photo
    S-->>C: Status Updated Notification
    S-->>W: Pending Verification Notification

    W->>S: Verify Resolution & Close
    S->>DB: Update status='closed', audit log, notify citizen
    C->>S: Submit Feedback (Rating 1–5 & Comment)
    S->>DB: Insert feedback record
```

---

## Figure 2.4 — Class Diagram *(Word)*
File: `docs/diagrams/fig-2-4-class.mmd`

```mermaid
classDiagram
    class User {
        +int id
        +string full_name
        +string email
        +string phone
        +string password_hash
        +string role
        +int ward_id
        +int department_id
        +string status
        +login()
        +logout()
    }
    class Ward {
        +int id
        +int ward_number
        +string ward_name
        +bool is_active
    }
    class Department {
        +int id
        +string department_name
        +bool is_active
    }
    class ComplaintCategory {
        +int id
        +string category_name
        +bool is_active
    }
    class Complaint {
        +int id
        +string complaint_number
        +int citizen_id
        +int ward_id
        +int category_id
        +string title
        +string description
        +string location
        +decimal latitude
        +decimal longitude
        +string priority
        +string status
        +submit()
        +updateStatus()
    }
    class ComplaintImage {
        +int id
        +int complaint_id
        +string image_path
    }
    class ComplaintAssignment {
        +int id
        +int complaint_id
        +int department_id
        +int assigned_to
        +int assigned_by
        +string assignment_note
    }
    class ComplaintUpdate {
        +int id
        +int complaint_id
        +int updated_by
        +string old_status
        +string new_status
        +string update_message
        +string image_path
    }
    class Feedback {
        +int id
        +int complaint_id
        +int citizen_id
        +int rating
        +string comment
    }
    class Notification {
        +int id
        +int user_id
        +string title
        +string message
        +bool is_read
    }
    class AuditLog {
        +int id
        +int actor_user_id
        +string action
        +string entity_type
        +int entity_id
        +string details
        +string ip_address
    }

    Ward "1" --> "*" User
    Department "1" --> "*" User
    Ward "1" --> "*" Complaint
    ComplaintCategory "1" --> "*" Complaint
    User "1" --> "*" Complaint : submits
    Complaint "1" --> "*" ComplaintImage
    Complaint "1" --> "*" ComplaintAssignment
    Department "1" --> "*" ComplaintAssignment
    Complaint "1" --> "*" ComplaintUpdate
    Complaint "1" --> "0..1" Feedback
    User "1" --> "*" Notification
    User "1" --> "*" AuditLog
```

---

## Figure 2.5 — Entity-Relationship (ER) Diagram *(Word)*
File: `docs/diagrams/fig-2-5-er-diagram.mmd`

```mermaid
erDiagram
    WARDS ||--o{ USERS : "contains"
    DEPARTMENTS ||--o{ USERS : "employs"
    USERS ||--o{ COMPLAINTS : "submits"
    WARDS ||--o{ COMPLAINTS : "receives"
    COMPLAINT_CATEGORIES ||--o{ COMPLAINTS : "classifies"
    COMPLAINTS ||--o{ COMPLAINT_IMAGES : "has"
    COMPLAINTS ||--o{ COMPLAINT_ASSIGNMENTS : "routed via"
    DEPARTMENTS ||--o{ COMPLAINT_ASSIGNMENTS : "handles"
    USERS ||--o{ COMPLAINT_ASSIGNMENTS : "assigned / assigns"
    COMPLAINTS ||--o{ COMPLAINT_UPDATES : "tracks"
    USERS ||--o{ COMPLAINT_UPDATES : "updates"
    COMPLAINTS ||--o| FEEDBACK : "receives"
    USERS ||--o{ FEEDBACK : "gives"
    USERS ||--o{ NOTIFICATIONS : "receives"
    USERS ||--o{ AUDIT_LOGS : "triggers"
```

---

## Figure 2.6 — Three-Tier System Architecture *(Word + Slide 2)*
File: `docs/diagrams/fig-2-6-architecture.mmd`

```mermaid
flowchart LR
    subgraph Client["Presentation Tier (Browser)"]
        UI[HTML5 / CSS3 / JavaScript<br/>Leaflet.js + OpenStreetMap]
    end
    subgraph Server["Application Tier (Apache / PHP)"]
        AUTH[Auth, Sessions,<br/>RBAC & CSRF Guard]
        MOD[4 Role Portals:<br/>Citizen | Ward | Dept | Admin]
        REP[Analytics, Notifications<br/>& Audit Logger]
    end
    subgraph Data["Data Tier"]
        DB[(MySQL Database<br/>11 Normalized Tables)]
        FS[(Local Upload Storage<br/>uploads/complaints/)]
    end

    UI <-->|HTTP/HTTPS Forms| AUTH
    AUTH --> MOD --> REP
    MOD <-->|mysqli Prepared Statements| DB
    MOD <-->|Validated Image Files| FS
```

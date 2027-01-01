# NAGARSEWA: DIGITAL CITIZEN COMPLAINT MANAGEMENT SYSTEM
# FOR GODAWARI MUNICIPALITY, LALITPUR

**Course:** IT 352: Project (BIM 6th Semester) — Faculty of Management, Tribhuvan University  
**Team:** 2-Student Combined Group Project

---

## Word Formatting Checklist (TU IT 352 Guidelines, pp. 4–5)

- **Paper Size:** A4
- **Margins:** Top = `1"`, Bottom = `1"`, Right = `1"`, Left = `1.5"`
- **Font:** Times New Roman throughout
- **Body Paragraphs:** `12 pt`, `1.15` line spacing, first-line indented, justified (both left and right)
- **Headings (max 3 levels):**
  - Chapter Heading: `16 pt`, Bold, **Centered** (each chapter starts on a new page)
  - Section Heading (e.g., `1.1`): `14 pt`, Bold, **Left-aligned**
  - Subsection Heading (e.g., `2.1.1`): `12 pt`, Bold, **Left-aligned**
- **Page Numbers (Bottom Center):**
  - Student's Declaration to the page before Chapter I: Roman numerals starting from **`ii`**
  - Chapter I onwards: Arabic numerals starting from **`1`**
- **Captions (`12 pt`, Bold, Centered, Chapter-wise):**
  - Figures: **Below** the figure (`Figure 1.1`, `Figure 2.1`, …)
  - Tables: **Above** the table (`Table 2.1`, `Table 2.2`, …)
- **Citations & References:** APA 7th edition

---

## TITLE PAGE *(Unnumbered — Page i)*

<div align="center">

**NAGARSEWA: DIGITAL CITIZEN COMPLAINT MANAGEMENT SYSTEM**  
**FOR**  
**GODAWARI MUNICIPALITY, LALITPUR**

<br>

**BY**

**[Student 1 Full Name]**  
T.U. Registration No.: [Reg. No. 1]  
College/Exam Roll No.: [Roll No. 1]

**[Student 2 Full Name]**  
T.U. Registration No.: [Reg. No. 2]  
College/Exam Roll No.: [Roll No. 2]

[Name of the Campus/College]

<br>

*A Project Report Submitted to*  
**Faculty of Management, Tribhuvan University**  
*in partial fulfillment of the requirements for the degree of*

**Bachelor of Information Management (BIM)**  
(IT 352: Project — Sixth Semester)

[Place, e.g., Lalitpur, Nepal]  
[Month/Year]

</div>

---

## STUDENT'S DECLARATION *(Page ii)*

We hereby certify that we have completed the project entitled **"NagarSewa: Digital Citizen Complaint Management System for Godawari Municipality, Lalitpur"** under the guidance of **[Supervisor's Full Name]** in partial fulfillment of the requirements for the degree of **Bachelor of Information Management (BIM)** at the Faculty of Management, Tribhuvan University. This is our original group work, and we have not submitted it earlier elsewhere for any degree or academic award.

| Date: | Signature: ______________________ | Signature: ______________________ |
| :--- | :--- | :--- |
| **[Date]** | Name: **[Student 1 Full Name]** | Name: **[Student 2 Full Name]** |
| | Roll No.: **[Roll No. 1]** | Roll No.: **[Roll No. 2]** |

---

## CERTIFICATE FROM THE SUPERVISOR *(Page iii)*

This is to certify that the project entitled **"NagarSewa: Digital Citizen Complaint Management System for Godawari Municipality, Lalitpur"** is an academic work jointly carried out by **[Student 1 Full Name]** (Roll No.: [Roll No. 1]) and **[Student 2 Full Name]** (Roll No.: [Roll No. 2]), submitted in partial fulfillment of the requirements for the degree of **Bachelor of Information Management (BIM)** at the Faculty of Management, Tribhuvan University, under my guidance and supervision. To the best of my knowledge, the information and work presented by them in this project report have not been submitted earlier elsewhere.

<br>

_______________________________  
**Signature of the Supervisor**  
Name: [Supervisor's Full Name]  
Designation: [Lecturer / Assistant Professor]  
Date: [Date]

---

## APPROVAL SHEET *(Page iv)*

This is to certify that the project entitled **"NagarSewa: Digital Citizen Complaint Management System for Godawari Municipality, Lalitpur"**, submitted by **[Student 1 Full Name]** and **[Student 2 Full Name]**, has been examined and approved. In our opinion, it meets the required scope and quality standards for a project submitted in partial fulfillment of the requirements for the degree of **Bachelor of Information Management (BIM)**.

**Approval Panel:**

| S.No. | Name | Designation | Signature |
| :---: | :--- | :--- | :--- |
| 1 | [Supervisor Name] | Project Supervisor | |
| 2 | [Program Coordinator/Head Name] | Program Coordinator | |
| 3 | [Internal Examiner Name] | Internal Examiner | |
| 4 | [External Examiner Name] | External Examiner | |

Date of Defense: ............................  
Department: [Department Name, e.g., Department of Information Management]  
Faculty: Faculty of Management, Tribhuvan University

---

## ACKNOWLEDGEMENTS *(Page v)*

This project report has been prepared in partial fulfillment of the requirements for the degree of Bachelor of Information Management (BIM), prescribed by the Faculty of Management, Tribhuvan University. Working together as a two-member team during our sixth semester, we received continuous encouragement, constructive advice, and technical guidance from several individuals to whom we remain sincerely grateful.

First and foremost, we express our heartfelt gratitude to our project supervisor, **[Supervisor's Full Name]**, for his/her invaluable guidance, timely feedback, and continuous motivation throughout the planning, analysis, design, implementation, and documentation phases of NagarSewa.

We would also like to thank **[Program Coordinator/Head Name]**, Program Coordinator, and the respected faculty members of **[Name of Campus/College]** for providing us with the academic environment, resources, and suggestions that strengthened the quality of our work.

We are thankful to the ward representatives and citizens of Godawari Municipality whose practical insights regarding municipal service grievances helped us shape realistic requirements and workflows for the system. Finally, we extend our sincere appreciation to our parents, families, and friends for their patience, moral support, and encouragement in completing this project on time.

**[Student 1 Full Name]**  
**[Student 2 Full Name]**

---

## ABSTRACT *(Page vi)*

**NagarSewa** is a web-based Digital Citizen Complaint Management System designed specifically for **Godawari Municipality, Lalitpur, Nepal**, which comprises 14 administrative wards. Traditional municipal grievance handling relies heavily on paper registers, in-person visits, and informal phone calls, resulting in delayed responses, lack of transparency, misrouted complaints, and limited accountability for both citizens and municipal officials.

To address these challenges, we designed and developed a role-based web application supporting four distinct user roles: **Citizen**, **Ward Officer**, **Department Staff**, and **Administrator**. Citizens can register online, submit complaints with category selection, priority level, photographic evidence, and interactive GPS map coordinates (using Leaflet.js and OpenStreetMap), track real-time complaint statuses, receive in-app notifications, and submit post-resolution feedback and ratings. Ward Officers review ward-specific complaints, assign them to concerned municipal departments, and verify completed work before closing cases. Department Staff claim assigned complaints, record field progress updates, upload proof images, and mark issues as resolved. Administrators oversee all 14 wards, manage user accounts, inspect audit logs, and generate printable, date-filtered municipal analytics reports covering ward-wise activity, department performance, completion rates, and monthly trends.

The system was developed using PHP, MySQL (with `mysqli` prepared statements), HTML5, CSS3, JavaScript, and Leaflet.js, incorporating essential security practices such as `password_hash()` (bcrypt) authentication, CSRF token protection, session-based role access control (RBAC), input validation, safe file-upload verification, and audit logging. Testing confirmed that the core complaint lifecycle, security boundaries, and analytics reporting operate reliably across modern browsers and devices. NagarSewa demonstrates how practical, open-source web technology can modernize local governance and improve service accountability in Nepalese municipalities.

**Keywords:** *E-Governance, Citizen Complaint Management, Godawari Municipality, Role-Based Access Control, PHP, MySQL, Web Application.*

---

## TABLE OF CONTENTS *(Page vii)*

*(Note: After pasting into Word and inserting figures/tables, use Word's **References → Table of Contents → Automatic Table** to populate exact final page numbers.)*

- Student's Declaration .......................................................................... ii
- Certificate from the Supervisor .......................................................... iii
- Approval Sheet ................................................................................... iv
- Acknowledgements .............................................................................. v
- Abstract .............................................................................................. vi
- Table of Contents .............................................................................. vii
- List of Figures .................................................................................... viii
- List of Tables ..................................................................................... ix
- List of Abbreviations ......................................................................... x
- **CHAPTER I: INTRODUCTION** .................................................... 1
  - 1.1 Background of the Project ............................................................ 1
  - 1.2 Problem Statement ....................................................................... 2
  - 1.3 Objectives .................................................................................... 3
  - 1.4 Review of Related Work and Literature ....................................... 3
  - 1.5 Development Methodology .......................................................... 4
  - 1.6 Scope and Limitations .................................................................. 6
  - 1.7 Report Organization .................................................................... 7
- **CHAPTER II: SYSTEM DEVELOPMENT PROCESS** ................... 8
  - 2.1 Analysis ....................................................................................... 8
    - 2.1.1 Requirement Analysis ........................................................... 8
    - 2.1.2 Feasibility Study ................................................................... 10
    - 2.1.3 Object-Oriented Modelling .................................................. 11
  - 2.2 Design .......................................................................................... 15
    - 2.2.1 User Interface Design ........................................................... 15
    - 2.2.2 Database Design and Object-Oriented Design Models .......... 16
  - 2.3 Implementation ............................................................................ 21
    - 2.3.1 Tools and Technologies Used .............................................. 21
    - 2.3.2 Module Description .............................................................. 22
    - 2.3.3 Testing ................................................................................. 24
- **CHAPTER III: CONCLUSION AND RECOMMENDATION** ......... 27
  - 3.1 Summary ...................................................................................... 27
  - 3.2 Conclusion .................................................................................... 27
  - 3.3 Recommendation ......................................................................... 28
- **REFERENCES** ................................................................................ 29
- **APPENDICES** ............................................................................... 30
  - Appendix A: Application Screenshots ............................................... 30
  - Appendix B: Godawari Municipality Wards & Sample Questionnaire .. 33
  - Appendix C: Two-Student Team Contribution Summary ..................... 34

---

## LIST OF FIGURES *(Page viii)*

- Figure 1.1: Organizational Structure of Godawari Municipality Complaint Handling
- Figure 1.2: Iterative SDLC Framework Used in NagarSewa
- Figure 2.1: Use Case Diagram of NagarSewa
- Figure 2.2: Activity Diagram of the Complaint Lifecycle
- Figure 2.3: Sequence Diagram for End-to-End Complaint Resolution
- Figure 2.4: Class Diagram of NagarSewa
- Figure 2.5: Entity-Relationship (ER) Diagram of NagarSewa
- Figure 2.6: Three-Tier System Architecture Diagram

---

## LIST OF TABLES *(Page ix)*

- Table 2.1: Functional Requirements by User Role
- Table 2.2: Schedule Feasibility (Project Timeline)
- Table 2.3: Schema Definition — `users`
- Table 2.4: Schema Definition — `wards`
- Table 2.5: Schema Definition — `departments`
- Table 2.6: Schema Definition — `complaint_categories`
- Table 2.7: Schema Definition — `complaints`
- Table 2.8: Schema Definition — `complaint_images`
- Table 2.9: Schema Definition — `complaint_assignments`
- Table 2.10: Schema Definition — `complaint_updates`
- Table 2.11: Schema Definition — `feedback`, `notifications`, and `audit_logs`
- Table 2.12: System and Validation Test Cases

---

## LIST OF ABBREVIATIONS *(Page x)*

| Abbreviation | Full Form |
| :--- | :--- |
| API | Application Programming Interface |
| BIM | Bachelor of Information Management |
| CRUD | Create, Read, Update, and Delete |
| CSRF | Cross-Site Request Forgery |
| CSS | Cascading Style Sheets |
| ERD | Entity-Relationship Diagram |
| GIS | Geographic Information System |
| GPS | Global Positioning System |
| HTML | HyperText Markup Language |
| HTTP | HyperText Transfer Protocol |
| IT | Information Technology |
| JSON | JavaScript Object Notation |
| MySQL | My Structured Query Language |
| OOP | Object-Oriented Programming |
| OWASP | Open Worldwide Application Security Project |
| PHP | PHP: Hypertext Preprocessor |
| RBAC | Role-Based Access Control |
| SDLC | Software Development Life Cycle |
| SQL | Structured Query Language |
| TU | Tribhuvan University |
| UI | User Interface |
| UML | Unified Modeling Language |
| URL | Uniform Resource Locator |
| XAMPP | Cross-Platform Apache, MariaDB, PHP, and Perl |

---

# CHAPTER I  
# INTRODUCTION

*(Start on new page — Arabic Page 1)*

## 1.1 Background of the Project

The IT 352 Project course is a core culmination requirement of the Bachelor of Information Management (BIM) program under the Faculty of Management, Tribhuvan University. It allows students to integrate theoretical and practical knowledge gained across previous semesters to plan, analyze, design, implement, and document a real-world software application. Working as a two-member team, we selected the domain of local e-governance because public service delivery directly affects everyday community life in Nepal.

Local governments in Nepal—operating under the federal governance framework—are the primary point of contact for citizens facing civic problems such as damaged roads, blocked drains, drinking water leaks, irregular waste collection, faulty streetlights, and sanitation issues. **Godawari Municipality**, located in Lalitpur District, Bagmati Province, spans **14 wards** (Ward 1: Godamchaur through Ward 14: Thaiba) covering both semi-urban settlements and rural communities. As population density and infrastructure demands rise, efficiently receiving, routing, tracking, and resolving public complaints across all 14 wards becomes increasingly important.

In most ward offices, grievances are still submitted verbally, over phone calls, or on paper registers. Citizens rarely receive a unique tracking reference, ward officers have limited visibility once an issue is forwarded to a technical department, and municipal administrators lack centralized data to compare ward performance or department workloads. **NagarSewa** (*Digital Citizen Complaint Management System*) was developed to digitize this entire complaint lifecycle inside one secure, transparent, role-based web platform tailored to Godawari Municipality.

**[INSERT FIGURE 1.1 HERE — see `docs/diagrams/fig-1-1-org-structure.mmd`]**  
*Figure 1.1: Organizational Structure of Godawari Municipality Complaint Handling*

## 1.2 Problem Statement

Existing manual complaint handling processes at the municipal and ward levels suffer from several operational and informational problems:

1. **Inconvenient and Paper-Based Submission:** Citizens must physically visit ward offices during office hours to report civic problems, often without receiving a formal receipt or tracking number.
2. **Lack of Visual and Location Evidence:** Verbal or written descriptions frequently lack photographs or accurate geographic coordinates, making it difficult for field teams to locate and assess the exact issue.
3. **Poor Status Transparency:** Once a complaint is registered, citizens have no reliable way to check whether it is under review, assigned, in progress, or resolved.
4. **Disconnected Ward-to-Department Coordination:** Forwarding complaints between ward offices and technical departments (e.g., Roads & Infrastructure, Water Supply & Sanitation, Waste Management, Street Lighting, Health & Public Welfare) manually causes delays, miscommunication, and unverified closures.
5. **Absence of Centralized Analytics and Accountability:** Municipal administrators lack structured ward-wise reports, department workload summaries, completion rates, and immutable audit trails to evaluate service quality and make data-driven decisions.

## 1.3 Objectives

### General Objective
The general objective of this project is to design, develop, and test a secure, role-based web application (**NagarSewa**) that digitizes and streamlines citizen complaint registration, routing, resolution tracking, verification, and administrative reporting for Godawari Municipality.

### Specific Objectives
1. To develop an accessible online portal where citizens can register, submit complaints with **photos and GPS map coordinates**, track progress in real time, receive notifications, and provide post-resolution feedback.
2. To implement **Role-Based Access Control (RBAC)** separating permissions for four user roles: Citizen, Ward Officer, Department Staff, and Administrator.
3. To establish a structured **complaint workflow** (`submitted` → `under_review` → `assigned` → `in_progress` → `resolved` → `closed` / `rejected`) enforcing ward-level assignment and post-resolution verification before closure.
4. To incorporate **in-app notifications and system audit logging** to promote transparency and accountability for user actions.
5. To build an **Administrator Reports & Analytics module** displaying date-filtered municipal summaries, completion rates, ward-wise comparisons across all 14 wards, department performance, and monthly submission trends with print support.
6. To enforce essential web security measures, including bcrypt password hashing, CSRF token validation, parameterized SQL queries, session protection, and safe file upload checks.

## 1.4 Review of Related Work and Literature

Digital grievance redressal systems are widely recognized as key instruments of transparent e-governance. In Nepal, national initiatives such as *Hello Sarkar* demonstrated how centralized complaint submission can connect citizens to government agencies through digital channels. At the municipal level, however, localized systems tailored to Nepal's **ward-and-department structure** remain essential because local infrastructure problems require ward-level screening and field verification.

From a software engineering perspective, **Sommerville (2016)** emphasizes that information systems serving multiple stakeholder groups must clearly define functional requirements, role boundaries, and maintainable data architectures prior to implementation. Similarly, **Pressman and Maxim (2015)** highlight the effectiveness of iterative and incremental development for web applications, allowing early validation of user workflows and continuous refinement through testing.

For system modeling and database design, **Dennis, Wixom, and Roth (2015)** establish UML diagrams (Use Case, Activity, Sequence, and Class diagrams) alongside Entity-Relationship Diagrams (ERDs) as standard techniques to bridge business requirements and software design. On the security side, the **OWASP Foundation (2021)** identifies broken access control, injection attacks, cryptographic failures, and cross-site request forgery as critical web application risks. NagarSewa directly addresses these lessons through strict server-side role verification (`requireRole`), `mysqli` prepared statements, `password_hash()` hashing, CSRF verification tokens, and path/MIME validation for uploaded complaint images.

## 1.5 Development Methodology

We adopted an **Iterative Software Development Life Cycle (SDLC)** model combined with structured object-oriented analysis and design. An iterative approach suited our two-student team because it allowed us to build the database and authentication core first, incrementally add each role portal (Citizen → Ward Officer → Department Staff → Admin), and test workflows continuously after each iteration.

**[INSERT FIGURE 1.2 HERE — see `docs/diagrams/fig-1-2-sdlc-framework.mmd`]**  
*Figure 1.2: Iterative SDLC Framework Used in NagarSewa*

The four phases executed across our project schedule were:
1. **Project Initiation & Planning:** Problem identification at the municipal level, defining objectives and scope, preparing the proposal, and dividing responsibilities between the two team members.
2. **Analysis & Design:** Gathering primary and secondary requirements, designing UML diagrams (Use Case, Activity, Sequence, Class), constructing the normalized MySQL ERD, and planning responsive dashboard layouts.
3. **Iterative Implementation:** Developing modules incrementally using PHP, MySQL, HTML, CSS, JavaScript, and Leaflet.js, securing forms and routes, and maintaining source control via Git and GitHub.
4. **Testing, Review & Closure:** Running unit, integration, validation, and role-security tests; refining UI/UX issues; preparing sample municipal data; and compiling the final IT 352 project report and defense presentation.

### Data Collection Methods
- **Primary Data:** Informal discussions and requirement-gathering questionnaires with local residents and ward-level stakeholders regarding how civic complaints are currently reported, assigned, and followed up (sample questionnaire included in Appendix B).
- **Secondary Data:** Municipal administrative structures (Godawari Municipality's 14 wards), e-governance literature, PHP/MySQL/Leaflet.js official documentation, and OWASP security guidelines.
- **Observation:** Studying practical pain points in complaint tracking, photo documentation, and department hand-offs to define realistic statuses and validation rules.

## 1.6 Scope and Limitations

### Scope
- Covers all **14 wards** of Godawari Municipality, Lalitpur.
- Supports **four distinct portals**: Citizen, Ward Officer, Department Staff, and Administrator.
- Enables citizen complaint submission with category, priority (`low`, `medium`, `high`, `urgent`), description, location text, photo uploads, and interactive Leaflet.js GPS pin selection.
- Provides ward-level assignment to municipal departments, progress tracking timeline with photos, ward verification before closure, citizen feedback (1–5 rating and comment), in-app notifications, audit logs, and printable date-filtered reports.

### Limitations
- Notifications are currently **in-app only**; SMS and external email alerts are not yet integrated.
- The interface is currently available in **English only** (Nepali Unicode/bilingual support is planned for future enhancement).
- Complaint prioritization and assignment rely on human ward-officer review rather than automated SLA escalation timers.
- The system is developed as a web application accessed through browsers rather than a dedicated native Android/iOS mobile app.
- Live deployment requires a properly configured web server, HTTPS/SSL certificate, and scheduled database backup strategy outside the local XAMPP development setup.

## 1.7 Report Organization

This report is organized into three chapters following the Tribhuvan University IT 352 guidelines:
- **Chapter I: Introduction** presents the background, Godawari Municipality context, problem statement, objectives, literature review, methodology, scope, and limitations.
- **Chapter II: System Development Process** covers requirement analysis, feasibility study, UML object-oriented modeling, UI and database design, implementation tools, module descriptions, and testing.
- **Chapter III: Conclusion and Recommendation** summarizes the project outcomes, discusses key conclusions and lessons learned by our team, and recommends future enhancements.

---

# CHAPTER II  
# SYSTEM DEVELOPMENT PROCESS

*(Start on new page)*

## 2.1 Analysis

### 2.1.1 Requirement Analysis

Requirement analysis identified both **functional** (what the system must do) and **non-functional** (quality and constraint) requirements across all four user groups.

#### Functional Requirements

**Table 2.1: Functional Requirements by User Role**

| Actor / Role | ID | Functional Requirement |
| :--- | :--- | :--- |
| **All Users** | FR-01 | Authenticate securely with email and password; redirect to role-specific dashboard. |
| **All Users** | FR-02 | Log out safely via CSRF-protected POST request destroying the session. |
| **Citizen** | FR-03 | Self-register an account selecting name, email, phone, address, ward (1–14), and password. |
| **Citizen** | FR-04 | Submit a complaint with title, category, description, ward, location, priority, optional images, and optional GPS coordinates via interactive map. |
| **Citizen** | FR-05 | View personal complaint history with search/status filters and inspect detailed progress timelines and Google Maps links. |
| **Citizen** | FR-06 | Receive and mark in-app notifications as read (individually or all at once). |
| **Citizen** | FR-07 | Submit feedback (rating 1–5 and comment) once a complaint is resolved/closed. |
| **Ward Officer** | FR-08 | View dashboard statistics and complaints belonging only to their assigned ward. |
| **Ward Officer** | FR-09 | Assign `submitted`/`under_review` complaints to an active municipal department with an assignment note. |
| **Ward Officer** | FR-10 | Verify `resolved` complaints and either approve/close them or send them back if unresolved. |
| **Ward Officer** | FR-11 | View and manage ward-specific notifications. |
| **Department Staff** | FR-12 | View dashboard and complaints assigned to their department. |
| **Department Staff** | FR-13 | Claim unassigned department complaints and post status updates (`in_progress`, `resolved`) with messages and optional proof photos. |
| **Department Staff** | FR-14 | View and manage department notifications. |
| **Administrator** | FR-15 | Monitor municipality-wide KPIs across all 14 wards, recent complaints, and monthly totals. |
| **Administrator** | FR-16 | Search and filter all complaints by text, status, and ward; view complete complaint history and feedback. |
| **Administrator** | FR-17 | View user accounts and create Ward Officer / Department Staff accounts (plus initial Admin setup page). |
| **Administrator** | FR-18 | Generate printable, date-filtered Reports & Analytics (overview cards, completion rate, 14-ward breakdown, department performance, monthly trends). |
| **Administrator** | FR-19 | Inspect paginated, searchable system Audit Logs tracking critical actions, users, entities, IPs, and timestamps. |

#### Non-Functional Requirements
- **Security:** Passwords hashed using bcrypt (`password_hash()` / `password_verify()`); CSRF tokens required on all state-changing POST forms; server-side role authorization (`requireRole()`); SQL injection prevention via `mysqli` prepared statements; XSS prevention via output escaping (`htmlspecialchars()`); strict path and MIME checks on uploaded photos.
- **Usability:** Clean, responsive sidebar-and-card portal layout usable on both desktop monitors and mobile screens with clear status badges and inline validation messages.
- **Performance:** Indexed relational queries, paginated audit log and notification lists, and lightweight CSS/JS assets for fast page loading on modest municipal hardware and bandwidth.
- **Reliability & Maintainability:** Modular PHP directory separation (`config/`, `includes/`, `citizen/`, `ward/`, `department/`, `admin/`, `assets/`) and database transactions for multi-step operations such as complaint submission, assignment, and verification.
- **Compatibility:** Supports all modern browsers (Chrome, Firefox, Edge, Safari) without requiring browser plugins.

### 2.1.2 Feasibility Study

1. **Technical Feasibility:** The project relies exclusively on mature, open-source technologies—PHP, MySQL/MariaDB, Apache (via XAMPP), HTML5, CSS3, JavaScript, and Leaflet.js (OpenStreetMap). Standard office computers and web hosting easily meet hardware requirements. Hence, the system is technically feasible.
2. **Operational Feasibility:** The interface mirrors familiar municipal concepts (wards, departments, tracking numbers, status updates, printable reports). Staff require minimal training because role-specific menus display only actions relevant to their responsibilities. Thus, it is operationally feasible.
3. **Economic Feasibility:** All development tools, libraries, and database software are free and open source, eliminating licensing fees. Hardware costs are negligible since existing campus/municipal computers and smartphones suffice, while long-term benefits include reduced paper usage, faster complaint handling, and improved citizen trust.
4. **Schedule Feasibility:** Breaking development into iterative milestones allowed both team members to finish the system and documentation within the BIM sixth-semester academic calendar.

**Table 2.2: Schedule Feasibility (Project Timeline)**

| Phase / Activity | Duration | Responsible Member(s) | Status |
| :--- | :---: | :--- | :---: |
| Proposal, Planning & Requirement Gathering | Weeks 1–2 | Student 1 & Student 2 | Completed |
| UML Modelling, ERD & UI Wireframing | Weeks 3–4 | Student 1 & Student 2 | Completed |
| Database Setup, Auth, Security & Core Layout | Weeks 5–6 | Student 1 (Lead), Student 2 | Completed |
| Citizen Portal (Forms, Uploads, Leaflet Map) | Weeks 7–8 | Student 2 (Lead), Student 1 | Completed |
| Ward Officer & Department Staff Portals | Weeks 9–10 | Student 1 & Student 2 | Completed |
| Admin Portal, Reports & Audit Logs | Weeks 11–12 | Student 1 (Lead), Student 2 | Completed |
| Testing, Bug Fixing & Final Documentation | Weeks 13–14 | Student 1 & Student 2 | Completed |

### 2.1.3 Object-Oriented Modelling

#### Use Case Diagram
The Use Case Diagram illustrates interactions between the four external actors (**Citizen**, **Ward Officer**, **Department Staff**, and **Administrator**) and the core services inside NagarSewa.

**[INSERT FIGURE 2.1 HERE — see `docs/diagrams/fig-2-1-use-case.mmd`]**  
*Figure 2.1: Use Case Diagram of NagarSewa*

#### Activity Diagram
The Activity Diagram traces the dynamic flow of a complaint from initial citizen submission through ward screening, department execution, ward verification, closure or rework, and citizen feedback.

**[INSERT FIGURE 2.2 HERE — see `docs/diagrams/fig-2-2-activity.mmd`]**  
*Figure 2.2: Activity Diagram of the Complaint Lifecycle*

#### Sequence Diagram
The Sequence Diagram depicts the chronological exchange of messages among the **Citizen**, **NagarSewa System**, **Ward Officer**, **Department Staff**, and **Database** during an end-to-end complaint lifecycle.

**[INSERT FIGURE 2.3 HERE — see `docs/diagrams/fig-2-3-sequence.mmd`]**  
*Figure 2.3: Sequence Diagram for End-to-End Complaint Resolution*

---

## 2.2 Design

### 2.2.1 User Interface Design

The user interface follows a consistent, government-appropriate navy-and-slate palette (`#123b63` / `#17628a` headers, clean white cards, subtle borders, color-coded status badges). Shared layout components (`includes/header.php` and `includes/footer.php`) render a collapsible left sidebar with role-specific navigation, a top header bar showing page title, user avatar, role label, and CSRF-protected logout button, and a responsive main content area.

Key screens designed include:
1. **Authentication Screens (`login.php`, `citizen/register.php`):** Split-card modern authentication pages displaying municipality branding, clear validation alerts, and ward selection for citizen signup.
2. **Citizen Portal (`citizen/*.php`):** Dashboard with personal complaint counts and quick actions; complaint submission form with drag/file-select photo previews and an embedded Leaflet.js map with browser geolocation; searchable complaint list; detailed view with photos, Google Maps link, timeline, and feedback form; paginated notifications.
3. **Ward Officer Portal (`ward/*.php`):** Ward-scoped dashboard highlighting items awaiting verification; filterable complaint table; complaint detail view; department assignment form; resolution verification page.
4. **Department Staff Portal (`department/*.php`):** Department workload dashboard; assigned complaint filters; detail screen enabling staff to claim complaints, post progress messages, attach field photos, and mark cases resolved.
5. **Administrator Portal (`admin/*.php`):** Municipality overview dashboard; global complaint management across 14 wards; user management and staff account creation (`create-user.php`, initial `create-admin.php`); printable date-filtered Reports & Analytics (`reports.php`); paginated Audit Logs (`audit-logs.php`).

*(Embed actual screenshots of these screens in Appendix A.)*

### 2.2.2 Database Design and Object-Oriented Design Models

#### Class Diagram
**[INSERT FIGURE 2.4 HERE — see `docs/diagrams/fig-2-4-class.mmd`]**  
*Figure 2.4: Class Diagram of NagarSewa*

#### Entity-Relationship (ER) Diagram
**[INSERT FIGURE 2.5 HERE — see `docs/diagrams/fig-2-5-er-diagram.mmd`]**  
*Figure 2.5: Entity-Relationship (ER) Diagram of NagarSewa*

#### Three-Tier System Architecture
**[INSERT FIGURE 2.6 HERE — see `docs/diagrams/fig-2-6-architecture.mmd`]**  
*Figure 2.6: Three-Tier System Architecture Diagram*

#### Relational Database Schema (Data Dictionary)

**Table 2.3: Schema Definition — `users`**

| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | INT | PK, AUTO_INCREMENT | Unique user identifier |
| `full_name` | VARCHAR(150) | NOT NULL | User's full name |
| `email` | VARCHAR(150) | UNIQUE, NOT NULL | Login email address |
| `phone` | VARCHAR(20) | NOT NULL | Contact phone number |
| `password_hash` | VARCHAR(255) | NOT NULL | Bcrypt-hashed password |
| `role` | ENUM | NOT NULL | `admin`, `citizen`, `ward_officer`, `department_staff` |
| `ward_id` | INT | FK → `wards.id`, NULL | Assigned ward (citizens & ward officers) |
| `department_id` | INT | FK → `departments.id`, NULL | Assigned department (department staff) |
| `address` | VARCHAR(255) | NOT NULL | Residential or office address |
| `status` | ENUM | DEFAULT `'active'` | `active` / `inactive` |
| `created_at` | DATETIME | DEFAULT CURRENT_TIMESTAMP | Registration timestamp |

**Table 2.4: Schema Definition — `wards`**

| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | INT | PK, AUTO_INCREMENT | Ward ID (1–14) |
| `ward_number` | INT | UNIQUE, NOT NULL | Municipal ward number |
| `ward_name` | VARCHAR(100) | NOT NULL | Ward name (e.g., Godamchaur, Godawari, Thecho) |
| `is_active` | TINYINT(1) | DEFAULT 1 | Active status flag |

**Table 2.5: Schema Definition — `departments`**

| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | INT | PK, AUTO_INCREMENT | Department ID |
| `department_name` | VARCHAR(150) | NOT NULL | Municipal department name |
| `is_active` | TINYINT(1) | DEFAULT 1 | Active status flag |

**Table 2.6: Schema Definition — `complaint_categories`**

| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | INT | PK, AUTO_INCREMENT | Category ID |
| `category_name` | VARCHAR(120) | NOT NULL | Issue category (e.g., Road & Drainage, Drinking Water) |
| `is_active` | TINYINT(1) | DEFAULT 1 | Active status flag |

**Table 2.7: Schema Definition — `complaints`**

| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | INT | PK, AUTO_INCREMENT | Complaint ID |
| `complaint_number` | VARCHAR(40) | UNIQUE, NOT NULL | Public tracking number (e.g., `NS-20261201-A87ED6FB`) |
| `citizen_id` | INT | FK → `users.id`, NOT NULL | Submitting citizen |
| `ward_id` | INT | FK → `wards.id`, NOT NULL | Target ward (1–14) |
| `category_id` | INT | FK → `complaint_categories.id` | Selected category |
| `title` | VARCHAR(200) | NOT NULL | Short complaint title |
| `description` | TEXT | NOT NULL | Detailed issue description |
| `location` | VARCHAR(255) | NOT NULL | Landmark / street address |
| `image_path` | VARCHAR(255) | NULL | Primary uploaded complaint photo path |
| `latitude` | DECIMAL(10,7) | NULL | GPS latitude coordinate |
| `longitude` | DECIMAL(10,7) | NULL | GPS longitude coordinate |
| `priority` | ENUM | DEFAULT `'medium'` | `low`, `medium`, `high`, `urgent` |
| `status` | ENUM | DEFAULT `'submitted'` | `submitted`, `under_review`, `assigned`, `in_progress`, `resolved`, `closed`, `rejected` |
| `created_at` | DATETIME | NOT NULL | Submission timestamp |
| `updated_at` | DATETIME | NOT NULL | Last modification timestamp |

**Table 2.8: Schema Definition — `complaint_images`**

| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | INT | PK, AUTO_INCREMENT | Image record ID |
| `complaint_id` | INT | FK → `complaints.id` | Linked complaint |
| `image_path` | VARCHAR(255) | NOT NULL | Relative path under `uploads/complaints/` |
| `created_at` | DATETIME | NOT NULL | Upload timestamp |

**Table 2.9: Schema Definition — `complaint_assignments`**

| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | INT | PK, AUTO_INCREMENT | Assignment record ID |
| `complaint_id` | INT | FK → `complaints.id` | Assigned complaint |
| `department_id` | INT | FK → `departments.id` | Assigned department |
| `assigned_to` | INT | FK → `users.id`, NULL | Claiming staff member |
| `assigned_by` | INT | FK → `users.id`, NULL | Ward officer or admin |
| `assignment_note` | TEXT | NULL | Instructions for department |
| `assigned_at` | DATETIME | NOT NULL | Assignment timestamp |

**Table 2.10: Schema Definition — `complaint_updates`**

| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | INT | PK, AUTO_INCREMENT | Update record ID |
| `complaint_id` | INT | FK → `complaints.id` | Related complaint |
| `updated_by` | INT | FK → `users.id` | User recording the update |
| `old_status` | VARCHAR(30) | NULL | Previous complaint status |
| `new_status` | VARCHAR(30) | NOT NULL | New complaint status |
| `update_message` | TEXT | NULL | Progress remark / verification note |
| `image_path` | VARCHAR(255) | NULL | Optional field progress photo |
| `created_at` | DATETIME | NOT NULL | Timestamp of update |

**Table 2.11: Schema Definition — `feedback`, `notifications`, and `audit_logs`**

| Table | Key Columns | Purpose |
| :--- | :--- | :--- |
| `feedback` | `id` (PK), `complaint_id` (FK), `citizen_id` (FK), `rating` (1–5), `comment`, `created_at` | Stores citizen satisfaction ratings and comments after resolution. |
| `notifications` | `id` (PK), `user_id` (FK), `title`, `message`, `is_read` (0/1), `created_at` | Delivers real-time in-app alerts to citizens, ward officers, and staff. |
| `audit_logs` | `id` (PK), `actor_user_id` (FK, NULL), `action`, `entity_type`, `entity_id`, `details`, `ip_address`, `created_at` | Records security-relevant and administrative system activities. |

---

## 2.3 Implementation

### 2.3.1 Tools and Technologies Used

- **Backend Language:** PHP (`mysqli` extension with prepared statements, sessions, `password_hash()` / `password_verify()`, and transaction management) — *note: hosted preview environments may run an equivalent Node.js/Express compatibility layer, while the original academic codebase is PHP/MySQL*.
- **Database:** MySQL / MariaDB relational database enforcing foreign key relationships across 11 normalized tables.
- **Frontend:** HTML5, custom CSS3 (`assets/css/app.css`, `assets/css/auth.css`), and vanilla JavaScript (`assets/js/app.js`) for sidebar toggling, alert dismissal, confirmation prompts, and file preview handling.
- **Mapping & Geolocation:** Leaflet.js with OpenStreetMap tiles and HTML5 Geolocation API for interactive complaint pin placement, plus direct Google Maps link generation on detail pages.
- **Local Server Environment:** Apache HTTP Server and MySQL via XAMPP, with `.htaccess` hardening inside `uploads/complaints/`.
- **Development & Collaboration Tools:** Visual Studio Code, Git & GitHub (`anuzop123-maker/nagarsewa`), Google Chrome Developer Tools, Draw.io / Mermaid for UML/ERD diagrams, and Microsoft Word for report formatting.

### 2.3.2 Module Description

1. **Authentication & Security Module (`login.php`, `logout.php`, `includes/auth.php`):** Manages credential verification, session regeneration, CSRF token generation/verification, role-based redirect routing, `requireRole()` middleware guards, and `logAudit()` tracking.
2. **Citizen Module (`citizen/`):** Handles self-registration (`register.php`), personal dashboard (`dashboard.php`), complaint submission with multi-image upload and Leaflet.js GPS pinpointing (`submit-complaint.php`), searchable complaint list (`my-complaints.php`), detailed timeline/feedback view (`complaint-details.php`), and paginated notifications (`notifications.php`).
3. **Ward Officer Module (`ward/`):** Provides ward-specific overview metrics (`dashboard.php`), ward-filtered complaint management (`complaints.php`), detailed view with photo gallery and map link (`complaint-details.php`), department assignment with notes (`assign-complaint.php`), resolution verification (`verify-resolution.php`), and notifications (`notifications.php`).
4. **Department Staff Module (`department/`):** Displays assigned workload metrics (`dashboard.php`), filterable department queue (`complaints.php`), complaint action screen allowing staff to claim complaints, post `in_progress` or `resolved` updates, and upload proof images (`complaint-details.php`), and notifications (`notifications.php`).
5. **Administrator Module (`admin/`):** Presents municipality-wide statistics (`dashboard.php`), global complaint inspection across 14 wards (`complaints.php`, `complaint-details.php`), user listing and account creation (`users.php`, `create-user.php`, initial `create-admin.php`), date-filtered printable analytics (`reports.php`), and paginated audit trail (`audit-logs.php`).

### 2.3.3 Testing

Both **unit testing** (individual form validation, authentication, CSRF checks, and helper functions) and **system/validation testing** (full complaint lifecycle across all four roles) were conducted. Bugs identified during development—such as role redirection mismatches, duplicate email handling, invalid ward filtering, and oversized photo uploads—were resolved before final review.

**Table 2.12: System and Validation Test Cases**

| TC ID | Scenario / Module | Test Input / Action | Expected Result | Status |
| :---: | :--- | :--- | :--- | :---: |
| TC-01 | Login — Invalid Credentials | Wrong email or password | Error message displayed; session not created. | Pass |
| TC-02 | Login — Valid Role Redirect | Valid credentials for each of 4 roles | Redirected to respective role dashboard (`admin`, `ward`, `department`, `citizen`). | Pass |
| TC-03 | RBAC — Unauthorized Access | Citizen opens `/admin/dashboard.php` directly | Access blocked and redirected; no admin data exposed. | Pass |
| TC-04 | CSRF Protection | Submit POST form with missing/invalid CSRF token | Request rejected with invalid request error. | Pass |
| TC-05 | Citizen Registration — Duplicate Email | Register using an existing email | Validation error shown; duplicate record prevented. | Pass |
| TC-06 | Complaint Submission — Valid Data | Title, category, ward, photo, and GPS pin | Unique `NS-...` tracking number generated; status set to `submitted`. | Pass |
| TC-07 | Photo Upload Validation | Upload non-image or oversized file | Rejected safely with clear user-facing error message. | Pass |
| TC-08 | Ward Isolation | Ward 3 officer accesses Ward 12 complaint URL | Blocked; officer only sees Ward 3 records. | Pass |
| TC-09 | Ward Assignment | Ward Officer assigns `submitted` complaint to Roads Dept | Status changes to `assigned`; history, notification & audit log created. | Pass |
| TC-10 | Department Claim & Resolution | Staff claims complaint, marks `in_progress`, then `resolved` | Timeline updated; ward officer notified for verification. | Pass |
| TC-11 | Ward Verification & Feedback | Ward Officer verifies/closes; citizen submits 5-star rating | Status becomes `closed`; feedback saved and visible to Admin. | Pass |
| TC-12 | Admin Reports & Audit Logs | Filter `reports.php` by invalid range (`from > to`), then valid range | Invalid range displays error; valid range renders accurate 14-ward, dept & monthly stats; print hides sidebar/filters. | Pass |

---

# CHAPTER III  
# CONCLUSION AND RECOMMENDATION

*(Start on new page)*

## 3.1 Summary

This project, **NagarSewa**, was developed to solve practical limitations in manual civic complaint handling at **Godawari Municipality, Lalitpur**. Working collaboratively as a two-student BIM team, we followed an iterative SDLC methodology spanning requirement gathering, UML and ER modeling, normalized database construction, responsive UI design, secure backend coding, and systematic testing.

The resulting web application unites all four municipal stakeholders—citizens, ward officers, department staff, and administrators—around a transparent, auditable workflow covering all 14 wards. Citizens gain convenient online complaint filing with photographic and GPS evidence; ward officers and department staff coordinate cleanly through status transitions, notes, and notifications; and administrators monitor performance through date-filtered analytics reports and audit logs.

## 3.2 Conclusion

Developing NagarSewa bridged the gap between classroom concepts in database management, software engineering, web programming, and information security, and the realities of building a multi-role municipal application. Implementing end-to-end features such as CSRF protection, bcrypt hashing, prepared statements, file upload validation, interactive mapping, and printable analytics strengthened our technical competence significantly.

Equally important, working as a two-student team taught us practical project management skills—breaking down requirements into clear modules, integrating code cleanly via Git and GitHub, debugging edge cases across user roles, communicating effectively, and balancing academic deadlines. Despite real-world development challenges, NagarSewa successfully fulfills all stated project objectives and demonstrates a practical digital solution suitable for local governance in Nepal.

## 3.3 Recommendation

To further strengthen NagarSewa for full-scale municipal deployment, we recommend the following future enhancements:

1. **SMS and Email Notifications:** Integrate SMS gateways (widely used in Nepal) and SMTP email alerts so citizens without continuous internet access receive status updates immediately.
2. **Bilingual Interface (Nepali & English):** Add full Nepali Unicode localization so non-English-speaking residents across all 14 wards can use the portal comfortably.
3. **SLA Timers and Automatic Escalation:** Introduce expected resolution deadlines per category/priority and automatically notify administrators when complaints remain overdue.
4. **Geographic Complaint Heatmaps:** Extend the Leaflet.js integration on the admin analytics dashboard to visualize recurring complaint hotspots across Godawari Municipality.
5. **Progressive Web App / Mobile Application:** Package the citizen and field-staff workflows as a mobile app or installable PWA with camera capture and offline draft saving.
6. **Production Hardening & Cloud Backup:** Deploy behind HTTPS with strong environment-managed secrets, automated daily database backups, rate limiting, and role-based monitoring.

---

# REFERENCES

*(APA 7th Edition — New Page)*

Dennis, A., Wixom, B. H., & Roth, R. M. (2015). *System analysis and design* (6th ed.). John Wiley & Sons.

Leaflet. (n.d.). *Leaflet documentation: An open-source JavaScript library for interactive maps*. https://leafletjs.com/reference.html

MySQL. (n.d.). *MySQL 8.0 reference manual*. Oracle Corporation. https://dev.mysql.com/doc/refman/8.0/en/

OWASP Foundation. (2021). *OWASP Top 10: The ten most critical web application security risks*. https://owasp.org/Top10/

PHP Documentation Group. (n.d.). *PHP manual*. The PHP Group. https://www.php.net/manual/en/

Pressman, R. S., & Maxim, B. R. (2015). *Software engineering: A practitioner's approach* (8th ed.). McGraw-Hill Education.

Sommerville, I. (2016). *Software engineering* (10th ed.). Pearson Education.

---

# APPENDICES

*(New Page)*

## Appendix A: Application Screenshots Checklist
Attach clear screenshots captured from your running NagarSewa app in this order:
1. Figure A.1: Login Page (`login.php`)
2. Figure A.2: Citizen Registration Page (`citizen/register.php`)
3. Figure A.3: Citizen Dashboard (`citizen/dashboard.php`)
4. Figure A.4: Submit Complaint Page with Leaflet.js Map & Photo Preview (`citizen/submit-complaint.php`)
5. Figure A.5: Citizen Complaint Details & Feedback (`citizen/complaint-details.php`)
6. Figure A.6: Ward Officer Dashboard & Assignment Page (`ward/dashboard.php`, `ward/assign-complaint.php`)
7. Figure A.7: Ward Resolution Verification Page (`ward/verify-resolution.php`)
8. Figure A.8: Department Staff Dashboard & Progress Update (`department/dashboard.php`, `department/complaint-details.php`)
9. Figure A.9: Administrator Dashboard & User Management (`admin/dashboard.php`, `admin/users.php`)
10. Figure A.10: Reports & Analytics Page — 14 Wards, Department & Monthly Trend (`admin/reports.php`)
11. Figure A.11: Audit Logs Page (`admin/audit-logs.php`)

## Appendix B: Godawari Municipality Wards & Sample Requirement Questionnaire

**14 Wards Covered by NagarSewa:**
1. Godamchaur  |  2. Bishankhunarayan  |  3. Godawari  |  4. Badikhel  |  5. Lele  |  6. Tikabhairav  |  7. Devichaur  |  8. Dukuchhap  |  9. Champi  |  10. Pyanggaun  |  11. Kushlechaur  |  12. Thecho  |  13. Jharuwarasi  |  14. Thaiba

**Sample Interview Questionnaire Used for Requirement Gathering:**
1. How do citizens currently submit civic complaints (e.g., road damage, water leaks, waste) to the ward office?
2. Are citizens given a unique tracking number or receipt to check complaint progress?
3. How are complaints forwarded from the ward office to the relevant technical department?
4. What difficulties arise when citizens describe an issue without photographs or exact GPS location?
5. How does the ward office confirm that a complaint has genuinely been resolved before closing it?
6. What summary statistics or reports are most helpful for municipal administrators?

## Appendix C: Two-Student Team Contribution Summary

| Module / Project Task | Primary Owner | Supporting Member |
| :--- | :--- | :--- |
| Proposal, Literature Review & Requirement Analysis | Student 1 & Student 2 | Equal Joint Effort |
| UML Diagrams (Use Case, Activity, Sequence, Class) & ERD | Student 2 (Lead) | Student 1 |
| Database Schema, Auth, RBAC, CSRF & Audit Logging | Student 1 (Lead) | Student 2 |
| Citizen Portal (Submission, Photo Upload, Leaflet GPS Map, Feedback) | Student 2 (Lead) | Student 1 |
| Ward Officer Portal (Screening, Assignment, Verification) | Student 1 & Student 2 | Equal Joint Effort |
| Department Staff Portal (Claiming, Progress Updates, Proof Photos) | Student 2 (Lead) | Student 1 |
| Admin Portal, Reports & Analytics, Audit Logs UI | Student 1 (Lead) | Student 2 |
| Testing, Debugging, Report Formatting & Defense Slides | Student 1 & Student 2 | Equal Joint Effort |

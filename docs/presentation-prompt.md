# NagarSewa — Full 5-Slide Presentation Prompt

Copy and paste the prompt inside the code block below into **Gamma**, **Canva Magic Design**, **PowerPoint Copilot**, or **Google Slides AI**.

```text
Create a clean, professional, academic 5-slide PowerPoint presentation for a Tribhuvan University (Faculty of Management) BIM 6th Semester IT 352 Final Project Defense.

Project Title: NagarSewa — Digital Citizen Complaint Management System for Godawari Municipality, Lalitpur
Team: 2 Students — [Student 1 Name] & [Student 2 Name]
Supervisor: [Supervisor Name] | College: [College Name]

Visual Theme:
- Clean civic/government palette: Deep Navy (#123b63), Teal Blue (#17628a), crisp white backgrounds, slate gray body text (#334155), minimal clutter.
- Strong visual hierarchy, concise bullet points (max 10–12 words per bullet), icons, and clear space for diagrams/screenshots.
- Exactly 5 slides — NO extra filler slides.

SLIDE 1 — INTRODUCTION
- Title banner: "NagarSewa: Digital Citizen Complaint Management System"
- Subtitle: "Godawari Municipality, Lalitpur (14 Wards) | BIM 6th Sem (IT 352) Group Project"
- Presenters: [Student 1 Name] & [Student 2 Name] | Supervisor: [Supervisor Name]
- Problem (3 short bullets):
  • Paper registers & walk-in visits delay civic issue reporting
  • Citizens lack tracking IDs, photo/GPS evidence, and status updates
  • Administrators lack ward-wise analytics and accountability trails
- Objectives & Scope (3 short bullets):
  • 4 role-based portals: Citizen, Ward Officer, Department Staff, Admin
  • End-to-end digital lifecycle from submission to verified closure
  • Covers all 14 wards with printable analytics and audit logs
- Visual: Clean municipality badge / NS logo card + hero screenshot of Login or Admin Dashboard.

SLIDE 2 — TASKS AND ACTIVITIES
- Left Column — Development & Core Tasks:
  • Iterative SDLC: Planning → UML/ERD Design → Build → Testing
  • Built with PHP, MySQL (11 tables), HTML/CSS/JS & Leaflet.js GPS Map
  • Implemented security: bcrypt, CSRF tokens, RBAC & prepared statements
  • Key Modules: Photo/GPS complaint form, Ward assignment & verification, Department progress updates, Notifications, 14-ward Reports & Audit Logs
  • Testing: 12 system, validation & security test cases passed
- Right Column — System Diagrams (insert exported images from docs/diagrams/):
  • Complaint Lifecycle Activity Diagram (fig-2-2-activity.mmd)
  • 3-Tier System Architecture Diagram (fig-2-6-architecture.mmd)
- Small footer strip showing team split: Student 1 (Auth/RBAC, Admin, Reports, DB) | Student 2 (Citizen/Map, Dept, UML/ERD, UI).

SLIDE 3 — LESSONS AND EXPERIENCE
- Layout: 3 clean icon cards across the slide:
  1. Technical Skills Learned:
     • Designing normalized 11-table MySQL schemas & SQL reporting queries
     • Implementing real-world web security (RBAC, CSRF, safe file uploads)
     • Integrating Leaflet.js maps, geolocation & printable CSS analytics
  2. Real-World Governance Insight:
     • Saw how ward-level verification improves trust over direct closures
     • Learned the value of audit trails and role isolation in public systems
  3. Teamwork & Project Management:
     • Dividing modules cleanly between 2 members & coordinating via Git/GitHub
     • Running iterative testing and documenting requirements clearly

SLIDE 4 — DIFFICULTIES FACED (AND HOW WE SOLVED THEM)
- Layout: Clean 2-column "Challenge → Solution" table or 4 paired cards:
  1. Strict Role & Ward Isolation → Built centralized requireRole() & ward-ID checks on every query
  2. Safe Photo Uploads & GPS Coordinates → Added MIME/size/path validation + Leaflet pin fallback with text location
  3. Multi-Step Status Workflow Consistency → Used DB transactions, status transition guards & automatic notifications
  4. Accurate Department/Ward Analytics → Grouped complaints by latest assignment to avoid double counting after reassignments

SLIDE 5 — CONCLUSION & FUTURE ENHANCEMENTS
- Left — Summary & Conclusion:
  • Successfully digitized civic complaint management for Godawari Municipality's 14 wards
  • Delivers transparency for citizens, smoother coordination for staff, and data-driven reporting for admins
  • Strengthened our practical engineering, security, and teamwork readiness
- Right — Future Recommendations:
  • SMS & Email alerts for offline citizens
  • Bilingual Nepali Unicode & English UI
  • SLA escalation timers & GPS hotspot heatmaps
  • Mobile app / PWA with HTTPS cloud deployment & daily backups
- Bottom CTA Banner: "Thank You! Questions & Live Demo" — Include demo roles note (Admin, Ward Officer, Dept Staff, Citizen).
```

## Recommended Speaking Split (~6 Minutes Total)

- **Student 1 (3 min):** Slide 1 (*Introduction*), first half of Slide 2 (*Database, Security, Admin/Reports*), and Slide 4 (*Challenges 1 & 4*).
- **Student 2 (3 min):** Second half of Slide 2 (*Citizen Portal, Leaflet Map, Diagrams*), Slide 3 (*Lessons & Experience*), Slide 4 (*Challenges 2 & 3*), and Slide 5 (*Conclusion & Demo transition*).

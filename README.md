# CampusTask: A University-Based Student Freelance Task Marketplace

**Course:** CSE 2291 — Database Management System (DBMS)  
**Group:** Group 12  
**Team Size:** 2 Members  
**Team Members:**
- **Person A:** Shanti Akter Bithi (Student ID: `41240202292`)
- **Person B:** Joynob Akter Yesmin (Student ID: `41240202291`)

**Tech Stack:** Plain PHP 8 (PDO), MySQL / MariaDB, Vanilla HTML5 / CSS3 / JavaScript, XAMPP  
**UI Theme:** Midnight Navy + Champagne Gold (`Poppins` Typography)  
**Local URL:** `http://localhost/CampusTask/`

---

## 1. Project Overview

CampusTask is a full-stack peer-to-peer freelance collaboration marketplace built for university students to exchange assistance on academic and campus tasks (such as presentation slide design, dataset cleaning, LaTeX formatting, programming help, and event media).

### Key Platform Features

1. **Public Landing Page & Task Marketplace (`index.php`, `student/tasks.php`)**
   - Midnight Navy & Champagne Gold landing page with live platform statistics, category breakdown, and featured tasks.
   - Searchable, filterable marketplace supporting category filtering, skill filtering, status tabs, and ascending/descending numeric ID sorting.

2. **Two-Sided Task Application, Submission & Completion Workflow**
   - **Apply (`student/apply.php`):** Students submit proposals with proposed budgets; applications start as `PENDING` while the task remains `OPEN`.
   - **Applicant Review (`student/applications.php`):** Task owners view all incoming proposals, student credentials, and proposed rates, with separate **Accept** and **Reject** actions.
   - **Atomic Selection:** Accepting one applicant runs inside a PDO database transaction—marking that application `ACCEPTED`, rejecting other pending applicants, and transitioning the task to `IN_PROGRESS`.
   - **Deliverable Submission (`student/task-details.php`):** Only the accepted student can submit completed work (`task_submissions`) with required notes, optional file upload (`uploads/submissions/`), and external project link.
   - **Client Inspection & Approval:** Task owners cannot mark a task `COMPLETED` without a student deliverable. Once submitted, owners inspect notes/files/links and click **Approve & Complete Task** (or request revisions).
   - **Peer Reviews (`student/reviews.php`):** After completion, both client and freelancer can exchange 1–5 star ratings and written feedback.

3. **Unified Student Profile & Navbar Avatar (`student/profile.php`, `includes/header.php`)**
   - Single-container unified profile card with view/edit modes, profile picture upload, **Academic Level** selection (`Diploma`, `Undergraduate`, `Postgraduate (Master's)`, `Doctoral (PhD)`, `Postdoctoral`), department, student ID, academic year/semester, bio, and skills (`student_skills`).
   - Shared sticky navbar displays the logged-in user's circular `38x38px` profile avatar (with uppercase initial fallback) linking directly to their profile.

4. **Student Workspace Dashboard (`student/dashboard.php`, `student/my-applications.php`)**
   - Five-card KPI summary row, **My Posted Tasks** (with applicant counts, new-proposal indicators, and deliverable review alerts), **My Applications**, **Assigned Contracts** (with direct `Submit Work` actions), and **Peer Reviews**.

5. **Comprehensive Admin Panel (`admin/`)**
   - **Command Center (`admin/dashboard.php`):** Live system analytics, task/user breakdowns, category statistics, and stored procedure lookup (`GetTaskStatistics`).
   - **User Management (`admin/users.php`):** Search, role/status filtering, and account activation/deactivation with `admin_activity_logs` audit trail.
   - **Task & Proposal Oversight (`admin/tasks.php`, `admin/proposals.php`):** Numeric ID-ordered task moderation and platform-wide proposal tracking.
   - **Taxonomy & Review Moderation (`admin/categories.php`, `admin/skills.php`, `admin/reviews.php`):** Full CRUD for categories and skills, plus inappropriate review moderation.
   - **Admin Profile (`admin/profile.php`):** Dedicated administrator profile, avatar upload, and password management.

6. **Database Auto-Setup & SafePDO Fallback (`config/database.php`, `config/safepdo.php`)**
   - Automatically connects to MySQL, creates the `campustask` database, and imports schemas/seed data if missing.
   - Includes a session-backed `SafePDO` fallback layer so the interface remains browsable and testable even if MySQL is temporarily stopped.

> **Note on Payments:** As specified in the course syllabus, the system models realistic budget negotiations (`budget` and `proposed_budget`) without an external online payment gateway.

### Task Lifecycle & Two-Sided Workflow Flow

```text
[Task Owner posts task] ──► Task: OPEN
         │
         ▼
[Students apply] ─────────► Application: PENDING (Task remains OPEN)
         │
         ▼
[Owner accepts 1 student] ► Selected Application: ACCEPTED | Others: REJECTED | Task: IN_PROGRESS
         │
         ▼
[Accepted student submits]► Deliverable: SUBMITTED (Task stays IN_PROGRESS; premature completion blocked)
         │
         ├──► [Owner requests revision] ──► REVISION_REQUESTED ──► [Student resubmits]
         │
         ▼
[Owner approves & completes] ► Deliverable: APPROVED | Task: COMPLETED
         │
         ▼
[Client & Freelancer exchange 1–5 star ratings] ──► Peer Reviews (reviews)
```

---

## 2. Project Directory Structure

```text
CampusTask/
├── admin/                  # Admin Command Center, Users, Tasks, Proposals, Categories, Skills, Reviews, Profile
├── student/                # Student Dashboard, Marketplace, Post/Edit Task, Apply, Applications, Profile, Reviews
├── includes/               # Shared Navbar (with circular avatar), Footer, Auth/RBAC helpers, Hero SVG art
├── config/                 # Database auto-setup (database.php / database.example.php) & SafePDO fallback engine
├── database/               # Core & workflow schemas, seed scripts, dummy data seeder, procedures, queries, triggers
├── assets/                 # Midnight Navy + Champagne Gold CSS, scroll animations, interactive JS
├── docs/                   # ER diagram, 1NF/2NF/3NF normalization docs, UI guide, demo script
├── tests/                  # End-to-end verification test cases checklist
├── uploads/                # Uploaded profile avatars and task deliverable attachments (git-ignored)
├── index.php               # Public landing page with live platform stats and featured tasks
├── login.php               # Session-based login with bcrypt verification
├── register.php            # Student account registration
└── logout.php              # Session termination
```

---

## 3. Team Division & File Ownership

| Component / Responsibility | Person A — Shanti Akter Bithi (`41240202292`) | Person B — Joynob Akter Yesmin (`41240202291`) |
|---|---|---|
| **Authentication & Profile** | Registration (`register.php`), Initial Student Profile (`student/profile.php`) | Login / Logout (`login.php`, `logout.php`), RBAC (`includes/auth.php`), Unified Profile & Academic Level (`student/profile.php`), Navbar Avatar (`includes/header.php`) |
| **Marketplace & Tasks** | Post (`student/post-task.php`), Edit/Delete (`student/edit-task.php`), Browse/Filter/Sort (`student/tasks.php`), Details (`student/task-details.php`), Landing (`index.php`) | Apply (`student/apply.php`), My Applications (`student/my-applications.php`), Proposal Desk (`student/applications.php`), Deliverable Submission & Approval (`student/task-details.php`, `student/applications.php`) |
| **UI/UX Design System** | Midnight Navy + Gold CSS/Animations (`assets/css/style.css`, `assets/css/animations.css`, `assets/js/main.js`, `includes/hero-art.php`, `docs/ui-guide.md`) | UI Integration across Landing, Navbar & Student/Admin Pages |
| **Reviews & Dashboard** | — | Peer Reviews (`student/reviews.php`), Student Dashboard (`student/dashboard.php`) |
| **Administration** | Category & Skill Management (`admin/categories.php`, `admin/skills.php`), Task Moderation (`admin/tasks.php`) | Admin Dashboard (`admin/dashboard.php`), User Management (`admin/users.php`), Review Moderation (`admin/reviews.php`), Admin Profile (`admin/profile.php`), Proposals Desk (`admin/proposals.php`) |
| **Database & Fallback** | Core Schema (`database/01_schema_core.sql`), Core Seed (`database/seed_a.sql`), Queries (`database/a_queries.sql`), Procedures (`database/a_procedures.sql`), Trigger (`database/a_triggers.sql`) | Workflow Schema (`database/02_schema_workflow.sql`), Workflow Seed (`database/seed_b.sql`), Dummy Seeder (`database/seed_dummy_data.php`), Queries (`database/b_queries.sql`), Procedures (`database/b_procedures.sql`), Triggers (`database/b_triggers.sql`), `SafePDO` (`config/safepdo.php`) |
| **Documentation & Testing** | [ER Diagram](docs/er-diagram.md), [1NF & 2NF Explanation](docs/normalization_1nf_2nf.md), Initial README | [3NF Explanation](docs/normalization_3nf.md), [Demo Script](docs/demo-script.md), [Test Cases](tests/test-cases.md) |

---

## 4. Demo Credentials (from Database Seed Data)

| Role | University Email | Password | Capabilities |
|---|---|---|---|
| **ADMIN** | `admin@campustask.test` | `Admin@123` | System stats, user activation/deactivation, task & proposal oversight, category/skill CRUD, review removal, admin profile |
| **STUDENT** | `rafi@student.test` | `Student@123` | Post tasks, review applicants, accept freelancers, inspect deliverables, approve completion, review peers |
| **STUDENT** | `nusrat@student.test` | `Student@123` | Browse open tasks, apply with proposals, submit completed deliverables, manage profile, review peers |

*(Additional seeded student accounts in `database/seed_dummy_data.php` also use `Student@123`.)*

---

## 5. Local Installation & Setup Guide

### Prerequisites
- **XAMPP** with Apache and MySQL / MariaDB (PHP 8.0 or higher).
- A modern web browser (Google Chrome, Firefox, or Edge).

### Step 1: Place Project in XAMPP `htdocs`
Clone or copy the project folder into your local XAMPP `htdocs` directory:
```text
C:\xampp\htdocs\CampusTask\
```

### Step 2: Configure Database Credentials
`config/database.php` is git-ignored for local credentials. If setting up fresh:
1. Copy `config/database.example.php` to `config/database.php`.
2. Default local XAMPP credentials (`localhost`, user `root`, empty password, database `campustask`) are pre-configured.

### Step 3: Start XAMPP Services
Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.

### Step 4: Import Database Scripts (Optional — Auto-Imported on First Visit)
`config/database.php` automatically creates `campustask` and imports core scripts if tables are missing. To import manually via CLI or phpMyAdmin:
```bash
# 1. Core Schema (users, profiles, categories, tasks, admin_activity_logs)
mysql -u root < database/01_schema_core.sql

# 2. Workflow Schema (skills, task_skills, applications, reviews, student_skills, task_submissions)
mysql -u root < database/02_schema_workflow.sql

# 3. Seed Data
mysql -u root < database/seed_a.sql
mysql -u root < database/seed_b.sql

# 4. Stored Procedures, Functions & Triggers
mysql -u root < database/a_procedures.sql
mysql -u root < database/b_procedures.sql
mysql -u root < database/a_triggers.sql
mysql -u root < database/b_triggers.sql
```
Optionally, populate extended dummy students, tasks, and applications:
```bash
php database/seed_dummy_data.php
```

### Step 5: Open in Your Web Browser
```text
http://localhost/CampusTask/
```

---

## 6. DBMS Academic Requirements Coverage

### 6.1 Eleven Relational Tables
1. `users`: System authentication, student/admin roles, `ACTIVE`/`DEACTIVATED` statuses.
2. `profiles`: One-to-One extension with `users` (university name, academic level, academic year, student ID, department, bio, profile image).
3. `categories`: Classification of campus tasks.
4. `tasks`: Core marketplace listings with budget and status lifecycle (`OPEN`, `IN_PROGRESS`, `COMPLETED`, `CANCELLED`).
5. `admin_activity_logs`: Audit log of administrative moderation and profile actions.
6. `skills`: Reusable technical and academic competencies.
7. `task_skills`: Many-to-Many junction table with composite primary key `(task_id, skill_id)` satisfying 1NF and 2NF.
8. `student_skills`: Many-to-One skill tags linked to student users.
9. `applications`: Student proposals with proposed budget (`PENDING`, `ACCEPTED`, `REJECTED`, `WITHDRAWN`); enforces unique applicant per task.
10. `task_submissions`: Deliverable records (`submission_notes`, `attachment_file`, `external_link`, `status`: `SUBMITTED`, `APPROVED`, `REVISION_REQUESTED`).
11. `reviews`: Bilateral peer ratings (1–5) and comments for completed tasks.

### 6.2 Stored Procedures & Functions
- **`GetStudentTasks(IN p_user_id INT)`:** Returns all tasks posted by a student with categories, budget, status, and application counts.
- **`GetAverageTaskBudget()`:** Stored function calculating average budget across non-cancelled tasks.
- **`GetTaskStatistics(IN p_task_id INT)`:** Returns breakdown of applications (Pending, Accepted, Rejected, Withdrawn) for a specific task.

### 6.3 Database Triggers
- **`before_task_update`:** Enforces non-negative budgets (`SIGNAL SQLSTATE '45000'`) and automatically refreshes `updated_at`.
- **`before_review_insert`:** Ensures ratings are strictly between 1 and 5 and rejects reviews for non-completed tasks.
- **`before_application_insert`:** Blocks self-applications and non-open tasks at the database level.

### 6.4 SQL Queries, Normalization & Testing Documentation
- **SQL Queries (`database/a_queries.sql`, `database/b_queries.sql`):** Multi-table `JOIN`s, `GROUP BY` aggregations, `EXISTS` subqueries, and leaderboard/analytics queries.
- **Database Design & Normalization:** [ER Diagram](docs/er-diagram.md), [1NF & 2NF Analysis](docs/normalization_1nf_2nf.md), and [3NF Analysis](docs/normalization_3nf.md).
- **UI & Verification Docs:** [UI Design Guide](docs/ui-guide.md), [Demo Script](docs/demo-script.md), and [Test Cases Checklist](tests/test-cases.md).

---

## 7. Security & Data Integrity Highlights

- **SQL Injection Prevention:** 100% prepared statements via PDO with associative fetching and whitelisted dynamic `ORDER BY` sorting.
- **Cross-Site Scripting (XSS):** Output escaped using `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` via the global `e()` helper.
- **Password Security:** Salted bcrypt hashing using `password_hash()` and `password_verify()`.
- **Atomic Database Transactions:** Multi-step operations (accepting an applicant, approving deliverables, posting tasks with skills, deleting tasks) are wrapped in `$pdo->beginTransaction()` / `$pdo->commit()`.
- **Role-Based Access Control (RBAC):** Server-side session and role checks (`require_login()`, `require_student()`, `require_admin()`) on every protected endpoint.

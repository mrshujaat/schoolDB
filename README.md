# School Management System

A complete, self-hosted PHP/MySQL school management system with zero external dependencies beyond a local web server.

---

## Quick Start (5 minutes)

### 1. Requirements
- PHP 7.4+ (8.x recommended)
- MySQL 5.7+ or MariaDB 10.3+
- Web server: Apache / Nginx — or just PHP's built-in server

### 2. Database Setup
```bash
mysql -u root -p < setup.sql
```
This creates the `school_db` database, all tables, and sample data.

### 3. Configure Connection
Open `config.php` and update if needed:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');        // ← your MySQL password
define('DB_NAME', 'school_db');
```

### 4. Run Locally
```bash
# From the school_db folder
php -S localhost:8080
```
Open: **http://localhost:8080**

---

## File Structure

```
school_db/
├── setup.sql              ← Run once to create DB + seed data
├── config.php             ← DB credentials
├── functions.php          ← Shared helper functions
├── includes/
│   ├── header.php         ← Sidebar + topbar (Bootstrap 5)
│   └── footer.php         ← JS init + DataTables
│
├── index.php              ← Dashboard
├── students.php           ← Student list
├── student_form.php       ← Add / Edit student
├── student_view.php       ← Full student profile (5 tabs)
│
├── fees.php               ← Fee overview & management
├── fee_structure.php      ← Fee types + per-class matrix
├── payment.php            ← Record payment → generates receipt
├── receipts.php           ← All receipts list
├── receipt_view.php       ← Detailed receipt view
├── print_receipt.php      ← Print-ready receipt (PDF via browser)
│
├── phase_tests.php        ← Create/manage phase tests
├── phase_results.php      ← Enter marks per test × class
├── term_results.php       ← Enter term marks + promotion
│
├── curriculum.php         ← Books & syllabus per class
├── notifications.php      ← Notice timeline (issue, edit, delete)
├── print_notification.php ← Print-ready official circular (PDF)
│
└── settings.php           ← School info, terms, system config
```

---

## Features

### Dashboard
- Live counts: active students, monthly collections, outstanding dues, open notices
- Chart.js bar chart: students by class
- Outstanding fees by class
- Recent payments table
- Latest notifications feed

### Student Management
- Add/edit students: name, roll no, admission no, class, section, father info, contacts, status
- Student Profile (5 tabs):
  - **Profile** — full personal & academic details
  - **Fee History** — month-by-month, with carry-forward (CF) badges
  - **Phase Tests** — all phase results across all tests
  - **Term Results** — all 3 terms, grades, pass/fail, overall performance
  - **Receipts** — all payment receipts with print links

### Fee System
- **Fee Types:** admission, monthly, paper fund, other — fully customizable
- **Fee Structure:** per-class amounts editable in a grid
- **Monthly Fees:** auto-generate for all active students in one click
- **Carry-Forward:** unpaid months automatically roll to next month with CF badge
- **Payment Recording:** select student → check outstanding items → pay selected → receipt auto-generated
- **Receipts:** itemized with month/year, type, method, date/time, received-by

### Examinations
- **Phase Tests:** create as many tests as needed per class/term, set total & passing marks
- **Phase Results:** grid entry (student × subject), live grade + pass/fail calculation
- **Term Results (3 terms):**
  - Marks per subject with auto grade
  - Overall percentage + verdict (PASS/FAIL)
  - Term 3 (Final): **Promote Students** button moves passing students to next class

### Curriculum
- Per-class subject management (add/remove subjects)
- For each subject: book title, author, publisher, edition, chapters, notes
- Scoped by academic year
- Visual fill-rate overview for all classes

### Notifications
- **Timeline view** — grouped by date, color-coded by type
- Types: Holiday, Exam, Event, Urgent, Fee, General
- Target: school-wide or specific class
- Issue, edit, publish/unpublish, delete
- **Print / PDF:** professional A4 circular on school letterhead with reference number

### Settings
- School name, tagline, address, phone, email
- Academic year, currency, receipt prefix, default pass %
- Term management (name, dates, passing %)
- Principal & cashier name

---

## PDF / Print

All print pages (`print_receipt.php`, `print_notification.php`) are standalone pages that:
1. Show a **print/PDF action bar** at the top (hidden on print)
2. Use `@media print` CSS to produce clean A4 output
3. Auto-trigger print dialog with `?print=1` query parameter
4. Can be saved as PDF using browser's **Save as PDF** printer option

---

## Grading Scale

| %       | Grade |
|---------|-------|
| 90–100  | A+    |
| 80–89   | A     |
| 70–79   | B     |
| 60–69   | C     |
| 50–59   | D     |
| < 50    | F     |

Configurable passing percentage per term (default 40%).

---

## Sample Data Included

After running `setup.sql`:
- **School:** Al-Noor School
- **Classes:** Class 1–10
- **Students:** 8 sample students across different classes
- **Terms:** Term 1, Term 2, Term 3 (Final)
- **Fee Types:** Tuition, Paper Fund, Library, Transport, Exam, Admission
- **Notifications:** 5 sample notices

---

## Technology Stack

| Layer     | Tech |
|-----------|------|
| Backend   | PHP 7.4+ (MySQLi, sessions, prepared statements) |
| Database  | MySQL / MariaDB |
| UI        | Bootstrap 5.3 + Font Awesome 6 |
| Tables    | jQuery DataTables |
| Charts    | Chart.js (dashboard) |
| PDF       | Browser print-to-PDF (no libraries needed) |
| CDN only  | Bootstrap, FA, DataTables (no npm, no build step) |

---

*Built entirely without frameworks or package managers — just copy the folder and run.*

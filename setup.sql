-- =========================================================
--  SCHOOL MANAGEMENT SYSTEM — Database Setup
--  Run: mysql -u root -p < setup.sql
-- =========================================================

CREATE DATABASE IF NOT EXISTS school_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE school_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS receipt_items;
DROP TABLE IF EXISTS receipts;
DROP TABLE IF EXISTS student_fees;
DROP TABLE IF EXISTS fee_structures;
DROP TABLE IF EXISTS fee_types;
DROP TABLE IF EXISTS term_results;
DROP TABLE IF EXISTS phase_test_results;
DROP TABLE IF EXISTS phase_tests;
DROP TABLE IF EXISTS terms;
DROP TABLE IF EXISTS curriculum;
DROP TABLE IF EXISTS subjects;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS classes;
DROP TABLE IF EXISTS settings;
SET FOREIGN_KEY_CHECKS = 1;

-- Settings
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description VARCHAR(255)
);

-- Classes (Grade 1–10)
CREATE TABLE classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    grade INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Subjects
CREATE TABLE subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    class_id INT NOT NULL,
    code VARCHAR(20),
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
);

-- Students
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    roll_no VARCHAR(30) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    father_name VARCHAR(100) DEFAULT '',
    mother_name VARCHAR(100) DEFAULT '',
    dob DATE,
    gender ENUM('male','female','other') DEFAULT 'male',
    class_id INT,
    section VARCHAR(10) DEFAULT 'A',
    admission_date DATE,
    phone VARCHAR(20) DEFAULT '',
    email VARCHAR(100) DEFAULT '',
    address TEXT,
    status ENUM('active','inactive','graduated','transferred') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL
);

-- Academic Terms
CREATE TABLE terms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    term_number INT NOT NULL,
    academic_year VARCHAR(10) NOT NULL,
    start_date DATE,
    end_date DATE,
    passing_percentage DECIMAL(5,2) DEFAULT 40.00,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Phase Tests (customisable)
CREATE TABLE phase_tests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    class_id INT,
    term_id INT,
    total_marks INT DEFAULT 100,
    passing_marks INT DEFAULT 40,
    test_date DATE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL,
    FOREIGN KEY (term_id) REFERENCES terms(id) ON DELETE SET NULL
);

-- Phase Test Results
CREATE TABLE phase_test_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    phase_test_id INT NOT NULL,
    subject_id INT,
    obtained_marks DECIMAL(6,2) DEFAULT 0,
    remarks VARCHAR(255),
    entered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_result (student_id, phase_test_id, subject_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (phase_test_id) REFERENCES phase_tests(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL
);

-- Term Results
CREATE TABLE term_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    term_id INT NOT NULL,
    subject_id INT,
    total_marks INT DEFAULT 100,
    obtained_marks DECIMAL(6,2) DEFAULT 0,
    is_pass TINYINT(1) DEFAULT 0,
    grade VARCHAR(5),
    remarks VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_term_result (student_id, term_id, subject_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (term_id) REFERENCES terms(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL
);

-- Curriculum
CREATE TABLE curriculum (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    subject_id INT,
    academic_year VARCHAR(10) DEFAULT '2024-25',
    book_title VARCHAR(200),
    author VARCHAR(100),
    publisher VARCHAR(100),
    edition VARCHAR(50),
    chapters TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_curriculum (class_id, subject_id, academic_year),
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL
);

-- Fee Types
CREATE TABLE fee_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category ENUM('admission','monthly','other') DEFAULT 'monthly',
    description TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Fee Structure (per class)
CREATE TABLE fee_structures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    fee_type_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    academic_year VARCHAR(10) DEFAULT '2024-25',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_structure (class_id, fee_type_id, academic_year),
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (fee_type_id) REFERENCES fee_types(id) ON DELETE CASCADE
);

-- Student Monthly Fee Records
CREATE TABLE student_fees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    fee_type_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    paid_amount DECIMAL(10,2) DEFAULT 0.00,
    month INT NOT NULL,
    year INT NOT NULL,
    due_date DATE,
    status ENUM('unpaid','partial','paid') DEFAULT 'unpaid',
    is_carried_forward TINYINT(1) DEFAULT 0,
    carry_from_month INT DEFAULT NULL,
    carry_from_year INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (fee_type_id) REFERENCES fee_types(id) ON DELETE CASCADE
);

-- Receipts
CREATE TABLE receipts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    receipt_no VARCHAR(30) UNIQUE NOT NULL,
    student_id INT NOT NULL,
    payment_date DATETIME NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash','bank_transfer','cheque','online') DEFAULT 'cash',
    received_by VARCHAR(100) DEFAULT 'Cashier',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- Receipt Items
CREATE TABLE receipt_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    receipt_id INT NOT NULL,
    student_fee_id INT,
    description VARCHAR(200),
    period_month INT,
    period_year INT,
    amount DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (receipt_id) REFERENCES receipts(id) ON DELETE CASCADE,
    FOREIGN KEY (student_fee_id) REFERENCES student_fees(id) ON DELETE SET NULL
);

-- Notifications
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('holiday','exam','event','urgent','general','fee') DEFAULT 'general',
    target_class INT DEFAULT NULL,
    issued_by VARCHAR(100) DEFAULT 'Administration',
    is_published TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (target_class) REFERENCES classes(id) ON DELETE SET NULL
);

-- =========================================================
-- SAMPLE DATA
-- =========================================================

INSERT INTO settings (setting_key, setting_value, description) VALUES
('school_name',    'Al-Noor School',                          'School Name'),
('school_tagline', 'Excellence in Education',                 'School Tagline'),
('school_address', '123 Education Street, Riyadh, Saudi Arabia','School Address'),
('school_phone',   '+966-11-1234567',                         'School Phone'),
('school_email',   'info@alnoor-school.edu',                  'School Email'),
('academic_year',  '2024-25',                                 'Current Academic Year'),
('currency',       'SAR',                                     'Currency Symbol'),
('receipt_prefix', 'RCP',                                     'Receipt Prefix');

INSERT INTO classes (name, grade) VALUES
('Class 1',1),('Class 2',2),('Class 3',3),('Class 4',4),('Class 5',5),
('Class 6',6),('Class 7',7),('Class 8',8),('Class 9',9),('Class 10',10);

INSERT INTO subjects (name, class_id, code) VALUES
('English',1,'ENG-1'),('Mathematics',1,'MATH-1'),('Urdu',1,'URD-1'),('Islamiat',1,'ISL-1'),('General Knowledge',1,'GK-1'),
('English',2,'ENG-2'),('Mathematics',2,'MATH-2'),('Urdu',2,'URD-2'),('Islamiat',2,'ISL-2'),('Science',2,'SCI-2'),
('English',3,'ENG-3'),('Mathematics',3,'MATH-3'),('Urdu',3,'URD-3'),('Islamiat',3,'ISL-3'),('Science',3,'SCI-3'),
('English',4,'ENG-4'),('Mathematics',4,'MATH-4'),('Urdu',4,'URD-4'),('Islamiat',4,'ISL-4'),('Science',4,'SCI-4'),
('English',5,'ENG-5'),('Mathematics',5,'MATH-5'),('Urdu',5,'URD-5'),('Islamiat',5,'ISL-5'),('Science',5,'SCI-5'),
('English',6,'ENG-6'),('Mathematics',6,'MATH-6'),('Urdu',6,'URD-6'),('Islamiat',6,'ISL-6'),('Science',6,'SCI-6'),('Social Studies',6,'SS-6'),
('English',7,'ENG-7'),('Mathematics',7,'MATH-7'),('Urdu',7,'URD-7'),('Islamiat',7,'ISL-7'),('Science',7,'SCI-7'),('Social Studies',7,'SS-7'),
('English',8,'ENG-8'),('Mathematics',8,'MATH-8'),('Urdu',8,'URD-8'),('Islamiat',8,'ISL-8'),('Physics',8,'PHY-8'),('Chemistry',8,'CHEM-8'),('Biology',8,'BIO-8'),
('English',9,'ENG-9'),('Mathematics',9,'MATH-9'),('Urdu',9,'URD-9'),('Islamiat',9,'ISL-9'),('Physics',9,'PHY-9'),('Chemistry',9,'CHEM-9'),('Biology',9,'BIO-9'),
('English',10,'ENG-10'),('Mathematics',10,'MATH-10'),('Urdu',10,'URD-10'),('Islamiat',10,'ISL-10'),('Physics',10,'PHY-10'),('Chemistry',10,'CHEM-10'),('Biology',10,'BIO-10');

INSERT INTO terms (name, term_number, academic_year, start_date, end_date, passing_percentage) VALUES
('1st Term',      1, '2024-25', '2024-04-01', '2024-08-31', 40.00),
('2nd Term',      2, '2024-25', '2024-09-01', '2024-12-31', 40.00),
('Final Term (3rd)', 3, '2024-25', '2025-01-01', '2025-03-31', 40.00);

INSERT INTO fee_types (name, category, description) VALUES
('Admission Fee',     'admission', 'One-time fee charged at enrollment'),
('Tuition Fee',       'monthly',   'Monthly tuition fee'),
('Paper Fund',        'monthly',   'Monthly paper and exam fund'),
('Sports Fund',       'monthly',   'Monthly sports activities fund'),
('Library Fund',      'monthly',   'Monthly library usage fee'),
('Computer Lab Fee',  'monthly',   'Monthly computer lab usage'),
('Annual Registration','admission','Annual registration fee');

INSERT INTO fee_structures (class_id, fee_type_id, amount, academic_year) VALUES
(1,2,1500.00,'2024-25'),(1,3,150.00,'2024-25'),(1,4,100.00,'2024-25'),
(2,2,1600.00,'2024-25'),(2,3,150.00,'2024-25'),(2,4,100.00,'2024-25'),
(3,2,1700.00,'2024-25'),(3,3,150.00,'2024-25'),(3,4,100.00,'2024-25'),
(4,2,1800.00,'2024-25'),(4,3,150.00,'2024-25'),(4,4,100.00,'2024-25'),
(5,2,2000.00,'2024-25'),(5,3,200.00,'2024-25'),(5,4,150.00,'2024-25'),(5,5,100.00,'2024-25'),
(6,2,2200.00,'2024-25'),(6,3,200.00,'2024-25'),(6,4,150.00,'2024-25'),(6,5,100.00,'2024-25'),
(7,2,2400.00,'2024-25'),(7,3,200.00,'2024-25'),(7,4,150.00,'2024-25'),(7,5,100.00,'2024-25'),
(8,2,2600.00,'2024-25'),(8,3,250.00,'2024-25'),(8,4,150.00,'2024-25'),(8,5,100.00,'2024-25'),(8,6,200.00,'2024-25'),
(9,2,3000.00,'2024-25'),(9,3,300.00,'2024-25'),(9,4,200.00,'2024-25'),(9,5,150.00,'2024-25'),(9,6,250.00,'2024-25'),
(10,2,3500.00,'2024-25'),(10,3,300.00,'2024-25'),(10,4,200.00,'2024-25'),(10,5,150.00,'2024-25'),(10,6,250.00,'2024-25');

INSERT INTO students (roll_no,name,father_name,mother_name,dob,gender,class_id,section,admission_date,phone,address) VALUES
('2024-001','Ahmed Ali Hassan','Muhammad Ali','Fatima Ali','2015-03-15','male',1,'A','2024-04-01','0501234567','15 Al-Noor Street, Riyadh'),
('2024-002','Sara Imran Khan','Imran Khan','Zara Khan','2015-07-22','female',1,'A','2024-04-01','0507654321','22 Rosewood Ave, Riyadh'),
('2024-003','Omar Hassan Malik','Hassan Omar','Nadia Hassan','2014-11-10','male',2,'A','2024-04-01','0509876543','8 Garden Lane, Riyadh'),
('2024-004','Fatima Asif Malik','Asif Malik','Hina Malik','2010-06-25','female',5,'B','2024-04-01','0502345678','44 Palm Street, Riyadh'),
('2024-005','Zain Abbas Khan','Abbas Khan','Maryam Abbas','2008-02-14','male',7,'A','2024-04-01','0503456789','7 Oak Avenue, Riyadh'),
('2024-006','Ayesha Tariq Ahmed','Tariq Ahmed','Saba Tariq','2007-09-30','female',8,'A','2023-04-01','0504567890','33 Cedar Road, Riyadh'),
('2024-007','Ali Raza Hussain','Raza Hussain','Amna Raza','2006-12-05','male',9,'A','2022-04-01','0505678901','19 Maple Drive, Riyadh'),
('2024-008','Mariam Siddiq Ahmed','Siddiq Ahmed','Rukhsana Siddiq','2005-05-18','female',10,'A','2021-04-01','0506789012','55 Cypress Way, Riyadh');

INSERT INTO notifications (title, message, type, target_class, issued_by) VALUES
('School Holidays — Eid Al-Adha 2025',
 'Dear Parents and Students,\n\nSchool will remain closed from June 15 to June 22, 2025 on the occasion of Eid Al-Adha. Regular classes resume on June 23, 2025.\n\nWishing everyone a blessed Eid Al-Adha!\n\nPrincipal',
 'holiday', NULL, 'Principal'),
('Phase 1 Examinations — Schedule Released',
 'Phase 1 examinations commence July 1, 2025. Students must bring admit cards and stationery. Arrive 15 minutes early. No late entry permitted. Mobile phones strictly prohibited.\n\nExamination Department',
 'exam', NULL, 'Examination Department'),
('Monthly Fee Deadline — June 2025',
 'This is a reminder that monthly fee for June 2025 must be submitted by June 10, 2025. Payments after this date will incur a late penalty.\n\nFee can be paid at school office (8 AM – 2 PM, Mon–Sat).\n\nAccounts Department',
 'fee', NULL, 'Accounts Department'),
('Annual Sports Day — July 15, 2025',
 'Annual Sports Day will be held on July 15, 2025. All students are encouraged to participate. Registration open till July 5, 2025. Contact your class teacher.\n\nSports Department',
 'event', NULL, 'Sports Department'),
('Class 10 — Board Exam Extra Classes',
 'Extra preparation classes for Class 10 board examinations every Saturday, 9:00 AM – 12:00 PM, starting June 21, 2025. Attendance is mandatory.\n\nAcademic Department',
 'urgent', 10, 'Academic Department');

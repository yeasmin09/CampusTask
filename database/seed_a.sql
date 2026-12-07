-- =====================================================================
-- CampusTask Database: seed_a.sql
-- Course: CSE 2291 - Database Management System (DBMS)
-- Owner: Person A (Task Side)
-- Description: Core Seed Data - Admin account, sample students,
--              initial categories, and foundation tasks
-- Import Order: Step 3 (After 01_schema_core.sql and 02_schema_workflow.sql)
-- =====================================================================

USE `campustask`;

-- -------------------------------------------------------------
-- 1. Seed Users
-- Demo Passwords:
-- Admin:   Admin@123
-- Student: Student@123
-- -------------------------------------------------------------
INSERT INTO `users` (`user_id`, `full_name`, `email`, `password_hash`, `role`, `account_status`, `created_at`) VALUES
(1, 'System Administrator', 'admin@campustask.test', '$2y$12$vgwdckKynuaFbuaFkREOqOctW.JvOmCX.yUpfuuLSvW0yxpTwa.yy', 'ADMIN', 'ACTIVE', NOW() - INTERVAL 10 DAY),
(2, 'Rafi Ahmed', 'rafi@student.test', '$2y$12$xkkbquZR8YkhNZ3aSqEB3eFxkwbj3TBjgl4kafi29YJrsQecLtqka', 'STUDENT', 'ACTIVE', NOW() - INTERVAL 9 DAY),
(3, 'Nusrat Jahan', 'nusrat@student.test', '$2y$12$xkkbquZR8YkhNZ3aSqEB3eFxkwbj3TBjgl4kafi29YJrsQecLtqka', 'STUDENT', 'ACTIVE', NOW() - INTERVAL 8 DAY),
(4, 'Joynob Akter Yesmin', 'joynobakteryesmin.09@gmail.com', '$2y$12$xkkbquZR8YkhNZ3aSqEB3eFxkwbj3TBjgl4kafi29YJrsQecLtqka', 'STUDENT', 'ACTIVE', NOW() - INTERVAL 7 DAY),
(5, 'Tanvir Hasan', 'tanvir.hasan@student.test', '$2y$12$xkkbquZR8YkhNZ3aSqEB3eFxkwbj3TBjgl4kafi29YJrsQecLtqka', 'STUDENT', 'ACTIVE', NOW() - INTERVAL 6 DAY),
(6, 'Sadia Rahman', 'sadia.rahman@student.test', '$2y$12$xkkbquZR8YkhNZ3aSqEB3eFxkwbj3TBjgl4kafi29YJrsQecLtqka', 'STUDENT', 'ACTIVE', NOW() - INTERVAL 5 DAY),
(7, 'Fahim Muntashir', 'fahim.m@student.test', '$2y$12$xkkbquZR8YkhNZ3aSqEB3eFxkwbj3TBjgl4kafi29YJrsQecLtqka', 'STUDENT', 'ACTIVE', NOW() - INTERVAL 4 DAY),
(8, 'Anika Tabassum', 'anika.tabassum@student.test', '$2y$12$xkkbquZR8YkhNZ3aSqEB3eFxkwbj3TBjgl4kafi29YJrsQecLtqka', 'STUDENT', 'ACTIVE', NOW() - INTERVAL 3 DAY),
(9, 'Mahmudul Karim', 'mahmudul.karim@student.test', '$2y$12$xkkbquZR8YkhNZ3aSqEB3eFxkwbj3TBjgl4kafi29YJrsQecLtqka', 'STUDENT', 'ACTIVE', NOW() - INTERVAL 2 DAY),
(10, 'Mehnaz Parveen', 'mehnaz.parveen@student.test', '$2y$12$xkkbquZR8YkhNZ3aSqEB3eFxkwbj3TBjgl4kafi29YJrsQecLtqka', 'STUDENT', 'ACTIVE', NOW() - INTERVAL 2 DAY),
(11, 'Zubair Al Mamun', 'zubair.mamun@student.test', '$2y$12$xkkbquZR8YkhNZ3aSqEB3eFxkwbj3TBjgl4kafi29YJrsQecLtqka', 'STUDENT', 'ACTIVE', NOW() - INTERVAL 1 DAY)
ON DUPLICATE KEY UPDATE `full_name` = VALUES(`full_name`);

-- -------------------------------------------------------------
-- 2. Seed Profiles (One-to-One with users)
-- -------------------------------------------------------------
INSERT INTO `profiles` (`profile_id`, `user_id`, `student_id`, `department`, `university_name`, `academic_level`, `academic_year`, `skills`, `bio`, `created_at`) VALUES
(1, 2, '220104001', 'Computer Science & Engineering', 'Ahsanullah University of Science and Technology', 'Undergraduate', '3rd Year / 1st Semester', 'Python, PHP, MySQL, HTML & CSS, JavaScript', 'Passionate CSE student specializing in full-stack web applications and algorithms.', NOW() - INTERVAL 9 DAY),
(2, 3, '220104002', 'Software Engineering', 'Ahsanullah University of Science and Technology', 'Undergraduate', '3rd Year / 2nd Semester', 'Graphic Design, Figma, UI/UX, PowerPoint, HTML & CSS', 'UI/UX designer and frontend developer with an eye for clean academic slide decks.', NOW() - INTERVAL 8 DAY),
(3, 4, '220104003', 'Electrical & Electronic Engineering', 'Ahsanullah University of Science and Technology', 'Undergraduate', '2nd Year / 2nd Semester', 'Academic Writing, MATLAB, Data Analysis, Tutoring', 'EEE student passionate about research writing, circuit design, and mathematics tutoring.', NOW() - INTERVAL 7 DAY),
(4, 5, '220104004', 'Computer Science & Engineering', 'Ahsanullah University of Science and Technology', 'Undergraduate', '4th Year / 1st Semester', 'Python, Machine Learning, Data Analysis, SQL', 'Final year CSE student focusing on data science, pandas, and statistical modeling.', NOW() - INTERVAL 6 DAY),
(5, 6, '220104005', 'Civil Engineering', 'Ahsanullah University of Science and Technology', 'Undergraduate', '3rd Year / 1st Semester', 'AutoCAD, Academic Writing, PowerPoint, Tutoring', 'Civil engineering student experienced with CAD schematics and technical project reports.', NOW() - INTERVAL 5 DAY),
(6, 7, '220104006', 'Business Administration (BBA)', 'Ahsanullah University of Science and Technology', 'Undergraduate', '2nd Year / 1st Semester', 'PowerPoint, Content Writing, Excel, Video Editing', 'BBA student with expertise in pitch deck presentations, market research, and financial reports.', NOW() - INTERVAL 4 DAY),
(7, 8, '220104007', 'Architecture', 'Ahsanullah University of Science and Technology', 'Undergraduate', '4th Year / 2nd Semester', 'Graphic Design, Photoshop, Illustrator, 3D Modeling', 'Creative architecture student proficient in digital illustration and event branding.', NOW() - INTERVAL 3 DAY),
(8, 9, '220104008', 'Mathematics', 'Ahsanullah University of Science and Technology', 'Postgraduate (Master\'s)', '1st Year / 2nd Semester', 'Calculus, Linear Algebra, Tutoring, LaTeX', 'Graduate student offering academic mentoring in university calculus and discrete mathematics.', NOW() - INTERVAL 2 DAY),
(9, 10, '220104009', 'Software Engineering', 'Ahsanullah University of Science and Technology', 'Undergraduate', '3rd Year / 1st Semester', 'JavaScript, React, Web Development, PHP', 'Full-stack enthusiast who loves building responsive web apps and debugging code.', NOW() - INTERVAL 2 DAY),
(10, 11, '220104010', 'English Literature', 'Ahsanullah University of Science and Technology', 'Undergraduate', '4th Year / 1st Semester', 'Academic Writing, Proofreading, Thesis Editing, Translation', 'Experienced academic proofreader and thesis editor specialized in APA/IEEE citation styles.', NOW() - INTERVAL 1 DAY)
ON DUPLICATE KEY UPDATE `bio` = VALUES(`bio`);

-- -------------------------------------------------------------
-- 3. Seed Categories
-- -------------------------------------------------------------
INSERT INTO `categories` (`category_id`, `category_name`, `description`, `created_at`) VALUES
(1, 'Web Development', 'Frontend HTML/CSS/JS, backend scripts, bug fixes, responsive designs, and student portfolio websites', NOW() - INTERVAL 10 DAY),
(2, 'Graphic Design', 'Campus event posters, club logos, social media flyers, vector art, and infographic illustrations', NOW() - INTERVAL 10 DAY),
(3, 'Presentation', 'Professional academic slide decks, PowerPoint styling, pitch decks, and seminar visuals', NOW() - INTERVAL 10 DAY),
(4, 'Programming', 'Python scripts, C/C++ debugging, data structures, algorithms, and automated test scripts', NOW() - INTERVAL 10 DAY),
(5, 'Academic Writing', 'Research paper formatting, LaTeX typesetting, grammar review, literature review synthesis', NOW() - INTERVAL 10 DAY),
(6, 'Tutoring', 'Peer-to-peer explanation for difficult course concepts, lab task guidance, and exam preparation', NOW() - INTERVAL 10 DAY)
ON DUPLICATE KEY UPDATE `category_name` = VALUES(`category_name`);

-- -------------------------------------------------------------
-- 4. Seed Tasks (Tasks 1 to 14, in numerical order)
-- -------------------------------------------------------------
INSERT INTO `tasks` (`task_id`, `poster_id`, `category_id`, `title`, `description`, `budget`, `deadline`, `status`, `created_at`) VALUES
(1, 2, 3, 'Design 10 Academic Presentation Slides for DBMS Project', 'Need a visually appealing, professional PowerPoint presentation deck for our CSE 2291 final project defense. Content and key points will be supplied. Good typography and diagrams required.', 800.00, DATE_ADD(CURRENT_DATE, INTERVAL 5 DAY), 'OPEN', NOW() - INTERVAL 2 DAY),
(2, 3, 4, 'Python Script for Cleaning CSV Dataset', 'Need a Python script utilizing pandas and regex to remove duplicated records, format irregular dates, and replace missing values in a 5,000-row research survey CSV.', 1200.00, DATE_ADD(CURRENT_DATE, INTERVAL 3 DAY), 'IN_PROGRESS', NOW() - INTERVAL 4 DAY),
(3, 2, 1, 'Build Responsive Student Portfolio Webpage', 'Looking for a clean, single-page responsive student portfolio website created with semantic HTML5 and vanilla CSS. Must include about me, project cards, and a contact form section.', 2000.00, DATE_SUB(CURRENT_DATE, INTERVAL 1 DAY), 'COMPLETED', NOW() - INTERVAL 7 DAY),
(4, 4, 2, 'Design Departmental Fest Poster and Banner', 'Creative event poster required for the upcoming CSE Annual Tech Week. Needs digital illustration, high-res printable PDF format, and an aspect ratio suitable for social media sharing.', 1500.00, DATE_ADD(CURRENT_DATE, INTERVAL 7 DAY), 'OPEN', NOW() - INTERVAL 1 DAY),
(5, 3, 5, 'Review and Format Research Literature Review in LaTeX', 'Assistance needed to format a 6-page literature review section into IEEE standard 2-column LaTeX format with BibTeX citation entries and cross-referenced figure captions.', 950.00, DATE_ADD(CURRENT_DATE, INTERVAL 4 DAY), 'OPEN', NOW() - INTERVAL 1 DAY),
(6, 2, 7, 'Campus Event Teaser Video Edit', 'Edit a 60-second high-energy teaser video for our annual tech fest using Canva, CapCut, or Premiere with background music and motion titles.', 700.00, DATE_ADD(CURRENT_DATE, INTERVAL 6 DAY), 'OPEN', NOW() - INTERVAL 5 HOUR),
(7, 5, 1, 'Develop MySQL Database ERD and Relational Schema for Library System', 'Need an experienced DBMS student to design a normalized 3NF relational schema, entity relationship diagram (ERD), and write clean DDL table creation scripts with foreign keys.', 1600.00, DATE_ADD(CURRENT_DATE, INTERVAL 8 DAY), 'IN_PROGRESS', NOW() - INTERVAL 1 DAY),
(8, 6, 6, 'Tutoring Sessions for Differential Calculus Midterm Exam', 'Looking for an A+ peer tutor to explain Integration by Parts, L\'Hôpital\'s rule, and past midterm question banks over 3 one-hour revision sessions.', 1200.00, DATE_SUB(CURRENT_DATE, INTERVAL 2 DAY), 'COMPLETED', NOW() - INTERVAL 4 DAY),
(9, 3, 7, 'Create Animated Promo Video for CSE Tech Carnival 2026', 'Seeking a student video editor to compile club footage, motion titles, countdown animations, and upbeat background music into a 60-second teaser reel.', 2200.00, DATE_ADD(CURRENT_DATE, INTERVAL 15 DAY), 'OPEN', NOW() - INTERVAL 18 HOUR),
(10, 4, 5, 'Format IEEE Research Paper & Reference Citations in LaTeX', 'Convert an existing 8-page MS Word research manuscript into standard IEEE double-column LaTeX format with BibTeX citations and vector EPS graphs.', 900.00, DATE_ADD(CURRENT_DATE, INTERVAL 6 DAY), 'OPEN', NOW() - INTERVAL 1 DAY),
(11, 7, 1, 'Build Interactive Course Registration UI with Bootstrap 5', 'Build a frontend prototype for a university course advisement system with search filter, course card selection, credit limit calculator, and responsive modal dialogues.', 2500.00, DATE_ADD(CURRENT_DATE, INTERVAL 12 DAY), 'IN_PROGRESS', NOW() - INTERVAL 2 DAY),
(12, 8, 5, 'Statistical Data Analysis with Excel & SPSS for Survey Report', 'Perform descriptive statistics, chi-square tests, and cross-tabulations on a 250-respondent campus survey dataset with accompanying charts and summary write-up.', 1400.00, DATE_ADD(CURRENT_DATE, INTERVAL 9 DAY), 'OPEN', NOW() - INTERVAL 16 HOUR),
(13, 9, 2, 'Design Club Mascot Logo and Social Media Vector Pack', 'Create an owl mascot illustration in flat vector style along with Facebook event banner, Instagram story templates, and club sticker cutouts.', 1800.00, DATE_SUB(CURRENT_DATE, INTERVAL 5 DAY), 'COMPLETED', NOW() - INTERVAL 6 DAY),
(14, 10, 6, 'Discrete Mathematics Peer Tutoring on Graph Theory & Induction', 'Need 2 review sessions covering mathematical induction proofs, Euler/Hamiltonian graphs, Dijkstra\'s algorithm, and recurrence relations for upcoming quiz.', 1000.00, DATE_ADD(CURRENT_DATE, INTERVAL 14 DAY), 'OPEN', NOW() - INTERVAL 10 HOUR)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

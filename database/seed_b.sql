-- =====================================================================
-- CampusTask Database: seed_b.sql
-- Course: CSE 2291 - Database Management System (DBMS)
-- Owner: Person B (Workflow Side)
-- Description: Sample data for skills, task_skills, applications, reviews
-- Import Order: Must be imported AFTER seed_a.sql
-- =====================================================================

USE `campustask`;

-- -------------------------------------------------------------
-- 1. Seed Skills
-- -------------------------------------------------------------
INSERT INTO `skills` (`skill_id`, `skill_name`, `description`) VALUES
(1, 'Python', 'Python scripting, data manipulation, automation'),
(2, 'PHP', 'Backend web development with PHP and PDO'),
(3, 'MySQL', 'Relational database schema design and SQL querying'),
(4, 'HTML & CSS', 'Responsive web page design and modern CSS layouts'),
(5, 'JavaScript', 'Client-side scripting, DOM manipulation, vanilla JS'),
(6, 'PowerPoint', 'Professional academic and business presentation slides'),
(7, 'Graphic Design', 'Flyers, social media banners, vector illustration in Photoshop/Illustrator'),
(8, 'Academic Writing', 'Research paper formatting, grammar review, literature review assistance'),
(9, 'Data Analysis', 'Data visualization with Excel, Pandas, or SPSS'),
(10, 'Video Editing', 'Short video editing, trimming, captions, and audio cleanup')
ON DUPLICATE KEY UPDATE `skill_name` = VALUES(`skill_name`);

-- -------------------------------------------------------------
-- 2. Seed Task Skills (M:N Junction Table)
-- Associates sample tasks with relevant skills
-- -------------------------------------------------------------
INSERT INTO `task_skills` (`task_id`, `skill_id`) VALUES
(1, 6),  -- Task 1: Presentation Slides (PowerPoint)
(1, 7),  -- Task 1: Presentation Slides (Graphic Design)
(2, 1),  -- Task 2: Python Script (Python)
(2, 9),  -- Task 2: Python Script (Data Analysis)
(3, 4),  -- Task 3: Portfolio Webpage (HTML & CSS)
(3, 5),  -- Task 3: Portfolio Webpage (JavaScript)
(3, 2),  -- Task 3: Portfolio Webpage (PHP)
(4, 7),  -- Task 4: Fest Poster (Graphic Design)
(5, 8),  -- Task 5: LaTeX Formatting (Academic Writing)
(6, 10), -- Task 6: Video Edit (Video Editing)
(7, 3),  -- Task 7: MySQL ERD (MySQL)
(8, 6),  -- Task 8: Calculus Tutoring
(9, 10), -- Task 9: Promo Video (Video Editing)
(10, 8), -- Task 10: IEEE Paper (Academic Writing)
(11, 4), -- Task 11: Course Registration UI (HTML & CSS)
(12, 9), -- Task 12: SPSS Analysis (Data Analysis)
(13, 7), -- Task 13: Mascot Logo (Graphic Design)
(14, 6)  -- Task 14: Discrete Math Tutoring
ON DUPLICATE KEY UPDATE `task_id` = VALUES(`task_id`);

-- -------------------------------------------------------------
-- 3. Seed Applications
-- -------------------------------------------------------------
INSERT INTO `applications` (`application_id`, `task_id`, `applicant_id`, `proposal`, `proposed_budget`, `status`, `applied_at`) VALUES
(1, 1, 3, 'Hello! I have created multiple departmental slide presentations and can deliver high-quality visual slides within 48 hours.', 25.00, 'PENDING', NOW() - INTERVAL 2 DAY),
(2, 2, 2, 'I have strong Python experience with pandas and regex. I can automate your CSV data cleaning reliably.', 40.00, 'ACCEPTED', NOW() - INTERVAL 4 DAY),
(3, 3, 3, 'I specialize in clean HTML5/CSS3 and responsive design. Will build your portfolio page with clean code.', 50.00, 'ACCEPTED', NOW() - INTERVAL 7 DAY),
(4, 7, 2, 'I have scored A+ in DBMS CSE 2291 and can build clean 3NF relational schemas with clear ERD documentation.', 1600.00, 'ACCEPTED', NOW() - INTERVAL 1 DAY),
(5, 7, 10, 'I can assist with the database normalization and SQL queries.', 1500.00, 'REJECTED', NOW() - INTERVAL 1 DAY),
(6, 8, 9, 'As a mathematics graduate student, I have tutored over 20 students in calculus and can provide step-by-step exam worksheets.', 1200.00, 'ACCEPTED', NOW() - INTERVAL 3 DAY),
(7, 9, 7, 'Skilled in Premiere Pro and CapCut with experience making event promos and reels.', 2000.00, 'PENDING', NOW() - INTERVAL 1 DAY),
(8, 10, 11, 'Extensive experience formatting journal papers to IEEE Transactions standards.', 900.00, 'PENDING', NOW() - INTERVAL 1 DAY),
(9, 11, 3, 'Expert in Bootstrap 5 and UI layouts. Will deliver mobile-friendly course selection cards with dynamic credit counter.', 2500.00, 'ACCEPTED', NOW() - INTERVAL 2 DAY),
(10, 11, 2, 'Can develop the frontend using vanilla JS and Bootstrap.', 2300.00, 'PENDING', NOW() - INTERVAL 1 DAY),
(11, 12, 5, 'Proficient with SPSS cross-tabulation and generating publication-ready charts.', 1350.00, 'PENDING', NOW() - INTERVAL 1 DAY),
(12, 13, 8, 'Experienced with vector mascot designs in Adobe Illustrator. Will provide high-res SVG and PNG packs.', 1800.00, 'ACCEPTED', NOW() - INTERVAL 5 DAY),
(13, 14, 9, 'I can explain graph theory proofs, tree traversals, and induction step-by-step.', 1000.00, 'PENDING', NOW() - INTERVAL 10 HOUR)
ON DUPLICATE KEY UPDATE `status` = VALUES(`status`);

-- -------------------------------------------------------------
-- 4. Seed Reviews
-- -------------------------------------------------------------
INSERT INTO `reviews` (`review_id`, `task_id`, `reviewer_id`, `reviewee_id`, `rating`, `comment`, `created_at`) VALUES
(1, 3, 2, 3, 5, 'Exceptional work! Delivered a clean, perfectly responsive portfolio page ahead of deadline. Very polite and easy to communicate with.', NOW() - INTERVAL 3 DAY),
(2, 3, 3, 2, 5, 'Great collaborator! Clear requirements and prompt feedback. Would definitely work on their tasks again.', NOW() - INTERVAL 3 DAY),
(3, 8, 6, 9, 5, 'Mahmudul bhai explained calculus concepts so clearly! Scored high in the midterm thanks to his tutoring.', NOW() - INTERVAL 1 DAY),
(4, 13, 9, 8, 5, 'Stunning mascot illustration and very responsive to minor vector tweaks. Highly recommended designer!', NOW() - INTERVAL 4 DAY)
ON DUPLICATE KEY UPDATE `rating` = VALUES(`rating`);

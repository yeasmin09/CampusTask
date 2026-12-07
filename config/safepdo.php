<?php
/**
 * CampusTask - SafePDO Resilient Offline Fallback & In-Memory Data Engine
 * 
 * Provides an identical PDO interface with rich interactive mock data when MySQL is stopped,
 * ensuring all CRUD operations (Edit, Delete, Activate, Deactivate, Post, Apply)
 * work and persist across requests in the current session without any undefined array key warnings.
 */

class SafePDO {
    public $categories = [];
    public $skills = [];
    public $tasks = [];
    public $users = [];
    public $profiles = [];
    public $student_skills = [];
    public $applications = [];
    public $reviews = [];
    public $activity_logs = [];
    public $task_submissions = [];
    public $lastInsertedId = null;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $needs_reseed = false;

        if (isset($_SESSION['_safepdo_tasks']) && is_array($_SESSION['_safepdo_tasks']) && !empty($_SESSION['_safepdo_tasks'])) {
            $this->tasks = $_SESSION['_safepdo_tasks'];
            $this->categories = $_SESSION['_safepdo_categories'] ?? [];
            $this->skills = $_SESSION['_safepdo_skills'] ?? [];
            $this->users = $_SESSION['_safepdo_users'] ?? [];
            $this->profiles = $_SESSION['_safepdo_profiles'] ?? [];
            $this->student_skills = $_SESSION['_safepdo_student_skills'] ?? [];
            $this->applications = $_SESSION['_safepdo_applications'] ?? [];
            $this->reviews = $_SESSION['_safepdo_reviews'] ?? [];
            $this->activity_logs = $_SESSION['_safepdo_activity_logs'] ?? [];
            $this->task_submissions = $_SESSION['_safepdo_task_submissions'] ?? [];

            // Self-healing validation: check that each entity collection is properly formed
            if (empty($this->skills) || !is_array($this->skills) || !isset($this->skills[0]['skill_id'])) {
                $this->seedSkills();
                $needs_reseed = true;
            }
            if (empty($this->categories) || !is_array($this->categories) || !isset($this->categories[0]['category_id'])) {
                $this->seedCategories();
                $needs_reseed = true;
            }
            if (empty($this->users) || !is_array($this->users) || !isset($this->users[0]['user_id'])) {
                $this->seedUsers();
                $needs_reseed = true;
            }
            if (empty($this->profiles) || !is_array($this->profiles) || !isset($this->profiles[0]['user_id'])) {
                $this->seedProfiles();
                $needs_reseed = true;
            }
            if (empty($this->student_skills) || !is_array($this->student_skills)) {
                $this->seedStudentSkills();
                $needs_reseed = true;
            }
            if (empty($this->applications) || !is_array($this->applications) || !isset($this->applications[0]['application_id'])) {
                $this->seedApplications();
                $needs_reseed = true;
            }
            if (empty($this->reviews) || !is_array($this->reviews) || !isset($this->reviews[0]['review_id'])) {
                $this->seedReviews();
                $needs_reseed = true;
            }
            if (empty($this->activity_logs) || !is_array($this->activity_logs)) {
                $this->seedActivityLogs();
                $needs_reseed = true;
            }

            if ($needs_reseed) {
                $this->saveState();
            }
        } else {
            $this->seedDefaults();
        }
    }

    public function seedDefaults() {
        $this->seedCategories();
        $this->seedSkills();
        $this->seedTasks();
        $this->seedUsers();
        $this->seedProfiles();
        $this->seedStudentSkills();
        $this->seedApplications();
        $this->seedReviews();
        $this->seedActivityLogs();
        $this->saveState();
    }

    public function seedCategories() {
        $this->categories = [
            ['category_id' => 1, 'category_name' => 'Graphic Design', 'description' => 'Flyers, social media, presentation design', 'task_count' => 3, 'total_budget' => 2400.00],
            ['category_id' => 2, 'category_name' => 'Web Development', 'description' => 'Frontend, full-stack, portfolio websites', 'task_count' => 5, 'total_budget' => 6500.00],
            ['category_id' => 3, 'category_name' => 'Presentation', 'description' => 'PowerPoint, Google Slides, pitch decks', 'task_count' => 4, 'total_budget' => 3200.00],
            ['category_id' => 4, 'category_name' => 'Writing', 'description' => 'Research papers, thesis review, formatting', 'task_count' => 2, 'total_budget' => 1200.00],
            ['category_id' => 5, 'category_name' => 'Tutoring', 'description' => 'Math, Physics, CSE courses, exam prep', 'task_count' => 3, 'total_budget' => 3000.00],
            ['category_id' => 6, 'category_name' => 'Data Entry', 'description' => 'Excel, CSV cleaning, report summaries', 'task_count' => 2, 'total_budget' => 1800.00],
            ['category_id' => 7, 'category_name' => 'Programming', 'description' => 'Python, C++, Java, algorithms', 'task_count' => 4, 'total_budget' => 5500.00],
            ['category_id' => 8, 'category_name' => 'Video Editing', 'description' => 'Academic video submissions, reels', 'task_count' => 1, 'total_budget' => 1000.00]
        ];
    }

    public function seedSkills() {
        $this->skills = [
            ['skill_id' => 1, 'skill_name' => 'Python', 'description' => 'Automation, pandas, scripting', 'task_count' => 2, 'created_at' => date('Y-m-d H:i:s', strtotime('-15 days'))],
            ['skill_id' => 2, 'skill_name' => 'PHP & MySQL', 'description' => 'Backend database development', 'task_count' => 3, 'created_at' => date('Y-m-d H:i:s', strtotime('-14 days'))],
            ['skill_id' => 3, 'skill_name' => 'HTML5 & CSS3', 'description' => 'Responsive web layouts', 'task_count' => 4, 'created_at' => date('Y-m-d H:i:s', strtotime('-12 days'))],
            ['skill_id' => 4, 'skill_name' => 'JavaScript', 'description' => 'DOM interactions & animations', 'task_count' => 3, 'created_at' => date('Y-m-d H:i:s', strtotime('-10 days'))],
            ['skill_id' => 5, 'skill_name' => 'PowerPoint', 'description' => 'Visual pitch decks & slides', 'task_count' => 2, 'created_at' => date('Y-m-d H:i:s', strtotime('-8 days'))],
            ['skill_id' => 6, 'skill_name' => 'Photoshop', 'description' => 'Graphic & poster design', 'task_count' => 1, 'created_at' => date('Y-m-d H:i:s', strtotime('-6 days'))],
            ['skill_id' => 7, 'skill_name' => 'Academic Writing', 'description' => 'Thesis, IEEE formatting, proofreading', 'task_count' => 2, 'created_at' => date('Y-m-d H:i:s', strtotime('-5 days'))],
            ['skill_id' => 8, 'skill_name' => 'Data Analysis', 'description' => 'Excel, statistics, cleaning', 'task_count' => 1, 'created_at' => date('Y-m-d H:i:s', strtotime('-3 days'))]
        ];
    }

    public function seedTasks() {
        $this->tasks = [
            [
                'task_id' => 1,
                'poster_id' => 2,
                'category_id' => 3,
                'title' => 'Design 10 Academic Presentation Slides for DBMS Project',
                'description' => 'Need a modern, highly visual 10-slide PowerPoint presentation with custom infographics and clean citations for our Environmental Studies class.',
                'budget' => 800.00,
                'deadline' => date('Y-m-d H:i:s', strtotime('+2 days')),
                'status' => 'OPEN',
                'created_at' => date('Y-m-d H:i:s', strtotime('-1 day')),
                'poster_name' => 'Rafi Ahmed',
                'poster_email' => 'rafi@student.test',
                'poster_department' => 'Computer Science & Engineering',
                'category_name' => 'Presentation',
                'app_count' => 1,
                'application_count' => 1,
                'total_applicants' => 1,
                'pending_applicants' => 1,
                'skills_list' => 'PowerPoint||Graphic Design'
            ],
            [
                'task_id' => 2,
                'poster_id' => 3,
                'category_id' => 4,
                'title' => 'Python Script for Cleaning CSV Dataset',
                'description' => 'Need a Python script using pandas and regex to automate grading spreadsheets, remove duplicates, and calculate CGPA statistics.',
                'budget' => 1200.00,
                'deadline' => date('Y-m-d H:i:s', strtotime('+5 days')),
                'status' => 'IN_PROGRESS',
                'created_at' => date('Y-m-d H:i:s', strtotime('-2 days')),
                'poster_name' => 'Nusrat Jahan',
                'poster_email' => 'nusrat@student.test',
                'poster_department' => 'Software Engineering',
                'category_name' => 'Programming',
                'app_count' => 1,
                'application_count' => 1,
                'total_applicants' => 1,
                'pending_applicants' => 0,
                'skills_list' => 'Python||Data Analysis'
            ],
            [
                'task_id' => 3,
                'poster_id' => 2,
                'category_id' => 1,
                'title' => 'Build Responsive Student Portfolio Webpage',
                'description' => 'Looking for someone to code a single-page clean portfolio website featuring About, Projects, and Contact sections using clean HTML5 and vanilla CSS.',
                'budget' => 2000.00,
                'deadline' => date('Y-m-d H:i:s', strtotime('-1 day')),
                'status' => 'COMPLETED',
                'created_at' => date('Y-m-d H:i:s', strtotime('-3 days')),
                'poster_name' => 'Rafi Ahmed',
                'poster_email' => 'rafi@student.test',
                'poster_department' => 'Computer Science & Engineering',
                'category_name' => 'Web Development',
                'app_count' => 1,
                'application_count' => 1,
                'total_applicants' => 1,
                'pending_applicants' => 0,
                'skills_list' => 'HTML5 & CSS3||JavaScript'
            ],
            [
                'task_id' => 4,
                'poster_id' => 4,
                'category_id' => 2,
                'title' => 'Design Departmental Fest Poster and Banner',
                'description' => 'Need modern event poster designs in Adobe Illustrator or Photoshop formatted for both social media posting and A3 size print output.',
                'budget' => 1500.00,
                'deadline' => date('Y-m-d H:i:s', strtotime('+8 days')),
                'status' => 'OPEN',
                'created_at' => date('Y-m-d H:i:s', strtotime('-1 day')),
                'poster_name' => 'Joynob Akter Yesmin',
                'poster_email' => 'joynobakteryesmin.09@gmail.com',
                'poster_department' => 'Electrical & Electronic Engineering',
                'category_name' => 'Graphic Design',
                'app_count' => 1,
                'application_count' => 1,
                'total_applicants' => 1,
                'pending_applicants' => 1,
                'skills_list' => 'Photoshop||Graphic Design'
            ],
            [
                'task_id' => 5,
                'poster_id' => 3,
                'category_id' => 5,
                'title' => 'Review and Format Research Literature Review in LaTeX',
                'description' => 'Convert an existing literature review manuscript into standard IEEE double-column LaTeX format with BibTeX citations and vector EPS graphs.',
                'budget' => 950.00,
                'deadline' => date('Y-m-d H:i:s', strtotime('+4 days')),
                'status' => 'OPEN',
                'created_at' => date('Y-m-d H:i:s', strtotime('-12 hours')),
                'poster_name' => 'Nusrat Jahan',
                'poster_email' => 'nusrat@student.test',
                'poster_department' => 'Software Engineering',
                'category_name' => 'Academic Writing',
                'app_count' => 1,
                'application_count' => 1,
                'total_applicants' => 1,
                'pending_applicants' => 1,
                'skills_list' => 'Academic Writing||LaTeX'
            ],
            [
                'task_id' => 6,
                'poster_id' => 2,
                'category_id' => 7,
                'title' => 'Campus Event Teaser Video Edit',
                'description' => 'Edit a 60-second high-energy teaser video for our annual tech fest using Canva, CapCut, or Premiere with background music and motion titles.',
                'budget' => 700.00,
                'deadline' => date('Y-m-d H:i:s', strtotime('+6 days')),
                'status' => 'OPEN',
                'created_at' => date('Y-m-d H:i:s', strtotime('-5 hours')),
                'poster_name' => 'Rafi Ahmed',
                'poster_email' => 'rafi@student.test',
                'poster_department' => 'Computer Science & Engineering',
                'category_name' => 'video Editor',
                'app_count' => 0,
                'application_count' => 0,
                'total_applicants' => 0,
                'pending_applicants' => 0,
                'skills_list' => 'Video Editing'
            ],
            [
                'task_id' => 7,
                'poster_id' => 5,
                'category_id' => 1,
                'title' => 'Develop MySQL Database ERD and Relational Schema for Library System',
                'description' => 'Need an experienced DBMS student to design a normalized 3NF relational schema, entity relationship diagram (ERD), and write clean DDL table creation scripts with foreign keys.',
                'budget' => 1600.00,
                'deadline' => date('Y-m-d H:i:s', strtotime('+8 days')),
                'status' => 'IN_PROGRESS',
                'created_at' => date('Y-m-d H:i:s', strtotime('-1 day')),
                'poster_name' => 'Tanvir Hasan',
                'poster_email' => 'tanvir.hasan@student.test',
                'poster_department' => 'Computer Science & Engineering',
                'category_name' => 'Web Development',
                'app_count' => 2,
                'application_count' => 2,
                'total_applicants' => 2,
                'pending_applicants' => 0,
                'skills_list' => 'MySQL||Database Management'
            ],
            [
                'task_id' => 8,
                'poster_id' => 6,
                'category_id' => 6,
                'title' => 'Tutoring Sessions for Differential Calculus Midterm Exam',
                'description' => 'Looking for an A+ peer tutor to explain Integration by Parts, L\'Hôpital\'s rule, and past midterm question banks over 3 one-hour revision sessions.',
                'budget' => 1200.00,
                'deadline' => date('Y-m-d H:i:s', strtotime('-2 days')),
                'status' => 'COMPLETED',
                'created_at' => date('Y-m-d H:i:s', strtotime('-4 days')),
                'poster_name' => 'Sadia Rahman',
                'poster_email' => 'sadia.rahman@student.test',
                'poster_department' => 'Civil Engineering',
                'category_name' => 'Tutoring',
                'app_count' => 1,
                'application_count' => 1,
                'total_applicants' => 1,
                'pending_applicants' => 0,
                'skills_list' => 'Tutoring||Calculus'
            ],
            [
                'task_id' => 9,
                'poster_id' => 3,
                'category_id' => 7,
                'title' => 'Create Animated Promo Video for CSE Tech Carnival 2026',
                'description' => 'Seeking a student video editor to compile club footage, motion titles, countdown animations, and upbeat background music into a 60-second teaser reel.',
                'budget' => 2200.00,
                'deadline' => date('Y-m-d H:i:s', strtotime('+15 days')),
                'status' => 'OPEN',
                'created_at' => date('Y-m-d H:i:s', strtotime('-18 hours')),
                'poster_name' => 'Nusrat Jahan',
                'poster_email' => 'nusrat@student.test',
                'poster_department' => 'Software Engineering',
                'category_name' => 'video Editor',
                'app_count' => 1,
                'application_count' => 1,
                'total_applicants' => 1,
                'pending_applicants' => 1,
                'skills_list' => 'Video Editing||Animation'
            ],
            [
                'task_id' => 10,
                'poster_id' => 4,
                'category_id' => 5,
                'title' => 'Format IEEE Research Paper & Reference Citations in LaTeX',
                'description' => 'Convert an existing 8-page MS Word research manuscript into standard IEEE double-column LaTeX format with BibTeX citations and vector EPS graphs.',
                'budget' => 900.00,
                'deadline' => date('Y-m-d H:i:s', strtotime('+6 days')),
                'status' => 'OPEN',
                'created_at' => date('Y-m-d H:i:s', strtotime('-1 day')),
                'poster_name' => 'Joynob Akter Yesmin',
                'poster_email' => 'joynobakteryesmin.09@gmail.com',
                'poster_department' => 'Electrical & Electronic Engineering',
                'category_name' => 'Academic Writing',
                'app_count' => 1,
                'application_count' => 1,
                'total_applicants' => 1,
                'pending_applicants' => 1,
                'skills_list' => 'LaTeX||Academic Writing'
            ],
            [
                'task_id' => 11,
                'poster_id' => 7,
                'category_id' => 1,
                'title' => 'Build Interactive Course Registration UI with Bootstrap 5',
                'description' => 'Build a frontend prototype for a university course advisement system with search filter, course card selection, credit limit calculator, and responsive modal dialogues.',
                'budget' => 2500.00,
                'deadline' => date('Y-m-d H:i:s', strtotime('+12 days')),
                'status' => 'IN_PROGRESS',
                'created_at' => date('Y-m-d H:i:s', strtotime('-2 days')),
                'poster_name' => 'Fahim Muntashir',
                'poster_email' => 'fahim.m@student.test',
                'poster_department' => 'Business Administration (BBA)',
                'category_name' => 'Web Development',
                'app_count' => 2,
                'application_count' => 2,
                'total_applicants' => 2,
                'pending_applicants' => 1,
                'skills_list' => 'Bootstrap||HTML & CSS'
            ],
            [
                'task_id' => 12,
                'poster_id' => 8,
                'category_id' => 5,
                'title' => 'Statistical Data Analysis with Excel & SPSS for Survey Report',
                'description' => 'Perform descriptive statistics, chi-square tests, and cross-tabulations on a 250-respondent campus survey dataset with accompanying charts and summary write-up.',
                'budget' => 1400.00,
                'deadline' => date('Y-m-d H:i:s', strtotime('+9 days')),
                'status' => 'OPEN',
                'created_at' => date('Y-m-d H:i:s', strtotime('-16 hours')),
                'poster_name' => 'Anika Tabassum',
                'poster_email' => 'anika.tabassum@student.test',
                'poster_department' => 'Architecture',
                'category_name' => 'Academic Writing',
                'app_count' => 1,
                'application_count' => 1,
                'total_applicants' => 1,
                'pending_applicants' => 1,
                'skills_list' => 'Data Analysis||Excel'
            ],
            [
                'task_id' => 13,
                'poster_id' => 9,
                'category_id' => 2,
                'title' => 'Design Club Mascot Logo and Social Media Vector Pack',
                'description' => 'Create an owl mascot illustration in flat vector style along with Facebook event banner, Instagram story templates, and club sticker cutouts.',
                'budget' => 1800.00,
                'deadline' => date('Y-m-d H:i:s', strtotime('-5 days')),
                'status' => 'COMPLETED',
                'created_at' => date('Y-m-d H:i:s', strtotime('-6 days')),
                'poster_name' => 'Mahmudul Karim',
                'poster_email' => 'mahmudul.karim@student.test',
                'poster_department' => 'Mathematics',
                'category_name' => 'Graphic Design',
                'app_count' => 1,
                'application_count' => 1,
                'total_applicants' => 1,
                'pending_applicants' => 0,
                'skills_list' => 'Graphic Design||Illustrator'
            ],
            [
                'task_id' => 14,
                'poster_id' => 10,
                'category_id' => 6,
                'title' => 'Discrete Mathematics Peer Tutoring on Graph Theory & Induction',
                'description' => 'Need 2 review sessions covering mathematical induction proofs, Euler/Hamiltonian graphs, Dijkstra\'s algorithm, and recurrence relations for upcoming quiz.',
                'budget' => 1000.00,
                'deadline' => date('Y-m-d H:i:s', strtotime('+14 days')),
                'status' => 'OPEN',
                'created_at' => date('Y-m-d H:i:s', strtotime('-10 hours')),
                'poster_name' => 'Mehnaz Parveen',
                'poster_email' => 'mehnaz.parveen@student.test',
                'poster_department' => 'Software Engineering',
                'category_name' => 'Tutoring',
                'app_count' => 1,
                'application_count' => 1,
                'total_applicants' => 1,
                'pending_applicants' => 1,
                'skills_list' => 'Tutoring||Discrete Math'
            ]
        ];
    }

    public function seedUsers() {
        $this->users = [
            [
                'user_id' => 1,
                'full_name' => 'System Administrator',
                'email' => 'admin@campustask.test',
                'password_hash' => password_hash('Admin@123', PASSWORD_BCRYPT),
                'role' => 'ADMIN',
                'account_status' => 'ACTIVE',
                'created_at' => '2026-01-01 10:00:00',
                'task_count' => 0,
                'application_count' => 0
            ],
            [
                'user_id' => 2,
                'full_name' => 'Rafi Ahmed',
                'email' => 'rafi@student.test',
                'password_hash' => password_hash('Student@123', PASSWORD_BCRYPT),
                'role' => 'STUDENT',
                'account_status' => 'ACTIVE',
                'created_at' => '2026-01-10 12:00:00',
                'task_count' => 3,
                'application_count' => 3
            ],
            [
                'user_id' => 3,
                'full_name' => 'Nusrat Jahan',
                'email' => 'nusrat@student.test',
                'password_hash' => password_hash('Student@123', PASSWORD_BCRYPT),
                'role' => 'STUDENT',
                'account_status' => 'ACTIVE',
                'created_at' => '2026-01-12 14:00:00',
                'task_count' => 2,
                'application_count' => 2
            ],
            [
                'user_id' => 4,
                'full_name' => 'Joynob Akter Yesmin',
                'email' => 'joynobakteryesmin.09@gmail.com',
                'password_hash' => password_hash('Student@123', PASSWORD_BCRYPT),
                'role' => 'STUDENT',
                'account_status' => 'ACTIVE',
                'created_at' => '2026-01-14 15:00:00',
                'task_count' => 2,
                'application_count' => 1
            ],
            [
                'user_id' => 5,
                'full_name' => 'Tanvir Hasan',
                'email' => 'tanvir.hasan@student.test',
                'password_hash' => password_hash('Student@123', PASSWORD_BCRYPT),
                'role' => 'STUDENT',
                'account_status' => 'ACTIVE',
                'created_at' => '2026-01-15 16:00:00',
                'task_count' => 1,
                'application_count' => 1
            ],
            [
                'user_id' => 6,
                'full_name' => 'Sadia Rahman',
                'email' => 'sadia.rahman@student.test',
                'password_hash' => password_hash('Student@123', PASSWORD_BCRYPT),
                'role' => 'STUDENT',
                'account_status' => 'ACTIVE',
                'created_at' => '2026-01-18 11:00:00',
                'task_count' => 1,
                'application_count' => 1
            ],
            [
                'user_id' => 7,
                'full_name' => 'Fahim Muntashir',
                'email' => 'fahim.m@student.test',
                'password_hash' => password_hash('Student@123', PASSWORD_BCRYPT),
                'role' => 'STUDENT',
                'account_status' => 'ACTIVE',
                'created_at' => '2026-01-20 10:00:00',
                'task_count' => 1,
                'application_count' => 1
            ],
            [
                'user_id' => 8,
                'full_name' => 'Anika Tabassum',
                'email' => 'anika.tabassum@student.test',
                'password_hash' => password_hash('Student@123', PASSWORD_BCRYPT),
                'role' => 'STUDENT',
                'account_status' => 'ACTIVE',
                'created_at' => '2026-01-22 13:00:00',
                'task_count' => 1,
                'application_count' => 1
            ],
            [
                'user_id' => 9,
                'full_name' => 'Mahmudul Karim',
                'email' => 'mahmudul.karim@student.test',
                'password_hash' => password_hash('Student@123', PASSWORD_BCRYPT),
                'role' => 'STUDENT',
                'account_status' => 'ACTIVE',
                'created_at' => '2026-01-24 14:00:00',
                'task_count' => 1,
                'application_count' => 2
            ],
            [
                'user_id' => 10,
                'full_name' => 'Mehnaz Parveen',
                'email' => 'mehnaz.parveen@student.test',
                'password_hash' => password_hash('Student@123', PASSWORD_BCRYPT),
                'role' => 'STUDENT',
                'account_status' => 'ACTIVE',
                'created_at' => '2026-01-25 15:00:00',
                'task_count' => 1,
                'application_count' => 1
            ],
            [
                'user_id' => 11,
                'full_name' => 'Zubair Al Mamun',
                'email' => 'zubair.mamun@student.test',
                'password_hash' => password_hash('Student@123', PASSWORD_BCRYPT),
                'role' => 'STUDENT',
                'account_status' => 'ACTIVE',
                'created_at' => '2026-01-26 16:00:00',
                'task_count' => 0,
                'application_count' => 2
            ]
        ];
    }

    public function seedApplications() {
        $this->applications = [
            [
                'application_id' => 1,
                'task_id' => 6,
                'applicant_id' => 2,
                'applicant_user_id' => 2,
                'proposed_budget' => 1000.00,
                'status' => 'ACCEPTED',
                'app_status' => 'ACCEPTED',
                'cover_letter' => 'I have scored A+ in Calculus I and have tutored 4 peers last semester.',
                'proposal' => 'I have scored A+ in Calculus I and have tutored 4 peers last semester.',
                'applied_at' => date('Y-m-d H:i:s', strtotime('-4 days')),
                'title' => 'Math Tutoring for Calculus I Integration & Limits Final Exam',
                'task_title' => 'Math Tutoring for Calculus I Integration & Limits Final Exam',
                'deadline' => date('Y-m-d H:i:s', strtotime('+6 days')),
                'task_status' => 'COMPLETED',
                'poster_name' => 'Sadia Rahman',
                'applicant_name' => 'Rafi Ahmed',
                'freelancer_name' => 'Rafi Ahmed',
                'applicant_email' => 'rafi@student.test',
                'student_id' => '220104000',
                'department' => 'Computer Science & Engineering',
                'bio' => 'Passionate CSE student specializing in full-stack web development.'
            ],
            [
                'application_id' => 2,
                'task_id' => 2,
                'applicant_id' => 2,
                'applicant_user_id' => 2,
                'proposed_budget' => 2000.00,
                'status' => 'PENDING',
                'app_status' => 'PENDING',
                'cover_letter' => 'I am proficient in PHP, PDO, password hashing and Bootstrap/Custom CSS.',
                'proposal' => 'I am proficient in PHP, PDO, password hashing and Bootstrap/Custom CSS.',
                'applied_at' => date('Y-m-d H:i:s', strtotime('-1 day')),
                'title' => 'Build a Responsive Student Portfolio Website with HTML & CSS',
                'task_title' => 'Build a Responsive Student Portfolio Website with HTML & CSS',
                'deadline' => date('Y-m-d H:i:s', strtotime('+5 days')),
                'task_status' => 'OPEN',
                'poster_name' => 'Nusrat Jahan',
                'applicant_name' => 'Rafi Ahmed',
                'freelancer_name' => 'Rafi Ahmed',
                'applicant_email' => 'rafi@student.test',
                'student_id' => '220104000',
                'department' => 'Computer Science & Engineering',
                'bio' => 'Passionate CSE student specializing in full-stack web development.'
            ],
            [
                'application_id' => 3,
                'task_id' => 1,
                'applicant_id' => 3,
                'applicant_user_id' => 3,
                'proposed_budget' => 800.00,
                'status' => 'PENDING',
                'app_status' => 'PENDING',
                'cover_letter' => 'I have designed over 20 PowerPoint decks for university clubs.',
                'proposal' => 'I have designed over 20 PowerPoint decks for university clubs.',
                'applied_at' => date('Y-m-d H:i:s', strtotime('-18 hours')),
                'title' => 'Create a 10-slide PowerPoint Presentation on Climate Change',
                'task_title' => 'Create a 10-slide PowerPoint Presentation on Climate Change',
                'deadline' => date('Y-m-d H:i:s', strtotime('+2 days')),
                'task_status' => 'OPEN',
                'poster_name' => 'Rafi Ahmed',
                'applicant_name' => 'Nusrat Jahan',
                'freelancer_name' => 'Nusrat Jahan',
                'applicant_email' => 'nusrat@student.test',
                'student_id' => '220104001',
                'department' => 'Software Engineering',
                'bio' => 'UI/UX enthusiast, Figma designer, and frontend specialist.'
            ]
        ];
    }

    public function seedReviews() {
        $this->reviews = [
            [
                'review_id' => 1,
                'task_id' => 6,
                'reviewer_id' => 5,
                'reviewee_id' => 2,
                'rating' => 5,
                'comment' => 'Outstanding tutor! Explained integration and limits with clear diagrams. Highly recommended.',
                'created_at' => date('Y-m-d H:i:s', strtotime('-2 days')),
                'reviewer_name' => 'Sadia Rahman',
                'reviewer_email' => 'sadia@student.test',
                'reviewee_name' => 'Rafi Ahmed',
                'reviewee_email' => 'rafi@student.test',
                'task_title' => 'Math Tutoring for Calculus I Integration & Limits'
            ],
            [
                'review_id' => 2,
                'task_id' => 3,
                'reviewer_id' => 2,
                'reviewee_id' => 4,
                'rating' => 5,
                'comment' => 'Great work on the term paper summary. Delivered well before the deadline.',
                'created_at' => date('Y-m-d H:i:s', strtotime('-3 days')),
                'reviewer_name' => 'Rafi Ahmed',
                'reviewer_email' => 'rafi@student.test',
                'reviewee_name' => 'Tanvir Ahmed',
                'reviewee_email' => 'tanvir@student.test',
                'task_title' => 'Write a Comprehensive Summary on DBMS Normalization'
            ]
        ];
    }

    public function seedActivityLogs() {
        $this->activity_logs = [
            [
                'id' => 1,
                'admin_id' => 1,
                'admin_name' => 'System Administrator',
                'action' => 'SYSTEM_INIT',
                'target_type' => 'SYSTEM',
                'target_id' => 1,
                'details' => 'CampusTask administrative governance initialized.',
                'created_at' => date('Y-m-d H:i:s', strtotime('-1 day'))
            ]
        ];
    }

    public function seedProfiles() {
        $this->profiles = [
            [
                'profile_id' => 1,
                'user_id' => 2,
                'student_id' => '220104001',
                'department' => 'Computer Science & Engineering',
                'academic_level' => 'Undergraduate',
                'university_name' => 'Ahsanullah University of Science and Technology',
                'academic_year' => '3rd Year / 1st Semester',
                'bio' => 'Passionate CSE student specializing in full-stack web development, Python automation, and algorithm design.',
                'profile_image' => '',
                'skills' => 'Python, PHP, MySQL, HTML & CSS, JavaScript',
                'created_at' => '2026-01-10 12:00:00'
            ],
            [
                'profile_id' => 2,
                'user_id' => 3,
                'student_id' => '220104002',
                'department' => 'Software Engineering',
                'academic_level' => 'Undergraduate',
                'university_name' => 'Ahsanullah University of Science and Technology',
                'academic_year' => '3rd Year / 2nd Semester',
                'bio' => 'UI/UX enthusiast, Figma designer, and frontend specialist with an eye for clean slide decks.',
                'profile_image' => '',
                'skills' => 'Graphic Design, Figma, UI/UX, PowerPoint, HTML & CSS',
                'created_at' => '2026-01-12 14:00:00'
            ],
            [
                'profile_id' => 3,
                'user_id' => 4,
                'student_id' => '220104003',
                'department' => 'Electrical & Electronic Engineering',
                'academic_level' => 'Undergraduate',
                'university_name' => 'Ahsanullah University of Science and Technology',
                'academic_year' => '2nd Year / 2nd Semester',
                'bio' => 'EEE student passionate about research writing, circuit design, and mathematics tutoring.',
                'profile_image' => '',
                'skills' => 'Academic Writing, MATLAB, Data Analysis, Tutoring',
                'created_at' => '2026-01-14 15:00:00'
            ],
            [
                'profile_id' => 4,
                'user_id' => 5,
                'student_id' => '220104004',
                'department' => 'Computer Science & Engineering',
                'academic_level' => 'Undergraduate',
                'university_name' => 'Ahsanullah University of Science and Technology',
                'academic_year' => '4th Year / 1st Semester',
                'bio' => 'Final year CSE student focusing on data science, pandas, and statistical modeling.',
                'profile_image' => '',
                'skills' => 'Python, Machine Learning, Data Analysis, SQL',
                'created_at' => '2026-01-15 16:00:00'
            ],
            [
                'profile_id' => 5,
                'user_id' => 6,
                'student_id' => '220104005',
                'department' => 'Civil Engineering',
                'academic_level' => 'Undergraduate',
                'university_name' => 'Ahsanullah University of Science and Technology',
                'academic_year' => '3rd Year / 1st Semester',
                'bio' => 'Civil engineering student experienced with CAD schematics and technical project reports.',
                'profile_image' => '',
                'skills' => 'AutoCAD, Academic Writing, PowerPoint, Tutoring',
                'created_at' => '2026-01-18 11:00:00'
            ],
            [
                'profile_id' => 6,
                'user_id' => 7,
                'student_id' => '220104006',
                'department' => 'Business Administration (BBA)',
                'academic_level' => 'Undergraduate',
                'university_name' => 'Ahsanullah University of Science and Technology',
                'academic_year' => '2nd Year / 1st Semester',
                'bio' => 'BBA student with expertise in pitch deck presentations, market research, and financial reports.',
                'profile_image' => '',
                'skills' => 'PowerPoint, Content Writing, Excel, Video Editing',
                'created_at' => '2026-01-20 10:00:00'
            ],
            [
                'profile_id' => 7,
                'user_id' => 8,
                'student_id' => '220104007',
                'department' => 'Architecture',
                'academic_level' => 'Undergraduate',
                'university_name' => 'Ahsanullah University of Science and Technology',
                'academic_year' => '4th Year / 2nd Semester',
                'bio' => 'Creative architecture student proficient in digital illustration and event branding.',
                'profile_image' => '',
                'skills' => 'Graphic Design, Photoshop, Illustrator, 3D Modeling',
                'created_at' => '2026-01-22 13:00:00'
            ],
            [
                'profile_id' => 8,
                'user_id' => 9,
                'student_id' => '220104008',
                'department' => 'Mathematics',
                'academic_level' => 'Postgraduate (Master\'s)',
                'university_name' => 'Ahsanullah University of Science and Technology',
                'academic_year' => '1st Year / 2nd Semester',
                'bio' => 'Graduate student offering academic mentoring in university calculus and discrete mathematics.',
                'profile_image' => '',
                'skills' => 'Calculus, Linear Algebra, Tutoring, LaTeX',
                'created_at' => '2026-01-24 14:00:00'
            ],
            [
                'profile_id' => 9,
                'user_id' => 10,
                'student_id' => '220104009',
                'department' => 'Software Engineering',
                'academic_level' => 'Undergraduate',
                'university_name' => 'Ahsanullah University of Science and Technology',
                'academic_year' => '3rd Year / 1st Semester',
                'bio' => 'Full-stack enthusiast who loves building responsive web apps and debugging code.',
                'profile_image' => '',
                'skills' => 'JavaScript, React, Web Development, PHP',
                'created_at' => '2026-01-25 15:00:00'
            ],
            [
                'profile_id' => 10,
                'user_id' => 11,
                'student_id' => '220104010',
                'department' => 'English Literature',
                'academic_level' => 'Undergraduate',
                'university_name' => 'Ahsanullah University of Science and Technology',
                'academic_year' => '4th Year / 1st Semester',
                'bio' => 'Experienced academic proofreader and thesis editor specialized in APA/IEEE citation styles.',
                'profile_image' => '',
                'skills' => 'Academic Writing, Proofreading, Thesis Editing, Translation',
                'created_at' => '2026-01-26 16:00:00'
            ]
        ];
    }

    public function seedStudentSkills() {
        $this->student_skills = [
            ['id' => 1, 'user_id' => 2, 'skill_name' => 'HTML', 'created_at' => date('Y-m-d H:i:s')],
            ['id' => 2, 'user_id' => 2, 'skill_name' => 'CSS', 'created_at' => date('Y-m-d H:i:s')],
            ['id' => 3, 'user_id' => 2, 'skill_name' => 'PHP', 'created_at' => date('Y-m-d H:i:s')],
            ['id' => 4, 'user_id' => 2, 'skill_name' => 'MySQL', 'created_at' => date('Y-m-d H:i:s')],
            ['id' => 5, 'user_id' => 2, 'skill_name' => 'JavaScript', 'created_at' => date('Y-m-d H:i:s')],
            ['id' => 6, 'user_id' => 2, 'skill_name' => 'Teamwork', 'created_at' => date('Y-m-d H:i:s')],
            ['id' => 7, 'user_id' => 3, 'skill_name' => 'Figma', 'created_at' => date('Y-m-d H:i:s')],
            ['id' => 8, 'user_id' => 3, 'skill_name' => 'UI/UX', 'created_at' => date('Y-m-d H:i:s')],
            ['id' => 9, 'user_id' => 3, 'skill_name' => 'Photoshop', 'created_at' => date('Y-m-d H:i:s')],
            ['id' => 10, 'user_id' => 4, 'skill_name' => 'Python', 'created_at' => date('Y-m-d H:i:s')],
            ['id' => 11, 'user_id' => 4, 'skill_name' => 'Data Analysis', 'created_at' => date('Y-m-d H:i:s')],
            ['id' => 12, 'user_id' => 5, 'skill_name' => 'Calculus', 'created_at' => date('Y-m-d H:i:s')],
            ['id' => 13, 'user_id' => 5, 'skill_name' => 'Tutoring', 'created_at' => date('Y-m-d H:i:s')]
        ];
    }

    public function saveState() {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['_safepdo_tasks'] = $this->tasks;
            $_SESSION['_safepdo_categories'] = $this->categories;
            $_SESSION['_safepdo_skills'] = $this->skills;
            $_SESSION['_safepdo_users'] = $this->users;
            $_SESSION['_safepdo_profiles'] = $this->profiles;
            $_SESSION['_safepdo_student_skills'] = $this->student_skills;
            $_SESSION['_safepdo_applications'] = $this->applications;
            $_SESSION['_safepdo_reviews'] = $this->reviews;
            $_SESSION['_safepdo_activity_logs'] = $this->activity_logs;
            $_SESSION['_safepdo_task_submissions'] = $this->task_submissions;
        }
    }

    public function query($sql) {
        return new SafePDOStatement($this->resolveData($sql), $sql, $this);
    }

    public function prepare($sql) {
        return new SafePDOStatement($this->resolveData($sql), $sql, $this);
    }

    public function exec($sql) {
        $sql_lower = trim(strtolower($sql));
        if (str_starts_with($sql_lower, 'delete') || str_starts_with($sql_lower, 'update') || str_starts_with($sql_lower, 'insert')) {
            $stmt = new SafePDOStatement([], $sql, $this);
            $stmt->execute([]);
            return 1;
        }
        return 1;
    }

    public function beginTransaction() { return true; }
    public function commit() { return true; }
    public function rollBack() { return true; }
    public function inTransaction() { return false; }
    public function lastInsertId() { return $this->lastInsertedId ?: rand(10, 999); }
    public function getAttribute($attr) { return true; }

    public function getBaseTable($sql) {
        $sql_clean = trim($sql);
        // Strip nested subqueries in parentheses
        $clean = preg_replace('/\([^()]*\)/', '', $sql_clean);
        while (preg_match('/\([^()]*\)/', $clean)) {
            $clean = preg_replace('/\([^()]*\)/', '', $clean);
        }
        if (preg_match('/\bfrom\s+([a-zA-Z_]+)/i', $clean, $m)) {
            return strtolower($m[1]);
        }
        return '';
    }

    public function resolveData($sql) {
        $sql_lower = trim(strtolower($sql));
        $base = $this->getBaseTable($sql);
        $is_count_query = (bool)preg_match('/^\s*select\s+count\s*\(/i', $sql_lower);

        // Count queries
        if ($is_count_query) {
            if ($base === 'users') {
                if (str_contains($sql_lower, "role = 'student'") || str_contains($sql_lower, 'role = "student"')) {
                    return count(array_filter($this->users, fn($u) => strtoupper($u['role']) === 'STUDENT'));
                }
                return count($this->users);
            }
            if ($base === 'tasks') {
                if (str_contains($sql_lower, 'status = "open"') || str_contains($sql_lower, "status = 'open'")) {
                    return count(array_filter($this->tasks, fn($t) => strtoupper($t['status']) === 'OPEN'));
                }
                if (str_contains($sql_lower, 'status in ("open", "in_progress")') || str_contains($sql_lower, "status in ('open', 'in_progress')")) {
                    return count(array_filter($this->tasks, fn($t) => in_array(strtoupper($t['status']), ['OPEN', 'IN_PROGRESS'], true)));
                }
                if (str_contains($sql_lower, 'status = "completed"') || str_contains($sql_lower, "status = 'completed'")) {
                    return count(array_filter($this->tasks, fn($t) => strtoupper($t['status']) === 'COMPLETED'));
                }
                if (str_contains($sql_lower, 'status = "cancelled"') || str_contains($sql_lower, "status = 'cancelled'")) {
                    return count(array_filter($this->tasks, fn($t) => strtoupper($t['status']) === 'CANCELLED'));
                }
                return count($this->tasks);
            }
            if ($base === 'applications') {
                if (str_contains($sql_lower, 'status = "pending"') || str_contains($sql_lower, "status = 'pending'")) {
                    return count(array_filter($this->applications, fn($a) => strtoupper($a['status']) === 'PENDING'));
                }
                if (str_contains($sql_lower, 'status = "accepted"') || str_contains($sql_lower, "status = 'accepted'")) {
                    return count(array_filter($this->applications, fn($a) => strtoupper($a['status']) === 'ACCEPTED'));
                }
                return count($this->applications);
            }
            if ($base === 'reviews') return count($this->reviews);
            if ($base === 'categories') return count($this->categories);
            if ($base === 'skills') return count($this->skills);
            if ($base === 'task_skills') return 0;
            return count($this->tasks);
        }

        // Entity tables resolution (Numeric Ascending ID order)
        if ($base === 'users') {
            $sorted_users = $this->users;
            usort($sorted_users, fn($a, $b) => (int)($a['user_id'] ?? 0) <=> (int)($b['user_id'] ?? 0));
            return $sorted_users;
        }
        if ($base === 'skills') {
            $sorted_skills = $this->skills;
            usort($sorted_skills, fn($a, $b) => (int)($a['skill_id'] ?? 0) <=> (int)($b['skill_id'] ?? 0));
            return $sorted_skills;
        }
        if ($base === 'categories') {
            $sorted_cats = $this->categories;
            usort($sorted_cats, fn($a, $b) => (int)($a['category_id'] ?? 0) <=> (int)($b['category_id'] ?? 0));
            return $sorted_cats;
        }
        if ($base === 'reviews') {
            $sorted_revs = $this->reviews;
            usort($sorted_revs, fn($a, $b) => (int)($a['review_id'] ?? 0) <=> (int)($b['review_id'] ?? 0));
            return $sorted_revs;
        }
        if ($base === 'applications') {
            $sorted_apps = $this->applications;
            usort($sorted_apps, fn($a, $b) => (int)($a['application_id'] ?? 0) <=> (int)($b['application_id'] ?? 0));
            return $sorted_apps;
        }
        if ($base === 'tasks') {
            $sorted_tasks = $this->tasks;
            usort($sorted_tasks, fn($a, $b) => (int)($a['task_id'] ?? 0) <=> (int)($b['task_id'] ?? 0));
            return $sorted_tasks;
        }
        if ($base === 'profiles') return $this->profiles;
        if ($base === 'student_skills') return $this->student_skills;
        if ($base === 'task_skills') return $this->skills;
        if ($base === 'admin_activity_logs' || $base === 'activity_logs') return $this->activity_logs;
        if ($base === 'task_submissions') return $this->task_submissions;

        return $this->tasks;
    }

    // Entity Lookups
    public function getTaskById($id) {
        foreach ($this->tasks as $t) {
            if ((int)$t['task_id'] === (int)$id) return $t;
        }
        return null;
    }

    public function getUserByEmail($email) {
        foreach ($this->users as $u) {
            if (strtolower($u['email']) === strtolower($email)) return $u;
        }
        return null;
    }

    public function getUserById($id) {
        foreach ($this->users as $u) {
            if ((int)$u['user_id'] === (int)$id) return $u;
        }
        return null;
    }

    public function getProfileByUserId($userId) {
        foreach ($this->profiles as $p) {
            if ((int)$p['user_id'] === (int)$userId) return $p;
        }
        return null;
    }

    public function getCategoryById($id) {
        foreach ($this->categories as $c) {
            if ((int)$c['category_id'] === (int)$id) return $c;
        }
        return null;
    }

    public function getSkillById($id) {
        foreach ($this->skills as $s) {
            if ((int)$s['skill_id'] === (int)$id) return $s;
        }
        return null;
    }

    public function getReviewById($id) {
        foreach ($this->reviews as $r) {
            if ((int)$r['review_id'] === (int)$id) return $r;
        }
        return null;
    }

    public function getApplicationById($id) {
        foreach ($this->applications as $a) {
            if ((int)$a['application_id'] === (int)$id) return $a;
        }
        return null;
    }

    // MUTATION METHODS
    public function deleteTask($id) {
        $id = (int)$id;
        $this->tasks = array_values(array_filter($this->tasks, fn($t) => (int)$t['task_id'] !== $id));
        $this->applications = array_values(array_filter($this->applications, fn($a) => (int)$a['task_id'] !== $id));
        $this->saveState();
        return true;
    }

    public function updateTaskStatus($id, $status) {
        $id = (int)$id;
        foreach ($this->tasks as &$t) {
            if ((int)$t['task_id'] === $id) {
                $t['status'] = strtoupper($status);
                break;
            }
        }
        $this->saveState();
        return true;
    }

    public function updateTask($id, $params) {
        $id = (int)$id;
        foreach ($this->tasks as &$t) {
            if ((int)$t['task_id'] === $id) {
                if (isset($params[':title'])) $t['title'] = $params[':title'];
                if (isset($params[':description'])) $t['description'] = $params[':description'];
                if (isset($params[':budget'])) $t['budget'] = (float)$params[':budget'];
                if (isset($params[':deadline'])) $t['deadline'] = $params[':deadline'];
                if (isset($params[':category_id'])) {
                    $t['category_id'] = (int)$params[':category_id'];
                    $cat = $this->getCategoryById($t['category_id']);
                    if ($cat) $t['category_name'] = $cat['category_name'];
                }
                break;
            }
        }
        $this->saveState();
        return true;
    }

    public function insertTask($data) {
        $newId = count($this->tasks) + 1;
        $catId = (int)($data[':category_id'] ?? 1);
        $cat = $this->getCategoryById($catId);
        $task = [
            'task_id' => $newId,
            'poster_id' => (int)($data[':poster_id'] ?? current_user_id() ?? 2),
            'category_id' => $catId,
            'title' => $data[':title'] ?? 'New Task Listing',
            'description' => $data[':description'] ?? '',
            'budget' => (float)($data[':budget'] ?? 800.00),
            'deadline' => $data[':deadline'] ?? date('Y-m-d', strtotime('+3 days')),
            'status' => 'OPEN',
            'created_at' => date('Y-m-d H:i:s'),
            'poster_name' => $_SESSION['full_name'] ?? 'Rafi Ahmed',
            'poster_email' => 'rafi@student.test',
            'poster_department' => 'Computer Science & Engineering',
            'category_name' => $cat ? $cat['category_name'] : 'General',
            'app_count' => 0,
            'application_count' => 0,
            'total_applicants' => 0,
            'pending_applicants' => 0,
            'skills_list' => ''
        ];
        array_unshift($this->tasks, $task);
        $this->saveState();
        return $newId;
    }

    public function updateUserStatus($id, $status) {
        $id = (int)$id;
        foreach ($this->users as &$u) {
            if ((int)$u['user_id'] === $id) {
                $u['account_status'] = strtoupper($status);
                break;
            }
        }
        $this->saveState();
        return true;
    }

    public function updateUser($id, $params) {
        $id = (int)$id;
        foreach ($this->users as &$u) {
            if ((int)$u['user_id'] === $id) {
                if (isset($params[':full_name'])) {
                    $u['full_name'] = $params[':full_name'];
                }
                if (isset($params[':email'])) {
                    $u['email'] = $params[':email'];
                }
                if (isset($params[':role'])) {
                    $u['role'] = strtoupper($params[':role']);
                }
                if (isset($params[':password_hash'])) {
                    $u['password_hash'] = $params[':password_hash'];
                }
                if (isset($params[':status'])) {
                    $u['account_status'] = strtoupper($params[':status']);
                }
                break;
            }
        }
        $this->saveState();
        return true;
    }

    public function insertUser($params) {
        $newId = count($this->users) + 1;
        $user = [
            'user_id' => $newId,
            'full_name' => $params[':full_name'] ?? 'New User',
            'email' => $params[':email'] ?? 'user' . $newId . '@campustask.test',
            'password_hash' => $params[':password_hash'] ?? password_hash('Student@123', PASSWORD_BCRYPT),
            'role' => strtoupper($params[':role'] ?? 'STUDENT'),
            'account_status' => strtoupper($params[':account_status'] ?? 'ACTIVE'),
            'created_at' => date('Y-m-d H:i:s'),
            'task_count' => 0,
            'application_count' => 0
        ];
        $this->users[] = $user;
        $this->lastInsertedId = $newId;
        $this->saveState();
        return $newId;
    }

    public function insertActivityLog($adminId, $adminName, $action, $targetType, $targetId, $details) {
        $newId = count($this->activity_logs) + 1;
        array_unshift($this->activity_logs, [
            'id' => $newId,
            'admin_id' => (int)$adminId,
            'admin_name' => $adminName,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId ? (int)$targetId : null,
            'details' => $details,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        $this->saveState();
        return $newId;
    }

    public function updateProfile($userId, $params) {
        $userId = (int)$userId;
        $found = false;
        foreach ($this->profiles as &$p) {
            if ((int)$p['user_id'] === $userId) {
                if (isset($params[':student_id']) || isset($params[':sid'])) {
                    $p['student_id'] = $params[':student_id'] ?? $params[':sid'] ?? '';
                }
                if (isset($params[':department']) || isset($params[':dept'])) {
                    $p['department'] = $params[':department'] ?? $params[':dept'] ?? '';
                }
                if (isset($params[':academic_level']) || isset($params[':level'])) {
                    $p['academic_level'] = $params[':academic_level'] ?? $params[':level'] ?? 'Undergraduate';
                }
                if (isset($params[':university_name']) || isset($params[':uni'])) {
                    $p['university_name'] = $params[':university_name'] ?? $params[':uni'] ?? '';
                }
                if (isset($params[':academic_year']) || isset($params[':year'])) {
                    $p['academic_year'] = $params[':academic_year'] ?? $params[':year'] ?? '';
                }
                if (isset($params[':bio'])) {
                    $p['bio'] = $params[':bio'] ?? '';
                }
                if (array_key_exists(':profile_image', $params) || array_key_exists(':img', $params)) {
                    $p['profile_image'] = $params[':profile_image'] ?? $params[':img'] ?? '';
                }
                if (isset($params[':skills'])) {
                    $p['skills'] = $params[':skills'] ?? '';
                }
                $found = true;
                break;
            }
        }
        if (!$found) {
            $this->insertProfile(array_merge($params, [':user_id' => $userId]));
        } else {
            $this->saveState();
        }
        return true;
    }

    public function insertProfile($params) {
        $userId = (int)($params[':user_id'] ?? 0);
        $newId = count($this->profiles) + 1;
        $this->profiles[] = [
            'profile_id' => $newId,
            'user_id' => $userId,
            'student_id' => $params[':student_id'] ?? '',
            'department' => $params[':department'] ?? '',
            'academic_level' => $params[':academic_level'] ?? $params[':level'] ?? 'Undergraduate',
            'university_name' => $params[':university_name'] ?? 'Ahsanullah University of Science and Technology',
            'academic_year' => $params[':academic_year'] ?? '3rd Year / 1st Semester',
            'bio' => $params[':bio'] ?? '',
            'profile_image' => $params[':profile_image'] ?? '',
            'skills' => $params[':skills'] ?? '',
            'created_at' => date('Y-m-d H:i:s')
        ];
        $this->saveState();
        return $newId;
    }

    public function getStudentSkills($userId) {
        $skills = [];
        foreach ($this->student_skills as $s) {
            if ((int)$s['user_id'] === (int)$userId) {
                $skills[] = $s['skill_name'];
            }
        }
        return $skills;
    }

    public function deleteStudentSkills($userId) {
        $userId = (int)$userId;
        $this->student_skills = array_values(array_filter($this->student_skills, fn($s) => (int)$s['user_id'] !== $userId));
        $this->saveState();
        return true;
    }

    public function insertStudentSkill($userId, $skillName) {
        $userId = (int)$userId;
        $skillName = trim($skillName);
        if ($skillName === '') return false;
        foreach ($this->student_skills as $s) {
            if ((int)$s['user_id'] === $userId && strcasecmp($s['skill_name'], $skillName) === 0) {
                return true;
            }
        }
        $newId = count($this->student_skills) + 1;
        $this->student_skills[] = [
            'id' => $newId,
            'user_id' => $userId,
            'skill_name' => $skillName,
            'created_at' => date('Y-m-d H:i:s')
        ];
        $this->saveState();
        return true;
    }

    public function deleteCategory($id) {
        $id = (int)$id;
        $this->categories = array_values(array_filter($this->categories, fn($c) => (int)$c['category_id'] !== $id));
        $this->saveState();
        return true;
    }

    public function updateCategory($id, $name, $desc = '') {
        $id = (int)$id;
        foreach ($this->categories as &$c) {
            if ((int)$c['category_id'] === $id) {
                if ($name) $c['category_name'] = $name;
                if ($desc !== null) $c['description'] = $desc;
                break;
            }
        }
        $this->saveState();
        return true;
    }

    public function insertCategory($name, $desc = '') {
        $newId = count($this->categories) + 1;
        $this->categories[] = [
            'category_id' => $newId,
            'category_name' => $name,
            'description' => $desc,
            'task_count' => 0,
            'total_budget' => 0.00
        ];
        $this->saveState();
        return $newId;
    }

    public function deleteSkill($id) {
        $id = (int)$id;
        $this->skills = array_values(array_filter($this->skills, fn($s) => (int)$s['skill_id'] !== $id));
        $this->saveState();
        return true;
    }

    public function updateSkill($id, $name, $desc = '') {
        $id = (int)$id;
        foreach ($this->skills as &$s) {
            if ((int)$s['skill_id'] === $id) {
                if ($name) $s['skill_name'] = $name;
                if ($desc !== null) $s['description'] = $desc;
                break;
            }
        }
        $this->saveState();
        return true;
    }

    public function insertSkill($name, $desc = '') {
        $newId = count($this->skills) + 1;
        $this->skills[] = [
            'skill_id' => $newId,
            'skill_name' => $name,
            'description' => $desc,
            'task_count' => 0,
            'created_at' => date('Y-m-d H:i:s')
        ];
        $this->saveState();
        return $newId;
    }

    public function deleteReview($id) {
        $id = (int)$id;
        $this->reviews = array_values(array_filter($this->reviews, fn($r) => (int)$r['review_id'] !== $id));
        $this->saveState();
        return true;
    }

    public function updateApplicationStatus($id, $status) {
        $id = (int)$id;
        foreach ($this->applications as &$a) {
            if ((int)$a['application_id'] === $id) {
                $a['status'] = strtoupper($status);
                $a['app_status'] = strtoupper($status);
                break;
            }
        }
        $this->saveState();
        return true;
    }

    public function insertApplication($data) {
        $newId = count($this->applications) + 1;
        $taskId = (int)($data[':task_id'] ?? 1);
        $task = $this->getTaskById($taskId);
        $app = [
            'application_id' => $newId,
            'task_id' => $taskId,
            'applicant_id' => (int)($data[':applicant_id'] ?? current_user_id() ?? 2),
            'applicant_user_id' => (int)($data[':applicant_id'] ?? current_user_id() ?? 2),
            'proposed_budget' => (float)($data[':proposed_budget'] ?? 500.00),
            'status' => 'PENDING',
            'app_status' => 'PENDING',
            'cover_letter' => $data[':proposal'] ?? $data[':cover_letter'] ?? '',
            'proposal' => $data[':proposal'] ?? $data[':cover_letter'] ?? '',
            'applied_at' => date('Y-m-d H:i:s'),
            'title' => $task ? $task['title'] : 'Task Listing',
            'task_title' => $task ? $task['title'] : 'Task Listing',
            'deadline' => $task ? $task['deadline'] : date('Y-m-d', strtotime('+3 days')),
            'task_status' => $task ? $task['status'] : 'OPEN',
            'poster_name' => $task ? $task['poster_name'] : 'Student',
            'applicant_name' => $_SESSION['full_name'] ?? 'Rafi Ahmed',
            'applicant_email' => 'rafi@student.test',
            'student_id' => '220104000',
            'department' => 'Computer Science & Engineering',
            'bio' => 'Passionate CSE student'
        ];
        array_unshift($this->applications, $app);
        if ($task) {
            foreach ($this->tasks as &$t) {
                if ((int)$t['task_id'] === $taskId) {
                    $t['app_count'] = ((int)($t['app_count'] ?? 0)) + 1;
                    $t['application_count'] = ((int)($t['application_count'] ?? 0)) + 1;
                    $t['total_applicants'] = ((int)($t['total_applicants'] ?? 0)) + 1;
                }
            }
        }
        $this->saveState();
        return $newId;
    }

    public function insertTaskSubmission($data) {
        $newId = count($this->task_submissions) + 1;
        $taskId = (int)($data[':task_id'] ?? 1);
        $studentId = (int)($data[':student_id'] ?? current_user_id() ?? 2);
        $submission = [
            'submission_id' => $newId,
            'task_id' => $taskId,
            'student_id' => $studentId,
            'submission_notes' => $data[':notes'] ?? $data[':submission_notes'] ?? '',
            'attachment_file' => $data[':file'] ?? $data[':attachment_file'] ?? null,
            'external_link' => $data[':link'] ?? $data[':external_link'] ?? null,
            'status' => 'SUBMITTED',
            'review_notes' => null,
            'submitted_at' => date('Y-m-d H:i:s'),
            'reviewed_at' => null
        ];
        $this->task_submissions[] = $submission;
        $this->lastInsertedId = $newId;
        $this->saveState();
        return $newId;
    }
}

class SafePDOStatement {
    private $data;
    private $sql;
    private $pdo;
    private $pointer = 0;

    public function __construct($data, $sql = '', $pdo = null) {
        $this->data = is_array($data) ? $data : [$data];
        $this->sql = $sql;
        $this->pdo = $pdo;
    }

    public function execute($params = []) {
        $sql_lower = trim(strtolower($this->sql));
        $base = $this->pdo ? $this->pdo->getBaseTable($this->sql) : '';

        // 1. MUTATION QUERIES (UPDATE, DELETE, INSERT)
        if ($this->pdo) {
            // Task cancellation or status update
            if (str_starts_with($sql_lower, 'update tasks')) {
                $taskId = (int)($params[':id'] ?? $params[':task_id'] ?? 0);
                if (str_contains($sql_lower, 'status = "cancelled"') || str_contains($sql_lower, "status = 'cancelled'")) {
                    $this->pdo->updateTaskStatus($taskId, 'CANCELLED');
                } elseif (str_contains($sql_lower, 'status = "open"') || str_contains($sql_lower, "status = 'open'")) {
                    $this->pdo->updateTaskStatus($taskId, 'OPEN');
                } elseif (isset($params[':status'])) {
                    $this->pdo->updateTaskStatus($taskId, $params[':status']);
                }
                if (isset($params[':title'])) {
                    $this->pdo->updateTask($taskId, $params);
                }
                return true;
            }

            // Task deletion
            if (str_starts_with($sql_lower, 'delete from tasks')) {
                $taskId = (int)($params[':id'] ?? $params[':task_id'] ?? 0);
                if ($taskId > 0) {
                    $this->pdo->deleteTask($taskId);
                }
                return true;
            }

            // Task insertion
            if (str_starts_with($sql_lower, 'insert into tasks')) {
                $this->pdo->insertTask($params);
                return true;
            }

            // User insertion
            if (str_starts_with($sql_lower, 'insert into users')) {
                $this->pdo->insertUser($params);
                return true;
            }

            // Admin activity logs insertion
            if (str_starts_with($sql_lower, 'insert into admin_activity_logs')) {
                $adminId = $params[':admin_id'] ?? 1;
                $adminName = $params[':admin_name'] ?? 'System Administrator';
                $action = $params[':action'] ?? 'ACTION';
                $targetType = $params[':target_type'] ?? 'SYSTEM';
                $targetId = $params[':target_id'] ?? null;
                $details = $params[':details'] ?? '';
                $this->pdo->insertActivityLog($adminId, $adminName, $action, $targetType, $targetId, $details);
                return true;
            }

            // User status toggle or profile update
            if (str_starts_with($sql_lower, 'update users')) {
                $userId = (int)($params[':id'] ?? $params[':user_id'] ?? 0);
                if ($userId > 0) {
                    if (isset($params[':full_name'])) {
                        $this->pdo->updateUser($userId, $params);
                    } else {
                        $status = $params[':status'] ?? (str_contains($sql_lower, "'deactivated'") ? 'DEACTIVATED' : 'ACTIVE');
                        $this->pdo->updateUserStatus($userId, $status);
                    }
                }
                return true;
            }

            // Profile update
            if (str_starts_with($sql_lower, 'update profiles')) {
                $userId = (int)($params[':user_id'] ?? $params[':id'] ?? 0);
                if ($userId > 0) {
                    $this->pdo->updateProfile($userId, $params);
                }
                return true;
            }

            // Profile insertion
            if (str_starts_with($sql_lower, 'insert into profiles')) {
                $this->pdo->insertProfile($params);
                return true;
            }

            // Student skills deletion
            if (str_starts_with($sql_lower, 'delete from student_skills')) {
                $userId = (int)($params[':user_id'] ?? $params[':id'] ?? 0);
                if ($userId > 0) $this->pdo->deleteStudentSkills($userId);
                return true;
            }

            // Student skills insertion
            if (str_starts_with($sql_lower, 'insert into student_skills')) {
                $userId = (int)($params[':user_id'] ?? 0);
                $skillName = $params[':skill_name'] ?? '';
                if ($userId > 0 && $skillName !== '') $this->pdo->insertStudentSkill($userId, $skillName);
                return true;
            }

            // Category CRUD
            if (str_starts_with($sql_lower, 'delete from categories')) {
                $catId = (int)($params[':id'] ?? $params[':category_id'] ?? 0);
                if ($catId > 0) $this->pdo->deleteCategory($catId);
                return true;
            }
            if (str_starts_with($sql_lower, 'update categories')) {
                $catId = (int)($params[':id'] ?? $params[':category_id'] ?? 0);
                if ($catId > 0) $this->pdo->updateCategory($catId, $params[':name'] ?? '', $params[':desc'] ?? '');
                return true;
            }
            if (str_starts_with($sql_lower, 'insert into categories')) {
                $this->pdo->insertCategory($params[':name'] ?? '', $params[':desc'] ?? '');
                return true;
            }

            // Skill CRUD
            if (str_starts_with($sql_lower, 'delete from skills')) {
                $skillId = (int)($params[':id'] ?? $params[':skill_id'] ?? 0);
                if ($skillId > 0) $this->pdo->deleteSkill($skillId);
                return true;
            }
            if (str_starts_with($sql_lower, 'update skills')) {
                $skillId = (int)($params[':id'] ?? $params[':skill_id'] ?? 0);
                if ($skillId > 0) $this->pdo->updateSkill($skillId, $params[':name'] ?? '', $params[':desc'] ?? '');
                return true;
            }
            if (str_starts_with($sql_lower, 'insert into skills')) {
                $this->pdo->insertSkill($params[':name'] ?? '', $params[':desc'] ?? '');
                return true;
            }

            // Review Deletion
            if (str_starts_with($sql_lower, 'delete from reviews')) {
                $revId = (int)($params[':id'] ?? $params[':review_id'] ?? 0);
                if ($revId > 0) $this->pdo->deleteReview($revId);
                return true;
            }

            // Application Status / Withdrawal
            if (str_starts_with($sql_lower, 'update applications')) {
                $appId = (int)($params[':id'] ?? $params[':application_id'] ?? 0);
                if (str_contains($sql_lower, "'withdrawn'") || str_contains($sql_lower, '"withdrawn"')) {
                    $this->pdo->updateApplicationStatus($appId, 'WITHDRAWN');
                } elseif (str_contains($sql_lower, "'accepted'") || str_contains($sql_lower, '"accepted"')) {
                    $this->pdo->updateApplicationStatus($appId, 'ACCEPTED');
                } elseif (str_contains($sql_lower, "'rejected'") || str_contains($sql_lower, '"rejected"')) {
                    $this->pdo->updateApplicationStatus($appId, 'REJECTED');
                } elseif (isset($params[':status'])) {
                    $this->pdo->updateApplicationStatus($appId, $params[':status']);
                }
                return true;
            }

            // Application insertion
            if (str_starts_with($sql_lower, 'insert into applications')) {
                $this->pdo->insertApplication($params);
                return true;
            }

            // Task submission insertion
            if (str_starts_with($sql_lower, 'insert into task_submissions')) {
                $this->pdo->insertTaskSubmission($params);
                return true;
            }

            // Task submission update
            if (str_starts_with($sql_lower, 'update task_submissions')) {
                $status = $params[':status'] ?? (str_contains($sql_lower, "'approved'") || str_contains($sql_lower, '"approved"') ? 'APPROVED' : (str_contains($sql_lower, "'revision_requested'") ? 'REVISION_REQUESTED' : 'SUBMITTED'));
                $subId = (int)($params[':sub_id'] ?? $params[':submission_id'] ?? $params[':id'] ?? 0);
                $taskId = (int)($params[':task_id'] ?? 0);
                foreach ($this->pdo->task_submissions as &$sub) {
                    if (($subId > 0 && (int)$sub['submission_id'] === $subId) || ($taskId > 0 && (int)$sub['task_id'] === $taskId)) {
                        $sub['status'] = $status;
                        if (isset($params[':notes'])) $sub['review_notes'] = $params[':notes'];
                        $sub['reviewed_at'] = date('Y-m-d H:i:s');
                        break;
                    }
                }
                $this->pdo->saveState();
                return true;
            }
        }

        // 2. QUERY PARAMETER FILTERING (SELECT)
        if (!empty($params[':email']) && $this->pdo) {
            $user = $this->pdo->getUserByEmail($params[':email']);
            $this->data = $user ? [$user] : [];
        }
        $idParam = $params[':id'] ?? $params[':task_id'] ?? $params[':user_id'] ?? $params[':category_id'] ?? $params[':skill_id'] ?? $params[':review_id'] ?? $params[':application_id'] ?? null;
        if ($idParam === null && preg_match('/\b(task_id|user_id|category_id|skill_id|review_id|application_id|id)\s*=\s*(\d+)/i', $this->sql, $m)) {
            $idParam = (int)$m[2];
        }

        if (!empty($params[':email']) && $this->pdo) {
            $user = $this->pdo->getUserByEmail($params[':email']);
            $this->data = $user ? [$user] : [];
        }
        elseif ($idParam !== null && $this->pdo) {
            $id = (int)$idParam;
            if ($base === 'users') {
                $item = $this->pdo->getUserById($id);
                $this->data = $item ? [$item] : [];
            } elseif ($base === 'categories') {
                $item = $this->pdo->getCategoryById($id);
                $this->data = $item ? [$item] : [];
            } elseif ($base === 'skills') {
                $item = $this->pdo->getSkillById($id);
                $this->data = $item ? [$item] : [];
            } elseif ($base === 'tasks') {
                if (str_contains($sql_lower, 'poster_id')) {
                    $this->data = array_values(array_filter($this->pdo->tasks, fn($t) => (int)$t['poster_id'] === $id));
                } else {
                    $item = $this->pdo->getTaskById($id);
                    $this->data = $item ? [$item] : [];
                }
            } elseif ($base === 'reviews') {
                if (str_contains($sql_lower, 'task_id')) {
                    $this->data = array_values(array_filter($this->pdo->reviews, fn($r) => (int)$r['task_id'] === $id));
                } else {
                    $item = $this->pdo->getReviewById($id);
                    $this->data = $item ? [$item] : [];
                }
            } elseif ($base === 'applications') {
                if (str_contains($sql_lower, 'applicant_id')) {
                    $this->data = array_values(array_filter($this->pdo->applications, fn($a) => (int)($a['applicant_id'] ?? 0) === $id));
                } elseif (str_contains($sql_lower, 'task_id')) {
                    $this->data = array_values(array_filter($this->pdo->applications, fn($a) => (int)$a['task_id'] === $id));
                } else {
                    $item = $this->pdo->getApplicationById($id);
                    $this->data = $item ? [$item] : [];
                }
            } elseif ($base === 'profiles') {
                $item = $this->pdo->getProfileByUserId($id);
                $this->data = $item ? [$item] : [];
            } elseif ($base === 'student_skills') {
                $this->data = array_values(array_filter($this->pdo->student_skills, fn($s) => (int)$s['user_id'] === $id));
            } elseif ($base === 'task_submissions') {
                if (str_contains($sql_lower, 'task_id')) {
                    $this->data = array_values(array_filter($this->pdo->task_submissions, fn($s) => (int)$s['task_id'] === $id));
                } else {
                    $this->data = array_values(array_filter($this->pdo->task_submissions, fn($s) => (int)$s['submission_id'] === $id));
                }
            }
        }
        elseif (!empty($params[':name']) && $base === 'categories' && $this->pdo) {
            $matched = null;
            foreach ($this->pdo->categories as $c) {
                if (strtolower($c['category_name']) === strtolower($params[':name'])) {
                    $matched = $c;
                    break;
                }
            }
            $this->data = $matched ? [$matched] : [];
        }
        elseif (!empty($params[':name']) && $base === 'skills' && $this->pdo) {
            $matched = null;
            foreach ($this->pdo->skills as $s) {
                if (strtolower($s['skill_name']) === strtolower($params[':name'])) {
                    $matched = $s;
                    break;
                }
            }
            $this->data = $matched ? [$matched] : [];
        }

        // Apply filters on users if applicable
        if ($base === 'users') {
            if (!empty($params[':role'])) {
                $r = strtoupper($params[':role']);
                $this->data = array_values(array_filter($this->data, fn($u) => strtoupper($u['role']) === $r));
            }
            if (!empty($params[':status'])) {
                $st = strtoupper($params[':status']);
                $this->data = array_values(array_filter($this->data, fn($u) => strtoupper($u['account_status']) === $st));
            }
            if (!empty($params[':search'])) {
                $q = trim(str_replace('%', '', strtolower($params[':search'])));
                $this->data = array_values(array_filter($this->data, fn($u) => str_contains(strtolower($u['full_name']), $q) || str_contains(strtolower($u['email']), $q)));
            }
        }

        $this->pointer = 0;
        return true;
    }

    public function fetch($fetch_style = null) {
        if ($this->pointer < count($this->data)) {
            $row = $this->data[$this->pointer];
            $this->pointer++;
            if (!is_array($row)) {
                return ['result' => $row];
            }
            return $this->normalizeRow($row);
        }
        return false;
    }

    public function fetchAll($fetch_style = null) {
        if (!is_array($this->data)) return [];
        return array_map([$this, 'normalizeRow'], $this->data);
    }

    private function normalizeRow($row) {
        if (!is_array($row)) return $row;
        $base = $this->pdo ? $this->pdo->getBaseTable($this->sql) : '';
        if ($base === 'users') {
            $row['user_id'] = $row['user_id'] ?? 0;
            $row['full_name'] = $row['full_name'] ?? 'User';
            $row['email'] = $row['email'] ?? '';
            $row['role'] = $row['role'] ?? 'STUDENT';
            $row['account_status'] = $row['account_status'] ?? 'ACTIVE';
            $row['created_at'] = $row['created_at'] ?? date('Y-m-d H:i:s');
            $row['task_count'] = $row['task_count'] ?? 0;
            $row['application_count'] = $row['application_count'] ?? 0;
        } elseif ($base === 'skills') {
            $row['skill_id'] = $row['skill_id'] ?? 0;
            $row['skill_name'] = $row['skill_name'] ?? 'Skill';
            $row['description'] = $row['description'] ?? '';
            $row['task_count'] = $row['task_count'] ?? 0;
            $row['created_at'] = $row['created_at'] ?? date('Y-m-d H:i:s');
        } elseif ($base === 'categories') {
            $row['category_id'] = $row['category_id'] ?? 0;
            $row['category_name'] = $row['category_name'] ?? 'Category';
            $row['description'] = $row['description'] ?? '';
            $row['task_count'] = $row['task_count'] ?? 0;
            $row['total_budget'] = $row['total_budget'] ?? 0;
        } elseif ($base === 'tasks') {
            $row['task_id'] = $row['task_id'] ?? 0;
            $row['poster_id'] = $row['poster_id'] ?? 0;
            $row['category_id'] = $row['category_id'] ?? 0;
            $row['title'] = $row['title'] ?? 'Task';
            $row['description'] = $row['description'] ?? '';
            $row['budget'] = $row['budget'] ?? 0;
            $row['deadline'] = $row['deadline'] ?? date('Y-m-d H:i:s');
            $row['status'] = $row['status'] ?? 'OPEN';
            $row['poster_name'] = $row['poster_name'] ?? 'Poster';
            $row['category_name'] = $row['category_name'] ?? 'General';
            $row['app_count'] = $row['app_count'] ?? 0;
        } elseif ($base === 'applications') {
            $row['application_id'] = $row['application_id'] ?? 0;
            $row['task_id'] = $row['task_id'] ?? 0;
            $row['applicant_id'] = $row['applicant_id'] ?? 0;
            $row['proposal'] = $row['proposal'] ?? '';
            $row['proposed_budget'] = $row['proposed_budget'] ?? 0;
            $row['task_budget'] = $row['task_budget'] ?? $row['proposed_budget'] ?? 0;
            $row['status'] = $row['status'] ?? 'PENDING';
            $row['app_status'] = $row['app_status'] ?? $row['status'] ?? 'PENDING';
            $row['applied_at'] = $row['applied_at'] ?? date('Y-m-d H:i:s');
            $row['task_title'] = $row['task_title'] ?? $row['title'] ?? 'Task';
            $row['poster_name'] = $row['poster_name'] ?? 'Poster';
            $row['poster_email'] = $row['poster_email'] ?? '';
            $row['applicant_name'] = $row['applicant_name'] ?? 'Applicant';
            $row['applicant_email'] = $row['applicant_email'] ?? '';
        } elseif ($base === 'reviews') {
            $row['review_id'] = $row['review_id'] ?? 0;
            $row['task_id'] = $row['task_id'] ?? 0;
            $row['reviewer_id'] = $row['reviewer_id'] ?? 0;
            $row['reviewee_id'] = $row['reviewee_id'] ?? 0;
            $row['rating'] = $row['rating'] ?? 5;
            $row['comment'] = $row['comment'] ?? '';
            $row['created_at'] = $row['created_at'] ?? date('Y-m-d H:i:s');
            $row['reviewer_name'] = $row['reviewer_name'] ?? 'Student';
            $row['reviewer_email'] = $row['reviewer_email'] ?? '';
            $row['reviewee_name'] = $row['reviewee_name'] ?? 'Student';
            $row['reviewee_email'] = $row['reviewee_email'] ?? '';
            $row['task_title'] = $row['task_title'] ?? 'Task';
        }
        return $row;
    }

    public function fetchColumn($col = 0) {
        $sql_lower = strtolower($this->sql);
        if (str_contains($sql_lower, 'count(')) {
            return count($this->data);
        }

        if (str_contains($sql_lower, 'account_status')) {
            if (!empty($this->data)) {
                $first = reset($this->data);
                if (is_array($first) && isset($first['account_status'])) {
                    return $first['account_status'];
                }
            }
            return 'ACTIVE';
        }

        if (!empty($this->data)) {
            $first = reset($this->data);
            if (is_scalar($first)) return $first;
            if (is_array($first)) {
                $vals = array_values($first);
                return $vals[$col] ?? null;
            }
        }
        return 0;
    }

    public function rowCount() {
        return count($this->data);
    }

    public function closeCursor() {
        return true;
    }
}

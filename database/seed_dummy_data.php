<?php
/**
 * CampusTask - Realistic Dummy Test Data Seeder
 * Adds 8-10 student accounts, 12-15 tasks, proposals, and reviews.
 */

$dsn = "mysql:host=localhost;dbname=campustask;charset=utf8mb4";
$pdo = new PDO($dsn, 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);

echo "Connected to MySQL campustask.\n";

// 1. Ensure Student Accounts (8-10 accounts)
$default_hash = password_hash('Student@123', PASSWORD_BCRYPT);
$admin_hash   = password_hash('Admin@123', PASSWORD_BCRYPT);

// Update existing Admin password to ensure Admin@123 works
$pdo->prepare("UPDATE users SET password_hash = :hash WHERE user_id = 1 OR email = 'admin@campustask.test'")
    ->execute([':hash' => $admin_hash]);

$students = [
    [
        'email' => 'rafi@student.test',
        'full_name' => 'Rafi Ahmed',
        'student_id' => '220104001',
        'department' => 'Computer Science & Engineering',
        'university' => 'Ahsanullah University of Science and Technology',
        'academic_level' => 'Undergraduate',
        'academic_year' => '3rd Year / 1st Semester',
        'skills' => 'Python, PHP, MySQL, HTML & CSS, JavaScript',
        'bio' => 'Passionate CSE student specializing in full-stack web applications and algorithms.'
    ],
    [
        'email' => 'nusrat@student.test',
        'full_name' => 'Nusrat Jahan',
        'student_id' => '220104002',
        'department' => 'Software Engineering',
        'university' => 'Ahsanullah University of Science and Technology',
        'academic_level' => 'Undergraduate',
        'academic_year' => '3rd Year / 2nd Semester',
        'skills' => 'Graphic Design, Figma, UI/UX, PowerPoint, HTML & CSS',
        'bio' => 'UI/UX designer and frontend developer with an eye for clean academic slide decks.'
    ],
    [
        'email' => 'joynobakteryesmin.09@gmail.com',
        'full_name' => 'Joynob Akter Yesmin',
        'student_id' => '220104003',
        'department' => 'Electrical & Electronic Engineering',
        'university' => 'Ahsanullah University of Science and Technology',
        'academic_level' => 'Undergraduate',
        'academic_year' => '2nd Year / 2nd Semester',
        'skills' => 'Academic Writing, MATLAB, Data Analysis, Tutoring',
        'bio' => 'EEE student passionate about research writing, circuit design, and mathematics tutoring.'
    ],
    [
        'email' => 'tanvir.hasan@student.test',
        'full_name' => 'Tanvir Hasan',
        'student_id' => '220104004',
        'department' => 'Computer Science & Engineering',
        'university' => 'Ahsanullah University of Science and Technology',
        'academic_level' => 'Undergraduate',
        'academic_year' => '4th Year / 1st Semester',
        'skills' => 'Python, Machine Learning, Data Analysis, SQL',
        'bio' => 'Final year CSE student focusing on data science, pandas, and statistical modeling.'
    ],
    [
        'email' => 'sadia.rahman@student.test',
        'full_name' => 'Sadia Rahman',
        'student_id' => '220104005',
        'department' => 'Civil Engineering',
        'university' => 'Ahsanullah University of Science and Technology',
        'academic_level' => 'Undergraduate',
        'academic_year' => '3rd Year / 1st Semester',
        'skills' => 'AutoCAD, Academic Writing, PowerPoint, Tutoring',
        'bio' => 'Civil engineering student experienced with CAD schematics and technical project reports.'
    ],
    [
        'email' => 'fahim.m@student.test',
        'full_name' => 'Fahim Muntashir',
        'student_id' => '220104006',
        'department' => 'Business Administration (BBA)',
        'university' => 'Ahsanullah University of Science and Technology',
        'academic_level' => 'Undergraduate',
        'academic_year' => '2nd Year / 1st Semester',
        'skills' => 'PowerPoint, Content Writing, Excel, Video Editing',
        'bio' => 'BBA student with expertise in pitch deck presentations, market research, and financial reports.'
    ],
    [
        'email' => 'anika.tabassum@student.test',
        'full_name' => 'Anika Tabassum',
        'student_id' => '220104007',
        'department' => 'Architecture',
        'university' => 'Ahsanullah University of Science and Technology',
        'academic_level' => 'Undergraduate',
        'academic_year' => '4th Year / 2nd Semester',
        'skills' => 'Graphic Design, Photoshop, Illustrator, 3D Modeling',
        'bio' => 'Creative architecture student proficient in digital illustration and event branding.'
    ],
    [
        'email' => 'mahmudul.karim@student.test',
        'full_name' => 'Mahmudul Karim',
        'student_id' => '220104008',
        'department' => 'Mathematics',
        'university' => 'Ahsanullah University of Science and Technology',
        'academic_level' => 'Postgraduate (Master\'s)',
        'academic_year' => '1st Year / 2nd Semester',
        'skills' => 'Calculus, Linear Algebra, Tutoring, LaTeX',
        'bio' => 'Graduate student offering academic mentoring in university calculus and discrete mathematics.'
    ],
    [
        'email' => 'mehnaz.parveen@student.test',
        'full_name' => 'Mehnaz Parveen',
        'student_id' => '220104009',
        'department' => 'Software Engineering',
        'university' => 'Ahsanullah University of Science and Technology',
        'academic_level' => 'Undergraduate',
        'academic_year' => '3rd Year / 1st Semester',
        'skills' => 'JavaScript, React, Web Development, PHP',
        'bio' => 'Full-stack enthusiast who loves building responsive web apps and debugging code.'
    ],
    [
        'email' => 'zubair.mamun@student.test',
        'full_name' => 'Zubair Al Mamun',
        'student_id' => '220104010',
        'department' => 'English Literature',
        'university' => 'Ahsanullah University of Science and Technology',
        'academic_level' => 'Undergraduate',
        'academic_year' => '4th Year / 1st Semester',
        'skills' => 'Academic Writing, Proofreading, Thesis Editing, Translation',
        'bio' => 'Experienced academic proofreader and thesis editor specialized in APA/IEEE citation styles.'
    ]
];

$user_map = []; // email => user_id

foreach ($students as $st) {
    // Check if user exists
    $chk = $pdo->prepare("SELECT user_id FROM users WHERE email = :email LIMIT 1");
    $chk->execute([':email' => $st['email']]);
    $existing = $chk->fetch();

    if ($existing) {
        $uid = (int)$existing['user_id'];
        $pdo->prepare("UPDATE users SET full_name = :name, password_hash = :hash, role = 'STUDENT', account_status = 'ACTIVE' WHERE user_id = :id")
            ->execute([':name' => $st['full_name'], ':hash' => $default_hash, ':id' => $uid]);
    } else {
        $ins = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role, account_status, created_at) VALUES (:name, :email, :hash, 'STUDENT', 'ACTIVE', NOW())");
        $ins->execute([':name' => $st['full_name'], ':email' => $st['email'], ':hash' => $default_hash]);
        $uid = (int)$pdo->lastInsertId();
    }
    $user_map[$st['email']] = $uid;

    // Insert or update profile
    $prof_chk = $pdo->prepare("SELECT profile_id FROM profiles WHERE user_id = :uid LIMIT 1");
    $prof_chk->execute([':uid' => $uid]);
    $p_existing = $prof_chk->fetch();

    if ($p_existing) {
        $pdo->prepare("UPDATE profiles SET student_id = :sid, department = :dept, university_name = :uni, academic_level = :lvl, academic_year = :year, skills = :skills, bio = :bio WHERE user_id = :uid")
            ->execute([
                ':sid' => $st['student_id'],
                ':dept' => $st['department'],
                ':uni' => $st['university'],
                ':lvl' => $st['academic_level'],
                ':year' => $st['academic_year'],
                ':skills' => $st['skills'],
                ':bio' => $st['bio'],
                ':uid' => $uid
            ]);
    } else {
        $pdo->prepare("INSERT INTO profiles (user_id, student_id, department, university_name, academic_level, academic_year, skills, bio, created_at) VALUES (:uid, :sid, :dept, :uni, :lvl, :year, :skills, :bio, NOW())")
            ->execute([
                ':uid' => $uid,
                ':sid' => $st['student_id'],
                ':dept' => $st['department'],
                ':uni' => $st['university'],
                ':lvl' => $st['academic_level'],
                ':year' => $st['academic_year'],
                ':skills' => $st['skills'],
                ':bio' => $st['bio']
            ]);
    }
}

echo "Created/updated " . count($user_map) . " student accounts and profiles.\n";

// 2. Realistic Sample Tasks (14 tasks total: IDs 1..14)
$tasks_data = [
    [
        'task_id' => 7,
        'poster_email' => 'tanvir.hasan@student.test',
        'category_id' => 1, // Web Development
        'title' => 'Develop MySQL Database ERD and Relational Schema for Library System',
        'description' => 'Need an experienced DBMS student to design a normalized 3NF relational schema, entity relationship diagram (ERD), and write clean DDL table creation scripts with foreign keys.',
        'budget' => 1600.00,
        'deadline' => date('Y-m-d', strtotime('+8 days')),
        'status' => 'IN_PROGRESS'
    ],
    [
        'task_id' => 8,
        'poster_email' => 'sadia.rahman@student.test',
        'category_id' => 6, // Tutoring
        'title' => 'Tutoring Sessions for Differential Calculus Midterm Exam',
        'description' => 'Looking for an A+ peer tutor to explain Integration by Parts, L\'Hôpital\'s rule, and past midterm question banks over 3 one-hour revision sessions.',
        'budget' => 1200.00,
        'deadline' => date('Y-m-d', strtotime('-2 days')),
        'status' => 'COMPLETED'
    ],
    [
        'task_id' => 9,
        'poster_email' => 'nusrat@student.test',
        'category_id' => 7, // video Editor
        'title' => 'Create Animated Promo Video for CSE Tech Carnival 2026',
        'description' => 'Seeking a student video editor to compile club footage, motion titles, countdown animations, and upbeat background music into a 60-second teaser reel.',
        'budget' => 2200.00,
        'deadline' => date('Y-m-d', strtotime('+15 days')),
        'status' => 'OPEN'
    ],
    [
        'task_id' => 10,
        'poster_email' => 'joynobakteryesmin.09@gmail.com',
        'category_id' => 5, // Academic Writing
        'title' => 'Format IEEE Research Paper & Reference Citations in LaTeX',
        'description' => 'Convert an existing 8-page MS Word research manuscript into standard IEEE double-column LaTeX format with BibTeX citations and vector EPS graphs.',
        'budget' => 900.00,
        'deadline' => date('Y-m-d', strtotime('+6 days')),
        'status' => 'OPEN'
    ],
    [
        'task_id' => 11,
        'poster_email' => 'fahim.m@student.test',
        'category_id' => 1, // Web Development
        'title' => 'Build Interactive Course Registration UI with Bootstrap 5',
        'description' => 'Build a frontend prototype for a university course advisement system with search filter, course card selection, credit limit calculator, and responsive modal dialogues.',
        'budget' => 2500.00,
        'deadline' => date('Y-m-d', strtotime('+12 days')),
        'status' => 'IN_PROGRESS'
    ],
    [
        'task_id' => 12,
        'poster_email' => 'anika.tabassum@student.test',
        'category_id' => 5, // Academic Writing
        'title' => 'Statistical Data Analysis with Excel & SPSS for Survey Report',
        'description' => 'Perform descriptive statistics, chi-square tests, and cross-tabulations on a 250-respondent campus survey dataset with accompanying charts and summary write-up.',
        'budget' => 1400.00,
        'deadline' => date('Y-m-d', strtotime('+9 days')),
        'status' => 'OPEN'
    ],
    [
        'task_id' => 13,
        'poster_email' => 'mahmudul.karim@student.test',
        'category_id' => 2, // Graphic Design
        'title' => 'Design Club Mascot Logo and Social Media Vector Pack',
        'description' => 'Create an owl mascot illustration in flat vector style along with Facebook event banner, Instagram story templates, and club sticker cutouts.',
        'budget' => 1800.00,
        'deadline' => date('Y-m-d', strtotime('-5 days')),
        'status' => 'COMPLETED'
    ],
    [
        'task_id' => 14,
        'poster_email' => 'mehnaz.parveen@student.test',
        'category_id' => 6, // Tutoring
        'title' => 'Discrete Mathematics Peer Tutoring on Graph Theory & Induction',
        'description' => 'Need 2 review sessions covering mathematical induction proofs, Euler/Hamiltonian graphs, Dijkstra\'s algorithm, and recurrence relations for upcoming quiz.',
        'budget' => 1000.00,
        'deadline' => date('Y-m-d', strtotime('+14 days')),
        'status' => 'OPEN'
    ]
];

foreach ($tasks_data as $td) {
    $poster_id = $user_map[$td['poster_email']] ?? 2;
    $chk_task = $pdo->prepare("SELECT task_id FROM tasks WHERE task_id = :tid LIMIT 1");
    $chk_task->execute([':tid' => $td['task_id']]);
    
    if ($chk_task->fetch()) {
        $pdo->prepare("UPDATE tasks SET poster_id = :pid, category_id = :cid, title = :title, description = :desc, budget = :budget, deadline = :deadline, status = :status WHERE task_id = :tid")
            ->execute([
                ':pid' => $poster_id,
                ':cid' => $td['category_id'],
                ':title' => $td['title'],
                ':desc' => $td['description'],
                ':budget' => $td['budget'],
                ':deadline' => $td['deadline'],
                ':status' => $td['status'],
                ':tid' => $td['task_id']
            ]);
    } else {
        $pdo->prepare("INSERT INTO tasks (task_id, poster_id, category_id, title, description, budget, deadline, status, created_at) VALUES (:tid, :pid, :cid, :title, :desc, :budget, :deadline, :status, NOW())")
            ->execute([
                ':tid' => $td['task_id'],
                ':pid' => $poster_id,
                ':cid' => $td['category_id'],
                ':title' => $td['title'],
                ':desc' => $td['description'],
                ':budget' => $td['budget'],
                ':deadline' => $td['deadline'],
                ':status' => $td['status']
            ]);
    }
}

echo "Created/updated 8 new tasks (total 14 tasks in database).\n";

// 3. Proposals (Applications)
$proposals_data = [
    [
        'task_id' => 7,
        'applicant_email' => 'rafi@student.test',
        'proposal' => 'I have scored A+ in DBMS CSE 2291 and can build clean 3NF relational schemas with clear ERD documentation.',
        'proposed_budget' => 1600.00,
        'status' => 'ACCEPTED'
    ],
    [
        'task_id' => 7,
        'applicant_email' => 'mehnaz.parveen@student.test',
        'proposal' => 'I can assist with the database normalization and writing SQL stored procedures.',
        'proposed_budget' => 1500.00,
        'status' => 'REJECTED'
    ],
    [
        'task_id' => 8,
        'applicant_email' => 'mahmudul.karim@student.test',
        'proposal' => 'As a mathematics graduate student, I have tutored over 20 students in calculus and can provide step-by-step exam worksheets.',
        'proposed_budget' => 1200.00,
        'status' => 'ACCEPTED'
    ],
    [
        'task_id' => 9,
        'applicant_email' => 'fahim.m@student.test',
        'proposal' => 'Skilled in Premiere Pro and CapCut with experience making event promos and Instagram reels.',
        'proposed_budget' => 2000.00,
        'status' => 'PENDING'
    ],
    [
        'task_id' => 10,
        'applicant_email' => 'zubair.mamun@student.test',
        'proposal' => 'Extensive experience formatting journal papers to IEEE Transactions standards in LaTeX.',
        'proposed_budget' => 900.00,
        'status' => 'PENDING'
    ],
    [
        'task_id' => 11,
        'applicant_email' => 'nusrat@student.test',
        'proposal' => 'Expert in Bootstrap 5 and UI layouts. Will deliver mobile-friendly course selection cards with dynamic credit counter.',
        'proposed_budget' => 2500.00,
        'status' => 'ACCEPTED'
    ],
    [
        'task_id' => 11,
        'applicant_email' => 'rafi@student.test',
        'proposal' => 'Can build the course registration interface using vanilla JavaScript and Bootstrap 5 grid.',
        'proposed_budget' => 2300.00,
        'status' => 'PENDING'
    ],
    [
        'task_id' => 12,
        'applicant_email' => 'tanvir.hasan@student.test',
        'proposal' => 'Proficient with SPSS cross-tabulation and generating publication-ready charts and reports.',
        'proposed_budget' => 1350.00,
        'status' => 'PENDING'
    ],
    [
        'task_id' => 13,
        'applicant_email' => 'anika.tabassum@student.test',
        'proposal' => 'Experienced with vector mascot designs in Adobe Illustrator. Will provide high-res SVG and PNG packs.',
        'proposed_budget' => 1800.00,
        'status' => 'ACCEPTED'
    ],
    [
        'task_id' => 14,
        'applicant_email' => 'mahmudul.karim@student.test',
        'proposal' => 'I can explain graph theory proofs, tree traversals, and induction step-by-step with practical examples.',
        'proposed_budget' => 1000.00,
        'status' => 'PENDING'
    ]
];

foreach ($proposals_data as $prop) {
    $applicant_id = $user_map[$prop['applicant_email']] ?? 2;
    $chk_prop = $pdo->prepare("SELECT application_id FROM applications WHERE task_id = :tid AND applicant_id = :aid LIMIT 1");
    $chk_prop->execute([':tid' => $prop['task_id'], ':aid' => $applicant_id]);
    
    if (!$chk_prop->fetch()) {
        $pdo->prepare("INSERT INTO applications (task_id, applicant_id, proposal, proposed_budget, status, applied_at) VALUES (:tid, :aid, :proposal, :budget, :status, NOW())")
            ->execute([
                ':tid' => $prop['task_id'],
                ':aid' => $applicant_id,
                ':proposal' => $prop['proposal'],
                ':budget' => $prop['proposed_budget'],
                ':status' => $prop['status']
            ]);
    }
}

echo "Added realistic proposals.\n";

// 4. Peer Reviews
$reviews_data = [
    [
        'task_id' => 8,
        'reviewer_email' => 'sadia.rahman@student.test',
        'reviewee_email' => 'mahmudul.karim@student.test',
        'rating' => 5,
        'comment' => 'Mahmudul bhai explained calculus concepts so clearly! Scored high in the midterm thanks to his tutoring.'
    ],
    [
        'task_id' => 13,
        'reviewer_email' => 'mahmudul.karim@student.test',
        'reviewee_email' => 'anika.tabassum@student.test',
        'rating' => 5,
        'comment' => 'Stunning mascot illustration and very responsive to minor vector tweaks. Highly recommended designer!'
    ]
];

foreach ($reviews_data as $rev) {
    $reviewer_id = $user_map[$rev['reviewer_email']] ?? 1;
    $reviewee_id = $user_map[$rev['reviewee_email']] ?? 2;

    $chk_rev = $pdo->prepare("SELECT review_id FROM reviews WHERE task_id = :tid AND reviewer_id = :rid LIMIT 1");
    $chk_rev->execute([':tid' => $rev['task_id'], ':rid' => $reviewer_id]);

    if (!$chk_rev->fetch()) {
        $pdo->prepare("INSERT INTO reviews (task_id, reviewer_id, reviewee_id, rating, comment, created_at) VALUES (:tid, :rid, :reeid, :rating, :comment, NOW())")
            ->execute([
                ':tid' => $rev['task_id'],
                ':rid' => $reviewer_id,
                ':reeid' => $reviewee_id,
                ':rating' => $rev['rating'],
                ':comment' => $rev['comment']
            ]);
    }
}

echo "Added reviews.\n";
echo "All dummy data successfully seeded into MySQL!\n";

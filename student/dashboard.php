<?php
/**
 * CampusTask - Student Workspace & Analytics Dashboard
 * 
 * Midnight Navy + Champagne Gold Theme
 * Executive Student Command Center:
 *  - Illuminated Student Profile Banner with Live Availability & Quick Actions
 *  - 5 High-Precision KPI Stat Cards with Iconography & Animated Count-Up
 *  - Full Management Deck: My Posted Tasks (with Edit & Delete!), Applications, & Active Contracts
 *  - Peer Review & Activity Timeline Feed
 */

$page_title = 'Student Dashboard';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Strict backend check: Student role required
require_student();

$student_id = current_user_id();

// Handle Direct In-Dashboard Actions (Delete Task / Withdraw Application)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';

    // Action 1: Delete Own Task
    if ($action === 'delete_task') {
        $task_id = (int)($_POST['task_id'] ?? 0);
        if ($task_id > 0) {
            // Check ownership and OPEN status
            $chk = $pdo->prepare('SELECT task_id, title, status, poster_id FROM tasks WHERE task_id = :id LIMIT 1');
            $chk->execute([':id' => $task_id]);
            $target = $chk->fetch();

            if ($target && (int)$target['poster_id'] === $student_id) {
                if (in_array(strtoupper($target['status']), ['OPEN', 'CANCELLED'], true)) {
                    $del_stmt = $pdo->prepare('DELETE FROM tasks WHERE task_id = :id AND poster_id = :poster_id');
                    $del_stmt->execute([':id' => $task_id, ':poster_id' => $student_id]);
                    set_flash('success', "Task #{$task_id} ('" . e($target['title']) . "') was deleted successfully.");
                } else {
                    set_flash('error', "Only tasks with OPEN or CANCELLED status can be deleted.");
                }
            } else {
                set_flash('error', "Unauthorized or task not found.");
            }
            redirect('student/dashboard.php');
        }
    }

    // Action 2: Withdraw Application
    elseif ($action === 'withdraw_app') {
        $app_id = (int)($_POST['application_id'] ?? 0);
        if ($app_id > 0) {
            $with_stmt = $pdo->prepare('UPDATE applications SET status = "WITHDRAWN" WHERE application_id = :id AND applicant_id = :applicant_id AND status = "PENDING"');
            $with_stmt->execute([':id' => $app_id, ':applicant_id' => $student_id]);
            set_flash('success', "Proposal #{$app_id} has been withdrawn successfully.");
            redirect('student/dashboard.php');
        }
    }
}

// 1. Live Aggregate Queries for Dashboard Stat Cards
$stmt = $pdo->prepare('SELECT COUNT(*) FROM tasks WHERE poster_id = :id');
$stmt->execute([':id' => $student_id]);
$posted_count = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM applications WHERE applicant_id = :id');
$stmt->execute([':id' => $student_id]);
$submitted_count = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM applications WHERE applicant_id = :id AND status = "ACCEPTED"');
$stmt->execute([':id' => $student_id]);
$accepted_count = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare('
    SELECT COUNT(DISTINCT t.task_id) 
    FROM tasks t
    LEFT JOIN applications a ON t.task_id = a.task_id AND a.status = "ACCEPTED"
    WHERE t.status = "COMPLETED" 
      AND (t.poster_id = :id OR a.applicant_id = :id2)
');
$stmt->execute([':id' => $student_id, ':id2' => $student_id]);
$completed_count = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM applications WHERE applicant_id = :id AND status = "PENDING"');
$stmt->execute([':id' => $student_id]);
$pending_apps_count = (int)$stmt->fetchColumn();

// Fetch student profile credentials for banner
$prof_stmt = $pdo->prepare('SELECT student_id, department, profile_image FROM profiles WHERE user_id = :id LIMIT 1');
$prof_stmt->execute([':id' => $student_id]);
$student_profile = $prof_stmt->fetch();
$student_dept = !empty($student_profile['department']) ? $student_profile['department'] : 'Computer Science & Engineering';
$student_sid = !empty($student_profile['student_id']) ? $student_profile['student_id'] : '220104000';
$student_img = $student_profile['profile_image'] ?? '';

// 2. Fetch "My Posted Tasks" (Client View)
$posted_tasks_stmt = $pdo->prepare('
    SELECT 
        t.task_id,
        t.title,
        t.budget,
        t.deadline,
        t.status,
        t.created_at,
        c.category_name,
        (SELECT COUNT(*) FROM applications a WHERE a.task_id = t.task_id) AS total_applicants,
        (SELECT COUNT(*) FROM applications a WHERE a.task_id = t.task_id AND a.status = "PENDING") AS pending_applicants,
        (SELECT u.full_name FROM applications a JOIN users u ON a.applicant_id = u.user_id WHERE a.task_id = t.task_id AND a.status = "ACCEPTED" LIMIT 1) AS accepted_student_name,
        (SELECT s.status FROM task_submissions s WHERE s.task_id = t.task_id ORDER BY s.submission_id DESC LIMIT 1) AS latest_submission_status
    FROM tasks t
    LEFT JOIN categories c ON t.category_id = c.category_id
    WHERE t.poster_id = :id
    ORDER BY t.task_id ASC
');
$posted_tasks_stmt->execute([':id' => $student_id]);
$my_posted_tasks = $posted_tasks_stmt->fetchAll();

// 3. Fetch "Assigned Work (As Freelancer)"
$assigned_tasks_stmt = $pdo->prepare('
    SELECT 
        t.task_id,
        t.title,
        t.budget,
        t.deadline,
        t.status AS task_status,
        poster.full_name AS poster_name,
        a.proposed_budget,
        a.applied_at,
        (SELECT s.status FROM task_submissions s WHERE s.task_id = t.task_id ORDER BY s.submission_id DESC LIMIT 1) AS submission_status
    FROM applications a
    JOIN tasks t ON a.task_id = t.task_id
    JOIN users poster ON t.poster_id = poster.user_id
    WHERE a.applicant_id = :id AND a.status = "ACCEPTED"
    ORDER BY t.task_id ASC
');
$assigned_tasks_stmt->execute([':id' => $student_id]);
$assigned_tasks = $assigned_tasks_stmt->fetchAll();

// 4. Fetch Submitted Applications (Freelancer View)
$recent_apps_stmt = $pdo->prepare('
    SELECT 
        a.application_id,
        a.task_id,
        a.proposed_budget,
        a.status AS app_status,
        a.applied_at,
        t.title AS task_title,
        t.status AS task_status,
        poster.full_name AS poster_name
    FROM applications a
    JOIN tasks t ON a.task_id = t.task_id
    JOIN users poster ON t.poster_id = poster.user_id
    WHERE a.applicant_id = :id
    ORDER BY a.application_id ASC
    LIMIT 6
');
$recent_apps_stmt->execute([':id' => $student_id]);
$recent_applications = $recent_apps_stmt->fetchAll();

// 5. Fetch Reviews Received
$reviews_received_stmt = $pdo->prepare('
    SELECT 
        r.review_id,
        r.rating,
        r.comment,
        r.created_at,
        reviewer.full_name AS reviewer_name,
        t.title AS task_title
    FROM reviews r
    JOIN users reviewer ON r.reviewer_id = reviewer.user_id
    JOIN tasks t ON r.task_id = t.task_id
    WHERE r.reviewee_id = :id
    ORDER BY r.review_id ASC
    LIMIT 3
');
$reviews_received_stmt->execute([':id' => $student_id]);
$recent_reviews = $reviews_received_stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<style>
/* Dashboard Wider Layout Container & Alignment Overrides */
.container.main-wrapper {
    max-width: 1360px !important;
    width: 100% !important;
}

html {
    scroll-behavior: smooth;
}

.dashboard-section {
    scroll-margin-top: 96px;
}

.student-dash-layout {
    display: grid;
    grid-template-columns: 224px minmax(0, 1fr);
    gap: 24px;
    align-items: start;
    margin-top: 15px;
    margin-bottom: 60px;
}

.dash-sidebar-sticky {
    position: sticky;
    top: 96px;
    background: var(--bg-deep);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: var(--r-card);
    padding: 20px 14px;
    box-shadow: 0 16px 36px rgba(0, 0, 0, 0.35);
    z-index: 10;
}

/* 5 Statistics Cards in Single Horizontal Row on Desktop */
.stat-cards-5-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 14px;
    margin-bottom: 26px;
    align-items: stretch;
}

.stat-cards-5-grid .ct-stat-card {
    min-height: 122px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 16px 18px;
    border-radius: 14px;
    box-shadow: 0 4px 14px rgba(0,0,0,0.08);
}

.stat-cards-5-grid .ct-stat-number {
    font-size: 1.85rem;
    font-weight: 800;
    line-height: 1.1;
    margin: 4px 0 2px 0;
}

.stat-cards-5-grid .ct-stat-label {
    font-size: 0.78rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--muted-dark);
}

/* Responsive Breakpoints */
@media (max-width: 1180px) {
    .stat-cards-5-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 992px) {
    .student-dash-layout {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    .dash-sidebar-sticky {
        position: static;
        width: 100%;
    }
    .dash-nav-list {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }
    .dash-nav-list li {
        flex: 1 1 auto;
    }
    .stat-cards-5-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 768px) {
    .stat-cards-5-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 460px) {
    .stat-cards-5-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<!-- Student Dashboard Grid Layout -->
<div class="student-dash-layout">
    <!-- Dark Deep Sidebar with Dashboard-Specific Shortcuts -->
    <aside class="dash-sidebar-sticky">
        <div style="padding: 0 8px 14px 8px; border-bottom: 1px solid rgba(255,255,255,0.08); margin-bottom: 14px;">
            <div style="font-size: 0.7rem; font-weight: 700; color: var(--gold); text-transform: uppercase; letter-spacing: 0.09em;">
                Dashboard Menu
            </div>
            <div style="font-size: 1.1rem; font-weight: 800; color: var(--white); margin-top: 3px; display: flex; align-items: center; gap: 8px;">
                <span>⚡</span> Shortcuts
            </div>
        </div>

        <ul class="dash-nav-list" id="dash-shortcuts-list">
            <li>
                <a href="#overview" class="dash-nav-link active" data-shortcut="overview">
                    <span>📊</span> Overview
                </a>
            </li>
            <li>
                <a href="#posted-tasks" class="dash-nav-link" data-shortcut="posted-tasks">
                    <span>📋</span> My Posted Tasks
                </a>
            </li>
            <li>
                <a href="#my-applications" class="dash-nav-link" data-shortcut="my-applications">
                    <span>💼</span> My Applications
                </a>
            </li>
            <li>
                <a href="#assigned-contracts" class="dash-nav-link" data-shortcut="assigned-contracts">
                    <span>⚡</span> Assigned Contracts
                </a>
            </li>
            <li>
                <a href="#reviews" class="dash-nav-link" data-shortcut="reviews">
                    <span>★</span> Reviews &amp; Feedback
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/student/profile.php" class="dash-nav-link">
                    <span>👤</span> My Profile
                </a>
            </li>
        </ul>

        <!-- Student Mini Tip Box -->
        <div style="margin-top: 22px; padding: 12px 10px; background: rgba(230,194,122,0.06); border: 1px dashed rgba(230,194,122,0.3); border-radius: 10px; font-size: 0.74rem; color: var(--muted); line-height: 1.45;">
            <strong style="color: var(--gold);">💡 Peer Tip:</strong> Deliver tasks before deadlines to earn 5-star ratings and higher bounties!
        </div>
    </aside>

    <!-- Main Workspace Area (Wider Container) -->
    <main class="dash-main" style="min-width: 0; width: 100%; display: flex; flex-direction: column; gap: 24px;">
        
        <!-- 1. Illuminated Student Profile Command Banner (Overview Section) -->
        <div id="overview" class="sr dashboard-section" style="background: linear-gradient(135deg, rgba(22, 31, 72, 0.95) 0%, rgba(11, 16, 40, 0.98) 100%); border: 1px solid rgba(230, 194, 122, 0.25); border-radius: var(--r-card); padding: 26px 30px; box-shadow: 0 16px 36px rgba(0,0,0,0.35); position: relative; overflow: hidden;">
            <!-- Ambient gold glow on background -->
            <div style="position: absolute; right: -50px; top: -50px; width: 220px; height: 220px; border-radius: 50%; background: radial-gradient(circle, rgba(230,194,122,0.18) 0%, transparent 70%); pointer-events: none;"></div>

            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px; position: relative; z-index: 2;">
                <!-- Profile Identity Info -->
                <div style="display: flex; align-items: center; gap: 18px;">
                    <!-- Monogram or Uploaded Avatar with Champagne Gold Ring -->
                    <div style="width: 64px; height: 64px; border-radius: 50%; background: linear-gradient(135deg, #1E293B, #0F172A); border: 2.5px solid var(--gold); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.35rem; color: var(--gold); box-shadow: 0 4px 16px rgba(230,194,122,0.3); position: relative; overflow: hidden;">
                        <?php if (!empty($student_img) && (file_exists(__DIR__ . '/../' . $student_img) || str_starts_with($student_img, 'data:image'))): ?>
                            <img src="<?= BASE_URL ?>/<?= e($student_img) ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                        <?php else: ?>
                            <?= strtoupper(substr(e($_SESSION['full_name'] ?? 'Rafi Ahmed'), 0, 1)) . strtoupper(substr(strstr(e($_SESSION['full_name'] ?? 'Rafi Ahmed'), ' ') ?: 'A', 1, 1)) ?>
                        <?php endif; ?>
                        <!-- Active Online Pulse Ring -->
                        <span style="position: absolute; bottom: 2px; right: 2px; width: 12px; height: 12px; background: #10B981; border: 2px solid #0B1028; border-radius: 50%; z-index: 2;"></span>
                    </div>

                    <div>
                        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                            <span style="font-size: 0.75rem; color: var(--gold); font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em;">
                                Welcome back
                            </span>
                            <span style="display: inline-flex; align-items: center; gap: 5px; background: rgba(16,185,129,0.15); border: 1px solid rgba(16,185,129,0.4); color: #34D399; padding: 2px 8px; border-radius: 999px; font-size: 0.72rem; font-weight: 700;">
                                <span style="width: 6px; height: 6px; background: #34D399; border-radius: 50%; display: inline-block;"></span> Available for Gigs
                            </span>
                        </div>
                        <h1 style="font-size: clamp(1.6rem, 3vw, 2.2rem); font-weight: 800; color: var(--white); margin: 3px 0 6px 0; letter-spacing: -0.02em;">
                            <?= e($_SESSION['full_name'] ?? 'Rafi Ahmed') ?>
                        </h1>
                        <div style="font-size: 0.84rem; color: var(--muted); display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                            <span>🎓 <?= e($student_dept) ?><?= !empty($student_sid) ? ' (' . e($student_sid) . ')' : '' ?></span>
                            <span>&bull;</span>
                            <span style="color: var(--gold);">★ 5.0 Peer Rating</span>
                        </div>
                    </div>
                </div>

                <!-- Action Button Cluster -->
                <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                    <a href="<?= BASE_URL ?>/student/post-task.php" class="ct-pill ct-pill--gold" style="box-shadow: 0 4px 16px rgba(230,194,122,0.4);">
                        <span>✏️</span> Post a Task
                    </a>
                    <a href="<?= BASE_URL ?>/student/tasks.php" class="ct-pill ct-pill--outline" style="border-color: rgba(255,255,255,0.25); color: var(--white);">
                        <span>🔍</span> Explore Marketplace
                    </a>
                </div>
            </div>
        </div>

        <!-- 2. ALL FIVE STATISTICS CARDS IN ONE SINGLE ROW ON DESKTOP -->
        <div class="stat-cards-5-grid sr sr-stagger">
            <!-- Stat 1: Gold - Posted Tasks -->
            <div class="ct-stat-card stat-gold">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 1.3rem;">📝</span>
                    <span style="font-size: 0.72rem; font-weight: 700; color: #7A5A1E; background: rgba(230,194,122,0.25); padding: 2px 7px; border-radius: 999px;">Client</span>
                </div>
                <div>
                    <div class="ct-stat-number" data-count="<?= $posted_count ?>"><?= $posted_count ?></div>
                    <div class="ct-stat-label">Posted Tasks</div>
                </div>
            </div>

            <!-- Stat 2: Ivory - Proposals Sent -->
            <div class="ct-stat-card stat-ivory">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 1.3rem;">📨</span>
                    <span style="font-size: 0.72rem; font-weight: 700; color: #6B7280; background: rgba(0,0,0,0.06); padding: 2px 7px; border-radius: 999px;">Worker</span>
                </div>
                <div>
                    <div class="ct-stat-number" data-count="<?= $submitted_count ?>"><?= $submitted_count ?></div>
                    <div class="ct-stat-label">Proposals Sent</div>
                </div>
            </div>

            <!-- Stat 3: Rose - Accepted Gigs -->
            <div class="ct-stat-card stat-rose">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 1.3rem;">🤝</span>
                    <span style="font-size: 0.72rem; font-weight: 700; color: #9F1239; background: rgba(251,113,133,0.2); padding: 2px 7px; border-radius: 999px;">Hired</span>
                </div>
                <div>
                    <div class="ct-stat-number" data-count="<?= $accepted_count ?>"><?= $accepted_count ?></div>
                    <div class="ct-stat-label">Accepted Gigs</div>
                </div>
            </div>

            <!-- Stat 4: Lavender - Completed Tasks -->
            <div class="ct-stat-card stat-lavender">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 1.3rem;">🏆</span>
                    <span style="font-size: 0.72rem; font-weight: 700; color: #3730A3; background: rgba(165,180,252,0.25); padding: 2px 7px; border-radius: 999px;">Success</span>
                </div>
                <div>
                    <div class="ct-stat-number" data-count="<?= $completed_count ?>"><?= $completed_count ?></div>
                    <div class="ct-stat-label">Completed Tasks</div>
                </div>
            </div>

            <!-- Stat 5: Steel - Pending Decision -->
            <div class="ct-stat-card stat-steel">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 1.3rem;">⏳</span>
                    <span style="font-size: 0.72rem; font-weight: 700; color: #1E293B; background: rgba(148,163,184,0.25); padding: 2px 7px; border-radius: 999px;">Review</span>
                </div>
                <div>
                    <div class="ct-stat-number" data-count="<?= $pending_apps_count ?>"><?= $pending_apps_count ?></div>
                    <div class="ct-stat-label">Pending Decision</div>
                </div>
            </div>
        </div>

        <!-- 3. Section: "My Posted Tasks (Client Mode)" with EDIT & DELETE ACTIONS -->
        <div id="posted-tasks" class="ct-card sr dashboard-section" style="width: 100%;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--line); padding-bottom: 16px; flex-wrap: wrap; gap: 12px;">
                <div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <h2 style="font-size: 1.3rem; font-weight: 800; color: var(--ink); margin: 0;">
                            📋 My Posted Tasks
                        </h2>
                        <span style="background: rgba(230,194,122,0.25); color: #7A5A1E; font-size: 0.75rem; font-weight: 800; padding: 2px 8px; border-radius: 999px;">
                            Client Mode &bull; <?= count($my_posted_tasks) ?>
                        </span>
                    </div>
                    <p style="font-size: 0.84rem; color: var(--muted-dark); margin: 3px 0 0 0;">
                        Tasks you have published for other campus students to help you with.
                    </p>
                </div>
                <a href="<?= BASE_URL ?>/student/post-task.php" class="ct-pill ct-pill--gold ct-pill--sm">
                    + Post New Task
                </a>
            </div>

            <?php if (empty($my_posted_tasks)): ?>
                <div style="text-align: center; padding: 42px 16px; background: #FAF8F4; border-radius: 16px; border: 1.5px dashed var(--line);">
                    <div style="font-size: 2.2rem; margin-bottom: 8px;">📝</div>
                    <h3 style="font-size: 1.1rem; color: var(--ink); margin: 0 0 6px 0;">No active task postings</h3>
                    <p style="color: var(--muted-dark); font-size: 0.88rem; margin: 0 0 16px 0;">Need help with coursework, coding, or presentations? Post a task in seconds!</p>
                    <a href="<?= BASE_URL ?>/student/post-task.php" class="ct-pill ct-pill--gold ct-pill--sm">Post Your First Task &rarr;</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="ct-table">
                        <thead>
                            <tr>
                                <th>#ID</th>
                                <th>Task Title &amp; Details</th>
                                <th>Category</th>
                                <th>Bounty</th>
                                <th>Status</th>
                                <th>Proposals</th>
                                <th style="text-align: right;">Quick Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($my_posted_tasks as $task): ?>
                                <?php 
                                    $t_status = strtoupper($task['status']); 
                                    $statusClass = $t_status === 'OPEN' ? 'status-open' : ($t_status === 'COMPLETED' ? 'status-completed' : ($t_status === 'IN_PROGRESS' ? 'status-in-progress' : 'status-cancelled'));
                                ?>
                                <tr>
                                    <td style="font-family: monospace; color: var(--muted-dark); font-size: 0.88rem;">
                                        #<?= (int)($task['task_id'] ?? 0) ?>
                                    </td>
                                    <!-- Title & Deadline -->
                                    <td style="min-width: 260px;">
                                        <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= e($task['task_id']) ?>" style="font-weight: 700; color: var(--ink); text-decoration: none; display: block; line-height: 1.35; margin-bottom: 3px;">
                                            <?= e($task['title']) ?>
                                        </a>
                                        <div style="font-size: 0.74rem; color: var(--muted-dark);">
                                            Due: <?= date('M d, Y', strtotime($task['deadline'])) ?> &bull; Posted <?= date('M d', strtotime($task['created_at'])) ?>
                                        </div>
                                        <?php if (!empty($task['accepted_student_name'])): ?>
                                            <div style="font-size: 0.76rem; color: #059669; font-weight: 700; margin-top: 3px; display: flex; align-items: center; gap: 4px;">
                                                <span>👤</span> Freelancer: <?= e($task['accepted_student_name']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Category -->
                                    <td>
                                        <span class="category-tag">
                                            <?= e($task['category_name'] ?? 'General') ?>
                                        </span>
                                    </td>

                                    <!-- Bounty -->
                                    <td style="font-weight: 800; color: var(--ink); font-size: 1rem;">
                                        ৳<?= number_format((float)$task['budget'], 0) ?>
                                    </td>

                                    <!-- Status Pill -->
                                    <td>
                                        <span class="status-badge <?= $statusClass ?>">
                                            <?= e($task['status']) ?>
                                        </span>
                                    </td>

                                    <!-- Proposals Count & View Link -->
                                    <td>
                                        <a href="<?= BASE_URL ?>/student/applications.php?task_id=<?= e($task['task_id']) ?>" class="ct-pill ct-pill--dark ct-pill--sm" style="font-size: 11px; padding: 4px 10px; text-decoration: none;">
                                            👥 <?= (int)($task['total_applicants'] ?? 0) ?> Applicants
                                            <?php if ((int)($task['pending_applicants'] ?? 0) > 0): ?>
                                                <span style="color: var(--gold); font-weight: 700;">(<?= (int)$task['pending_applicants'] ?> New)</span>
                                            <?php endif; ?>
                                        </a>
                                        <?php if (($task['latest_submission_status'] ?? '') === 'SUBMITTED' && strtoupper($task['status']) === 'IN_PROGRESS'): ?>
                                            <div style="margin-top: 5px;">
                                                <a href="<?= BASE_URL ?>/student/applications.php?task_id=<?= e($task['task_id']) ?>" class="ct-pill ct-pill--gold ct-pill--sm" style="font-size: 10px; padding: 3px 8px; font-weight: 800; display: inline-flex; align-items: center; gap: 4px; box-shadow: 0 2px 8px rgba(230,194,122,0.4);">
                                                    <span class="pulse-dot"></span> 🔔 Review Work &rarr;
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Row Action Buttons (Edit & Delete!) -->
                                    <td style="text-align: right; white-space: nowrap;">
                                        <!-- Edit Task Link (only for OPEN/CANCELLED) -->
                                        <?php if (in_array($t_status, ['OPEN', 'CANCELLED'], true)): ?>
                                            <a href="<?= BASE_URL ?>/student/edit-task.php?id=<?= e($task['task_id']) ?>" class="ct-pill ct-pill--outline ct-pill--sm" style="font-size: 11px; padding: 4px 10px; margin-right: 4px; text-decoration: none; color: var(--ink); border-color: var(--line);">
                                                ✏️ Edit
                                            </a>
                                            <!-- Delete Task Button with Confirmation -->
                                            <form action="<?= BASE_URL ?>/student/dashboard.php" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to permanently delete task #<?= e($task['task_id']) ?>? This cannot be undone.');">
                                                <input type="hidden" name="action" value="delete_task">
                                                <input type="hidden" name="task_id" value="<?= e($task['task_id']) ?>">
                                                <button type="submit" class="ct-pill ct-pill--danger ct-pill--sm" style="font-size: 11px; padding: 4px 10px; border: none; cursor: pointer;">
                                                    🗑️ Delete
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span style="font-size: 0.75rem; color: var(--muted-dark); font-style: italic;">
                                                Contract Locked
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- 4. Two-Column Split: My Applications (Worker) & Assigned Contracts -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(420px, 1fr)); gap: 24px; width: 100%;">
            <!-- Left Card: My Submitted Applications -->
            <div id="my-applications" class="ct-card sr dashboard-section">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--line); padding-bottom: 14px;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <h3 style="font-size: 1.22rem; font-weight: 800; color: var(--ink); margin: 0;">
                                💼 My Applications
                            </h3>
                            <span style="background: rgba(148,163,184,0.2); color: var(--ink); font-size: 0.72rem; font-weight: 800; padding: 2px 7px; border-radius: 999px;">
                                Freelancer
                            </span>
                        </div>
                        <p style="font-size: 0.8rem; color: var(--muted-dark); margin: 2px 0 0 0;">Proposals you sent to other students</p>
                    </div>
                    <a href="<?= BASE_URL ?>/student/my-applications.php" class="ct-pill ct-pill--dark ct-pill--sm">
                        View All
                    </a>
                </div>

                <?php if (empty($recent_applications)): ?>
                    <div style="text-align: center; padding: 36px 16px; background: #FAF8F4; border-radius: 14px;">
                        <div style="font-size: 2rem; margin-bottom: 8px;">📨</div>
                        <p style="color: var(--muted-dark); font-size: 0.88rem; margin-bottom: 12px;">You haven't applied to any tasks yet.</p>
                        <a href="<?= BASE_URL ?>/student/tasks.php" class="ct-pill ct-pill--gold ct-pill--sm">Find Gigs in Market &rarr;</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="ct-table">
                            <thead>
                                <tr>
                                    <th>#ID</th>
                                    <th>Task &amp; Client</th>
                                    <th>Your Offer</th>
                                    <th>Status</th>
                                    <th style="text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_applications as $app): ?>
                                    <?php 
                                        $a_status = strtoupper($app['app_status'] ?? 'PENDING');
                                        $badgeClass = $a_status === 'ACCEPTED' ? 'status-completed' : ($a_status === 'PENDING' ? 'status-in-progress' : 'status-cancelled');
                                    ?>
                                    <tr>
                                        <td style="font-family: monospace; color: var(--muted-dark); font-size: 0.88rem;">
                                            #<?= (int)($app['application_id'] ?? 0) ?>
                                        </td>
                                        <td>
                                            <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= e($app['task_id']) ?>" style="font-weight: 700; color: var(--ink); text-decoration: none; display: block;">
                                                <?= e(mb_strimwidth($app['task_title'] ?? 'Task', 0, 24, '...')) ?>
                                            </a>
                                            <div style="font-size: 0.74rem; color: var(--muted-dark);">
                                                Client: <?= e($app['poster_name'] ?? 'Student') ?>
                                            </div>
                                        </td>
                                        <td style="font-weight: 800; color: var(--ink);">
                                            ৳<?= number_format((float)($app['proposed_budget'] ?? 0), 0) ?>
                                        </td>
                                        <td>
                                            <span class="status-badge <?= $badgeClass ?>">
                                                <?php if ($a_status === 'PENDING'): ?>
                                                    <span class="pulse-dot"></span>
                                                <?php endif; ?>
                                                <?= $a_status === 'ACCEPTED' ? 'ACCEPTED (HIRED)' : e($a_status) ?>
                                            </span>
                                        </td>
                                        <td style="text-align: right; white-space: nowrap;">
                                            <?php if ($a_status === 'PENDING'): ?>
                                                <form action="<?= BASE_URL ?>/student/dashboard.php" method="POST" style="display: inline;" onsubmit="return confirm('Withdraw proposal for this task?');">
                                                    <input type="hidden" name="action" value="withdraw_app">
                                                    <input type="hidden" name="application_id" value="<?= e($app['application_id']) ?>">
                                                    <button type="submit" class="ct-pill ct-pill--danger ct-pill--sm" style="font-size: 10px; padding: 3px 8px; border: none; cursor: pointer;">
                                                        Withdraw
                                                    </button>
                                                </form>
                                            <?php elseif ($a_status === 'ACCEPTED' && strtoupper($app['task_status'] ?? '') === 'IN_PROGRESS'): ?>
                                                <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= e($app['task_id']) ?>#submit-work" class="ct-pill ct-pill--gold ct-pill--sm" style="font-size: 10px; padding: 3px 8px; font-weight: 700;">
                                                    🎯 Submit Work &rarr;
                                                </a>
                                            <?php else: ?>
                                                <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= e($app['task_id']) ?>" class="ct-pill ct-pill--outline ct-pill--sm" style="font-size: 10px; padding: 3px 8px; color: var(--ink);">
                                                    View
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right Card: Assigned Work Contracts -->
            <div id="assigned-contracts" class="ct-card sr dashboard-section">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--line); padding-bottom: 14px;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <h3 style="font-size: 1.22rem; font-weight: 800; color: var(--ink); margin: 0;">
                                ⚡ Assigned Contracts
                            </h3>
                            <span style="background: rgba(16,185,129,0.15); color: #059669; font-size: 0.72rem; font-weight: 800; padding: 2px 7px; border-radius: 999px;">
                                Active Gigs
                            </span>
                        </div>
                        <p style="font-size: 0.8rem; color: var(--muted-dark); margin: 2px 0 0 0;">Contracts where your proposal was accepted</p>
                    </div>
                    <span style="font-size: 0.8rem; font-weight: 700; color: var(--gold-text);">
                        <?= count($assigned_tasks) ?> Active
                    </span>
                </div>

                <?php if (empty($assigned_tasks)): ?>
                    <div style="text-align: center; padding: 36px 16px; background: #FAF8F4; border-radius: 14px;">
                        <div style="font-size: 2rem; margin-bottom: 8px;">🤝</div>
                        <p style="color: var(--muted-dark); font-size: 0.88rem; margin: 0;">No active freelancer contracts at the moment. Keep applying!</p>
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 14px;">
                        <?php foreach ($assigned_tasks as $at): ?>
                            <?php 
                                $at_status = strtoupper($at['task_status'] ?? 'IN_PROGRESS');
                                $sub_st = strtoupper($at['submission_status'] ?? '');
                            ?>
                            <div style="padding: 16px; border-radius: 14px; background: #FAF8F4; border: 1px solid var(--line); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                                <div>
                                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 3px;">
                                        <div style="font-weight: 800; color: var(--ink); font-size: 0.95rem;">
                                            <?= e($at['title'] ?? $at['task_title'] ?? 'Contract Task') ?>
                                        </div>
                                        <?php if ($at_status === 'COMPLETED'): ?>
                                            <span class="status-badge status-completed" style="font-size: 10px; padding: 2px 6px;">COMPLETED</span>
                                        <?php elseif ($sub_st === 'SUBMITTED'): ?>
                                            <span class="status-badge status-in-progress" style="font-size: 10px; padding: 2px 6px;">SUBMITTED</span>
                                        <?php else: ?>
                                            <span class="status-badge status-open" style="font-size: 10px; padding: 2px 6px;">ACTIVE CONTRACT</span>
                                        <?php endif; ?>
                                    </div>
                                    <div style="font-size: 0.78rem; color: var(--muted-dark);">
                                        Client: <strong style="color: var(--ink);"><?= e($at['poster_name'] ?? 'Student') ?></strong> &bull; Due: <?= date('M d, Y', strtotime($at['deadline'] ?? date('Y-m-d'))) ?>
                                    </div>
                                </div>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <span style="font-weight: 800; font-size: 1.05rem; color: var(--ink); margin-right: 4px;">
                                        ৳<?= number_format((float)($at['proposed_budget'] ?? 0), 0) ?>
                                    </span>
                                    <?php if ($at_status === 'IN_PROGRESS'): ?>
                                        <?php if ($sub_st === 'SUBMITTED'): ?>
                                            <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= e($at['task_id']) ?>" class="ct-pill ct-pill--outline ct-pill--sm" style="font-size: 11px;">
                                                View Deliverable &rarr;
                                            </a>
                                        <?php else: ?>
                                            <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= e($at['task_id']) ?>#submit-work" class="ct-pill ct-pill--gold ct-pill--sm" style="font-size: 11px; font-weight: 700;">
                                                📤 Submit Work &rarr;
                                            </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= e($at['task_id']) ?>" class="ct-pill ct-pill--dark ct-pill--sm" style="font-size: 11px;">
                                            Workspace &rarr;
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 5. Bottom Section: Peer Reviews & Feedback Received -->
        <div id="reviews" class="ct-card sr dashboard-section" style="width: 100%;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--line); padding-bottom: 14px;">
                <div>
                    <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--ink); margin: 0;">
                        ★ Peer Reviews &amp; Feedback
                    </h3>
                    <p style="font-size: 0.82rem; color: var(--muted-dark); margin: 2px 0 0 0;">
                        Verified ratings left by students after project completion
                    </p>
                </div>
            </div>

            <?php if (empty($recent_reviews)): ?>
                <div style="text-align: center; padding: 32px 16px; background: #FAF8F4; border-radius: 14px;">
                    <p style="color: var(--muted-dark); font-size: 0.88rem; margin: 0;">No reviews received yet. Complete assignments to build your peer reputation.</p>
                </div>
            <?php else: ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 18px;">
                    <?php foreach ($recent_reviews as $rev): ?>
                        <div style="background: #FAF8F4; border-radius: 14px; padding: 18px; border: 1px solid var(--line);">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                <strong style="color: var(--ink); font-size: 0.92rem;"><?= e($rev['reviewer_name'] ?? 'Peer') ?></strong>
                                <span style="color: #D2A850; font-weight: 800; font-size: 0.88rem;">
                                    <?= str_repeat('★', (int)($rev['rating'] ?? 5)) ?>
                                </span>
                            </div>
                            <p style="font-size: 0.86rem; color: var(--ink); font-style: italic; margin: 0 0 8px 0; line-height: 1.5;">
                                "<?= e($rev['comment'] ?? 'Great collaboration!') ?>"
                            </p>
                            <div style="font-size: 0.74rem; color: var(--muted-dark);">
                                Task: <?= e($rev['task_title'] ?? 'Coursework') ?> &bull; <?= date('M d, Y', strtotime($rev['created_at'])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Scrollspy & Sidebar Active Link Handler -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    var navLinks = document.querySelectorAll('#dash-shortcuts-list a[data-shortcut]');
    var sections = [];

    navLinks.forEach(function(link) {
        var id = link.getAttribute('data-shortcut');
        var section = document.getElementById(id);
        if (section) {
            sections.push({ id: id, el: section, link: link });
        }
    });

    function updateActiveLink() {
        var scrollPos = window.scrollY + 130;
        var currentId = '';

        for (var i = 0; i < sections.length; i++) {
            var top = sections[i].el.offsetTop;
            var height = sections[i].el.offsetHeight;
            if (scrollPos >= top && scrollPos < top + height) {
                currentId = sections[i].id;
                break;
            }
        }

        // If at the very top, highlight overview
        if (!currentId && window.scrollY < 200 && sections.length > 0) {
            currentId = sections[0].id;
        }

        if (currentId) {
            navLinks.forEach(function(link) {
                if (link.getAttribute('data-shortcut') === currentId) {
                    link.classList.add('active');
                } else {
                    link.classList.remove('active');
                }
            });
        }
    }

    window.addEventListener('scroll', updateActiveLink, { passive: true });
    updateActiveLink();

    // Smooth scroll click handler
    navLinks.forEach(function(link) {
        link.addEventListener('click', function(e) {
            var targetId = this.getAttribute('data-shortcut');
            var targetEl = document.getElementById(targetId);
            if (targetEl) {
                e.preventDefault();
                targetEl.scrollIntoView({ behavior: 'smooth' });
                navLinks.forEach(function(l) { l.classList.remove('active'); });
                this.classList.add('active');
            }
        });
    });
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>

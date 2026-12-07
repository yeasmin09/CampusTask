<?php
/**
 * CampusTask - Admin Command Center & System Analytics
 * 
 * Midnight Navy + Champagne Gold Theme
 * Executive Platform Governance:
 *  - Illuminated System Command Banner with Quick Moderation Jumpers
 *  - 5 System-Wide KPI Stat Cards with Animated Count-Up
 *  - LIVE In-Dashboard Moderation:
 *      * Recent Tasks Moderation (Disable, Reopen, Delete directly from dashboard!)
 *      * Student Account Status Governance (Activate / Deactivate directly from dashboard!)
 *      * Category Distribution with Progress Breakdown
 *      * DBMS Stored Procedure Inspector (GetTaskStatistics)
 */

$page_title = 'Admin Command Center';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Strict backend check: Only ADMIN can access
require_admin();

// Process Direct In-Dashboard Moderation Actions (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!validate_csrf()) {
        set_flash('error', 'Security verification failed (invalid CSRF token). Please try again.');
        redirect('admin/dashboard.php');
    }

    $action = $_POST['action'] ?? '';

    // Action 1: Disable / Cancel Task
    if ($action === 'cancel_task') {
        $task_id = (int)($_POST['task_id'] ?? 0);
        if ($task_id > 0) {
            $stmt = $pdo->prepare('UPDATE tasks SET status = "CANCELLED" WHERE task_id = :id');
            $stmt->execute([':id' => $task_id]);
            log_admin_activity('CANCEL_TASK', 'TASK', $task_id, "Disabled and marked task #{$task_id} as CANCELLED directly from dashboard.");
            set_flash('success', "Task #{$task_id} has been disabled and marked as CANCELLED.");
            redirect('admin/dashboard.php');
        }
    }

    // Action 2: Reopen Task
    elseif ($action === 'reopen_task') {
        $task_id = (int)($_POST['task_id'] ?? 0);
        if ($task_id > 0) {
            $stmt = $pdo->prepare('UPDATE tasks SET status = "OPEN" WHERE task_id = :id');
            $stmt->execute([':id' => $task_id]);
            log_admin_activity('REOPEN_TASK', 'TASK', $task_id, "Reopened task #{$task_id} to OPEN status directly from dashboard.");
            set_flash('success', "Task #{$task_id} has been reopened with OPEN status.");
            redirect('admin/dashboard.php');
        }
    }

    // Action 3: Permanently Delete Task
    elseif ($action === 'delete_task') {
        $task_id = (int)($_POST['task_id'] ?? 0);
        if ($task_id > 0) {
            $stmt = $pdo->prepare('DELETE FROM tasks WHERE task_id = :id');
            $stmt->execute([':id' => $task_id]);
            log_admin_activity('DELETE_TASK', 'TASK', $task_id, "Permanently deleted task #{$task_id} from database directly from dashboard.");
            set_flash('success', "Task #{$task_id} has been permanently deleted from the database.");
            redirect('admin/dashboard.php');
        }
    }

    // Action 4: Toggle User Account Status (Activate / Deactivate)
    elseif ($action === 'toggle_user') {
        $target_user_id = (int)($_POST['user_id'] ?? 0);
        $target_status = $_POST['status'] ?? 'ACTIVE';

        if ($target_user_id > 0) {
            if ($target_user_id === current_user_id() && $target_status === 'DEACTIVATED') {
                set_flash('error', "You cannot deactivate your own administrative account.");
            } else {
                $stmt = $pdo->prepare('UPDATE users SET account_status = :status WHERE user_id = :id');
                $stmt->execute([':status' => $target_status, ':id' => $target_user_id]);
                log_admin_activity('TOGGLE_USER_STATUS', 'USER', $target_user_id, "Changed account status to {$target_status} for user #{$target_user_id} directly from dashboard.");
                $label = ($target_status === 'ACTIVE') ? 'activated' : 'deactivated';
                set_flash('success', "User account #{$target_user_id} has been {$label} successfully.");
            }
            redirect('admin/dashboard.php');
        }
    }
}

// 1. Live System-Wide Statistics
$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'STUDENT'");
$total_students = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'ADMIN'");
$total_admins = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM tasks");
$total_tasks = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status IN ('OPEN', 'IN_PROGRESS')");
$active_tasks = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'COMPLETED'");
$completed_tasks = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'PENDING'");
$pending_apps = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM reviews");
$total_reviews = (int)$stmt->fetchColumn();

// Fetch Recent Admin Activity Logs
$recent_logs = [];
try {
    $logs_stmt = $pdo->query("SELECT * FROM admin_activity_logs ORDER BY created_at DESC LIMIT 6");
    if ($logs_stmt) {
        $recent_logs = $logs_stmt->fetchAll();
    }
} catch (Throwable $e) {
    $recent_logs = [];
}

// 2. Tasks Per Category Breakdown (GROUP BY)
$cat_stmt = $pdo->query("
    SELECT 
        c.category_id,
        c.category_name,
        COUNT(t.task_id) AS task_count,
        COALESCE(SUM(t.budget), 0) AS total_budget
    FROM categories c
    LEFT JOIN tasks t ON c.category_id = t.category_id
    GROUP BY c.category_id, c.category_name
    ORDER BY c.category_id ASC
");
$category_stats = $cat_stmt->fetchAll();

// 3. Stored Procedure Lookup: GetTaskStatistics(p_task_id)
$proc_result = null;
$proc_task_id = (int)($_GET['lookup_task_id'] ?? 0);
$proc_error = null;

if ($proc_task_id > 0) {
    try {
        $proc_stmt = $pdo->prepare("CALL GetTaskStatistics(:task_id)");
        $proc_stmt->execute([':task_id' => $proc_task_id]);
        $proc_result = $proc_stmt->fetch();
        $proc_stmt->closeCursor();
    } catch (Throwable $e) {
        $proc_error = 'Stored Procedure `GetTaskStatistics` execution note: ' . $e->getMessage();
    }
}

// 4. Tasks for Direct In-Dashboard Moderation (Sorted in proper numerical ascending order: 1, 2, 3...)
$recent_tasks_stmt = $pdo->query("
    SELECT 
        t.task_id, 
        t.title, 
        t.status, 
        t.budget, 
        t.created_at,
        c.category_name,
        u.full_name AS poster_name,
        (SELECT COUNT(*) FROM applications a WHERE a.task_id = t.task_id) AS app_count
    FROM tasks t
    LEFT JOIN categories c ON t.category_id = c.category_id
    LEFT JOIN users u ON t.poster_id = u.user_id
    ORDER BY t.task_id ASC
    LIMIT 10
");
$recent_tasks = $recent_tasks_stmt->fetchAll();

// 5. Recent Registered Students for Quick Governance
$recent_users_stmt = $pdo->query("
    SELECT user_id, full_name, email, role, account_status, created_at
    FROM users
    WHERE role = 'STUDENT'
    ORDER BY user_id ASC
    LIMIT 6
");
$recent_students = $recent_users_stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<style>
/* Admin Workspace Alignment & Layout Optimization */
.container.main-wrapper {
    max-width: 1380px !important;
    width: 100% !important;
}
.dash-layout {
    display: grid !important;
    grid-template-columns: 224px minmax(0, 1fr) !important;
    gap: 24px !important;
    align-items: start !important;
}
.dash-sidebar {
    position: sticky !important;
    top: 96px !important;
    z-index: 10 !important;
    width: 100% !important;
}
.dash-main {
    min-width: 0 !important;
    width: 100% !important;
}
.admin-stat-row {
    display: grid !important;
    grid-template-columns: repeat(6, 1fr) !important;
    gap: 12px !important;
    margin-bottom: 26px !important;
    align-items: stretch !important;
}
.admin-stat-row .ct-stat-card {
    min-height: 112px !important;
    padding: 14px 14px !important;
}
.admin-stat-row .ct-stat-number {
    font-size: 1.65rem !important;
    font-weight: 800 !important;
    line-height: 1.15 !important;
}
.admin-stat-row .ct-stat-label {
    font-size: 0.72rem !important;
    font-weight: 700 !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
}
.admin-two-col-grid {
    display: grid !important;
    grid-template-columns: 1fr 1fr !important;
    gap: 24px !important;
    margin-bottom: 28px !important;
    align-items: stretch !important;
}
@media (max-width: 1024px) {
    .admin-stat-row {
        grid-template-columns: repeat(3, 1fr) !important;
    }
    .admin-two-col-grid {
        grid-template-columns: 1fr !important;
    }
}
@media (max-width: 640px) {
    .admin-stat-row {
        grid-template-columns: repeat(2, 1fr) !important;
    }
}
</style>

<!-- Admin Dashboard Layout -->
<div class="dash-layout" style="margin-top: 15px; margin-bottom: 60px;">
    <!-- Dark Deep Sidebar with Admin Navigation -->
    <aside class="dash-sidebar">
        <div style="padding: 0 10px 18px 10px; border-bottom: 1px solid rgba(255,255,255,0.08); margin-bottom: 16px;">
            <div style="font-size: 0.72rem; font-weight: 700; color: var(--gold); text-transform: uppercase; letter-spacing: 0.09em;">
                Administration
            </div>
            <div style="font-size: 1.18rem; font-weight: 800; color: var(--white); margin-top: 4px; display: flex; align-items: center; gap: 8px;">
                <span>🛡️</span> Command Desk
            </div>
        </div>

        <ul class="dash-nav-list">
            <li>
                <a href="<?= BASE_URL ?>/admin/dashboard.php" class="dash-nav-link active">
                    <span>📊</span> Dashboard
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/users.php" class="dash-nav-link">
                    <span>👥</span> User Governance
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/tasks.php" class="dash-nav-link">
                    <span>📋</span> Task Supervision
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/proposals.php" class="dash-nav-link">
                    <span>📨</span> Proposals
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/categories.php" class="dash-nav-link">
                    <span>📁</span> Categories
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/skills.php" class="dash-nav-link">
                    <span>⚡</span> Skills Tagging
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/reviews.php" class="dash-nav-link">
                    <span>★</span> Reviews &amp; Safety
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/profile.php" class="dash-nav-link">
                    <span>👤</span> Admin Profile
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/logout.php" class="dash-nav-link" style="color: #EF4444; margin-top: 22px; border-top: 1px solid rgba(255,255,255,0.08); padding-top: 16px;">
                    <span>🚪</span> Logout
                </a>
            </li>
        </ul>

        <!-- System Status Indicator Box -->
        <div style="margin-top: 24px; padding: 14px 12px; background: rgba(16,185,129,0.08); border: 1px solid rgba(16,185,129,0.25); border-radius: 12px; font-size: 0.76rem; color: #34D399; line-height: 1.5;">
            <div style="font-weight: 700; display: flex; align-items: center; gap: 6px; margin-bottom: 2px;">
                <span style="width: 8px; height: 8px; background: #34D399; border-radius: 50%; display: inline-block;"></span> System Operational
            </div>
            All services, triggers, and procedures active.
        </div>
    </aside>

    <!-- Main Workspace Area -->
    <main class="dash-main">
        <!-- 1. Executive Platform Governance Header Banner -->
        <div class="sr" style="background: linear-gradient(135deg, rgba(22, 31, 72, 0.95) 0%, rgba(11, 16, 40, 0.98) 100%); border: 1px solid rgba(230, 194, 122, 0.25); border-radius: var(--r-card); padding: 26px 30px; box-shadow: 0 16px 36px rgba(0,0,0,0.35); position: relative; overflow: hidden; margin-bottom: 24px;">
            <div style="position: absolute; right: -40px; top: -40px; width: 200px; height: 200px; border-radius: 50%; background: radial-gradient(circle, rgba(230,194,122,0.18) 0%, transparent 70%); pointer-events: none;"></div>

            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px; position: relative; z-index: 2;">
                <div>
                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 4px;">
                        <span style="font-size: 0.75rem; color: var(--gold); font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em;">
                            System Administration
                        </span>
                        <span style="background: rgba(230,194,122,0.2); border: 1px solid rgba(230,194,122,0.4); color: var(--gold); padding: 2px 8px; border-radius: 999px; font-size: 0.72rem; font-weight: 700;">
                            🛡️ Super Admin
                        </span>
                    </div>
                    <h1 style="font-size: clamp(1.6rem, 3vw, 2.2rem); font-weight: 800; color: var(--white); margin: 0 0 6px 0; letter-spacing: -0.02em;">
                        Platform Command Center
                    </h1>
                    <p style="font-size: 0.85rem; color: var(--muted); margin: 0;">
                        Live network monitoring, multi-table aggregations, and administrative moderation controls.
                    </p>
                </div>

                <!-- Quick Moderation Jumpers -->
                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <a href="<?= BASE_URL ?>/admin/users.php" class="ct-pill ct-pill--gold" style="box-shadow: 0 4px 16px rgba(230,194,122,0.4);">
                        <span>👥</span> Manage Users
                    </a>
                    <a href="<?= BASE_URL ?>/admin/tasks.php" class="ct-pill ct-pill--outline" style="border-color: rgba(255,255,255,0.25); color: var(--white);">
                        <span>📋</span> Moderate Tasks
                    </a>
                    <a href="<?= BASE_URL ?>/admin/categories.php" class="ct-pill ct-pill--dark">
                        <span>📁</span> Categories
                    </a>
                </div>
            </div>
        </div>

        <!-- 2. 6 System-Wide KPI Stat Cards with Animated Count-Up (Single Horizontal Row on Desktop) -->
        <div class="admin-stat-row sr sr-stagger">
            <!-- Stat 1: Gold - Registered Students -->
            <div class="ct-stat-card stat-gold">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                    <span style="font-size: 1.3rem;">🎓</span>
                    <span style="font-size: 0.72rem; font-weight: 700; color: #7A5A1E; background: rgba(230,194,122,0.25); padding: 2px 7px; border-radius: 999px;">Students</span>
                </div>
                <div class="ct-stat-number" data-count="<?= (int)$total_students ?>"><?= (int)$total_students ?></div>
                <div class="ct-stat-label">Registered Students</div>
            </div>

            <!-- Stat 2: Gold/Dark - Platform Admins -->
            <div class="ct-stat-card stat-steel">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                    <span style="font-size: 1.3rem;">🛡️</span>
                    <span style="font-size: 0.72rem; font-weight: 700; color: var(--gold-text); background: rgba(230,194,122,0.18); padding: 2px 7px; border-radius: 999px;">Admins</span>
                </div>
                <div class="ct-stat-number" data-count="<?= (int)$total_admins ?>"><?= (int)$total_admins ?></div>
                <div class="ct-stat-label">System Admins</div>
            </div>

            <!-- Stat 3: Ivory - Total Tasks -->
            <div class="ct-stat-card stat-ivory">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                    <span style="font-size: 1.3rem;">📋</span>
                    <span style="font-size: 0.72rem; font-weight: 700; color: #6B7280; background: rgba(0,0,0,0.06); padding: 2px 7px; border-radius: 999px;">Market</span>
                </div>
                <div class="ct-stat-number" data-count="<?= (int)$total_tasks ?>"><?= (int)$total_tasks ?></div>
                <div class="ct-stat-label">Total Task Listings</div>
            </div>

            <!-- Stat 4: Rose - Active Tasks -->
            <div class="ct-stat-card stat-rose">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                    <span style="font-size: 1.3rem;">⚡</span>
                    <span style="font-size: 0.72rem; font-weight: 700; color: #9F1239; background: rgba(251,113,133,0.2); padding: 2px 7px; border-radius: 999px;">Running</span>
                </div>
                <div class="ct-stat-number" data-count="<?= (int)$active_tasks ?>"><?= (int)$active_tasks ?></div>
                <div class="ct-stat-label">Active Workload</div>
            </div>

            <!-- Stat 5: Steel - Pending Applications -->
            <div class="ct-stat-card stat-steel">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                    <span style="font-size: 1.3rem;">📨</span>
                    <span style="font-size: 0.72rem; font-weight: 700; color: #1E293B; background: rgba(148,163,184,0.25); padding: 2px 7px; border-radius: 999px;">Pending</span>
                </div>
                <div class="ct-stat-number" data-count="<?= (int)$pending_apps ?>"><?= (int)$pending_apps ?></div>
                <div class="ct-stat-label">Pending Proposals</div>
            </div>

            <!-- Stat 6: Lavender - Reviews -->
            <div class="ct-stat-card stat-lavender">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                    <span style="font-size: 1.3rem;">⭐</span>
                    <span style="font-size: 0.72rem; font-weight: 700; color: #3730A3; background: rgba(165,180,252,0.25); padding: 2px 7px; border-radius: 999px;">Trust</span>
                </div>
                <div class="ct-stat-number" data-count="<?= (int)$total_reviews ?>"><?= (int)$total_reviews ?></div>
                <div class="ct-stat-label">Total Peer Reviews</div>
            </div>
        </div>

        <!-- 3. LIVE In-Dashboard Task Moderation Table (WITH WORKING BUTTONS!) -->
        <div class="ct-card sr" style="margin-bottom: 28px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--line); padding-bottom: 16px; flex-wrap: wrap; gap: 12px;">
                <div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <h2 style="font-size: 1.3rem; font-weight: 800; color: var(--ink); margin: 0;">
                            📋 Recent Tasks &amp; Moderation
                        </h2>
                        <span style="background: rgba(230,194,122,0.25); color: #7A5A1E; font-size: 0.75rem; font-weight: 800; padding: 2px 8px; border-radius: 999px;">
                            Live Action Deck
                        </span>
                    </div>
                    <p style="font-size: 0.84rem; color: var(--muted-dark); margin: 3px 0 0 0;">
                        Directly cancel, reopen, or permanently delete tasks right from this command table.
                    </p>
                </div>
                <a href="<?= BASE_URL ?>/admin/tasks.php" class="ct-pill ct-pill--dark ct-pill--sm">
                    Open Full Task Supervision &rarr;
                </a>
            </div>

            <?php if (empty($recent_tasks)): ?>
                <div style="text-align: center; padding: 36px 16px; background: #FAF8F4; border-radius: 14px;">
                    <p style="color: var(--muted-dark); font-size: 0.9rem; margin: 0;">No tasks found in database.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="ct-table">
                        <thead>
                            <tr>
                                <th>Task ID &amp; Title</th>
                                <th>Client Poster</th>
                                <th>Category</th>
                                <th>Bounty</th>
                                <th>Status</th>
                                <th style="text-align: right;">Moderation Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_tasks as $t): ?>
                                <?php 
                                    $st = strtoupper($t['status'] ?? 'OPEN'); 
                                    $sClass = $st === 'OPEN' ? 'status-open' : ($st === 'COMPLETED' ? 'status-completed' : ($st === 'IN_PROGRESS' ? 'status-in-progress' : 'status-cancelled'));
                                ?>
                                <tr>
                                    <!-- ID & Title -->
                                    <td style="max-width: 250px;">
                                        <div style="font-size: 0.72rem; font-family: monospace; color: var(--muted-dark); font-weight: 700;">
                                            #<?= (int)($t['task_id'] ?? 0) ?>
                                        </div>
                                        <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= (int)($t['task_id'] ?? 0) ?>" target="_blank" style="font-weight: 700; color: var(--ink); text-decoration: none; display: block; line-height: 1.35;">
                                            <?= e($t['title'] ?? 'Task') ?>
                                        </a>
                                        <div style="font-size: 0.73rem; color: var(--muted-dark);">
                                            <?= date('M d, Y', strtotime($t['created_at'] ?? date('Y-m-d'))) ?> &bull; <?= (int)($t['app_count'] ?? 0) ?> proposals
                                        </div>
                                    </td>

                                    <!-- Client Poster -->
                                    <td>
                                        <strong style="color: var(--ink); font-size: 0.88rem;"><?= e($t['poster_name'] ?? 'Student') ?></strong>
                                    </td>

                                    <!-- Category -->
                                    <td>
                                        <span class="category-tag">
                                            <?= e($t['category_name'] ?? 'General') ?>
                                        </span>
                                    </td>

                                    <!-- Bounty -->
                                    <td style="font-weight: 800; color: var(--ink); font-size: 0.98rem;">
                                        ৳<?= number_format((float)($t['budget'] ?? 0), 0) ?>
                                    </td>

                                    <!-- Status Pill -->
                                    <td>
                                        <span class="status-badge <?= $sClass ?>">
                                            <?= e($st) ?>
                                        </span>
                                    </td>

                                    <!-- Working Action Buttons! -->
                                    <td style="text-align: right; white-space: nowrap;">
                                        <?php if ($st !== 'CANCELLED'): ?>
                                            <!-- Disable / Cancel Button -->
                                            <form action="<?= BASE_URL ?>/admin/dashboard.php" method="POST" style="display: inline;" onsubmit="return confirm('Disable Task #<?= (int)($t['task_id'] ?? 0) ?> and mark as CANCELLED?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="cancel_task">
                                                <input type="hidden" name="task_id" value="<?= (int)($t['task_id'] ?? 0) ?>">
                                                <button type="submit" class="ct-pill ct-pill--outline ct-pill--sm" style="font-size: 11px; padding: 4px 10px; color: #EF4444; border-color: rgba(239,68,68,0.4); cursor: pointer;">
                                                    Disable
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <!-- Reopen Button -->
                                            <form action="<?= BASE_URL ?>/admin/dashboard.php" method="POST" style="display: inline;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="reopen_task">
                                                <input type="hidden" name="task_id" value="<?= (int)($t['task_id'] ?? 0) ?>">
                                                <button type="submit" class="ct-pill ct-pill--outline ct-pill--sm" style="font-size: 11px; padding: 4px 10px; color: #10B981; border-color: rgba(16,185,129,0.4); cursor: pointer;">
                                                    Reopen
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <!-- Permanent Delete Button -->
                                        <form action="<?= BASE_URL ?>/admin/dashboard.php" method="POST" style="display: inline; margin-left: 4px;" onsubmit="return confirm('Permanently delete Task #<?= (int)($t['task_id'] ?? 0) ?> from the database? This cannot be undone.');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_task">
                                            <input type="hidden" name="task_id" value="<?= (int)($t['task_id'] ?? 0) ?>">
                                            <button type="submit" class="ct-pill ct-pill--danger ct-pill--sm" style="font-size: 11px; padding: 4px 10px; border: none; cursor: pointer;">
                                                🗑️ Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- 4. Two-Column Moderation: Student Account Governance & Category Breakdown -->
        <div class="admin-two-col-grid">
            <!-- Left Card: Student Account Governance (Activate / Deactivate Buttons!) -->
            <div class="ct-card sr">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--line); padding-bottom: 14px;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <h3 style="font-size: 1.22rem; font-weight: 800; color: var(--ink); margin: 0;">
                                👥 Student Governance
                            </h3>
                            <span style="background: rgba(230,194,122,0.25); color: #7A5A1E; font-size: 0.72rem; font-weight: 800; padding: 2px 7px; border-radius: 999px;">
                                Quick Toggle
                            </span>
                        </div>
                        <p style="font-size: 0.8rem; color: var(--muted-dark); margin: 2px 0 0 0;">Toggle student account status</p>
                    </div>
                    <a href="<?= BASE_URL ?>/admin/users.php" class="ct-pill ct-pill--dark ct-pill--sm">
                        All Users
                    </a>
                </div>

                <?php if (empty($recent_students)): ?>
                    <div style="text-align: center; padding: 32px 16px; background: #FAF8F4; border-radius: 14px;">
                        <p style="color: var(--muted-dark); font-size: 0.88rem; margin: 0;">No student accounts registered yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="ct-table">
                            <thead>
                                <tr>
                                    <th>#ID</th>
                                    <th>Student</th>
                                    <th>Status</th>
                                    <th style="text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_students as $st): ?>
                                    <?php $isActive = strtoupper($st['account_status'] ?? 'ACTIVE') === 'ACTIVE'; ?>
                                    <tr>
                                        <td style="font-family: monospace; color: var(--muted-dark); font-size: 0.85rem;">
                                            #<?= (int)($st['user_id'] ?? 0) ?>
                                        </td>
                                        <td>
                                            <div style="font-weight: 700; color: var(--ink); font-size: 0.9rem;">
                                                <?= e($st['full_name'] ?? 'Student') ?>
                                            </div>
                                            <div style="font-size: 0.75rem; color: var(--muted-dark);">
                                                <?= e($st['email'] ?? '') ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="status-badge <?= $isActive ? 'status-open' : 'status-cancelled' ?>" style="font-size: 10px;">
                                                <?= $isActive ? 'ACTIVE' : 'DEACTIVATED' ?>
                                            </span>
                                        </td>
                                        <td style="text-align: right;">
                                            <form action="<?= BASE_URL ?>/admin/dashboard.php" method="POST" style="display: inline;" onsubmit="return confirm('Toggle status for <?= e($st['full_name'] ?? '') ?>?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="toggle_user">
                                                <input type="hidden" name="user_id" value="<?= (int)($st['user_id'] ?? 0) ?>">
                                                <input type="hidden" name="status" value="<?= $isActive ? 'DEACTIVATED' : 'ACTIVE' ?>">
                                                <button type="submit" class="ct-pill <?= $isActive ? 'ct-pill--danger' : 'ct-pill--gold' ?> ct-pill--sm" style="font-size: 10px; padding: 3px 8px; border: none; cursor: pointer;">
                                                    <?= $isActive ? 'Deactivate' : 'Activate' ?>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right Card: Tasks Per Category Volume Breakdown -->
            <div class="ct-card sr">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--line); padding-bottom: 14px;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <h3 style="font-size: 1.22rem; font-weight: 800; color: var(--ink); margin: 0;">
                                📁 Category Distribution
                            </h3>
                            <span style="background: rgba(148,163,184,0.2); color: var(--ink); font-size: 0.72rem; font-weight: 800; padding: 2px 7px; border-radius: 999px;">
                                GROUP BY
                            </span>
                        </div>
                        <p style="font-size: 0.8rem; color: var(--muted-dark); margin: 2px 0 0 0;">Volume and total bounty per category</p>
                    </div>
                    <a href="<?= BASE_URL ?>/admin/categories.php" class="ct-pill ct-pill--dark ct-pill--sm">
                        Manage
                    </a>
                </div>

                <?php if (empty($category_stats)): ?>
                    <div style="text-align: center; padding: 32px 16px; background: #FAF8F4; border-radius: 14px;">
                        <p style="color: var(--muted-dark); font-size: 0.88rem; margin: 0;">No categories registered.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="ct-table">
                            <thead>
                                <tr>
                                    <th>Category</th>
                                    <th>Tasks</th>
                                    <th style="text-align: right;">Total Bounty</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($category_stats, 0, 5) as $cat): ?>
                                    <tr>
                                        <td>
                                            <strong style="color: var(--ink); font-size: 0.9rem;"><?= e($cat['category_name'] ?? 'Category') ?></strong>
                                        </td>
                                        <td style="color: var(--muted-dark); font-size: 0.88rem;">
                                            <?= (int)($cat['task_count'] ?? 0) ?> tasks
                                        </td>
                                        <td style="text-align: right; font-weight: 800; color: var(--ink); font-size: 0.92rem;">
                                            ৳<?= number_format((float)($cat['total_budget'] ?? 0), 0) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 5. Recent Administrative Activities Audit Log -->
        <div class="ct-card sr" style="margin-bottom: 28px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--line); padding-bottom: 14px; flex-wrap: wrap; gap: 12px;">
                <div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--ink); margin: 0;">
                            🛡️ Recent Administrative Activities
                        </h3>
                        <span style="background: rgba(230,194,122,0.25); color: #7A5A1E; font-size: 0.72rem; font-weight: 800; padding: 2px 7px; border-radius: 999px;">
                            Audit Trail
                        </span>
                    </div>
                    <p style="font-size: 0.8rem; color: var(--muted-dark); margin: 2px 0 0 0;">
                        Live audit log recording governance operations, user updates, and administrative interventions
                    </p>
                </div>
            </div>

            <?php if (empty($recent_logs)): ?>
                <div style="text-align: center; padding: 32px 16px; background: #FAF8F4; border-radius: 14px;">
                    <p style="color: var(--muted-dark); font-size: 0.88rem; margin: 0;">No administrative activities recorded yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="ct-table">
                        <thead>
                            <tr>
                                <th>Timestamp</th>
                                <th>Administrator</th>
                                <th>Action</th>
                                <th>Target</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_logs as $log): ?>
                                <tr>
                                    <td style="font-size: 0.78rem; color: var(--muted-dark); white-space: nowrap;">
                                        <?= date('M d, H:i', strtotime($log['created_at'] ?? date('Y-m-d H:i:s'))) ?>
                                    </td>
                                    <td>
                                        <strong style="color: var(--ink); font-size: 0.88rem;">
                                            <?= e($log['admin_name'] ?? 'Admin') ?>
                                        </strong>
                                    </td>
                                    <td>
                                        <span class="ct-pill ct-pill--dark ct-pill--sm" style="font-size: 10px; font-weight: 700; padding: 2px 8px;">
                                            <?= e($log['action'] ?? 'ACTION') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span style="font-size: 0.82rem; font-family: monospace; color: var(--ink); font-weight: 700;">
                                            <?= e($log['target_type'] ?? 'SYSTEM') ?> #<?= (int)($log['target_id'] ?? 0) ?>
                                        </span>
                                    </td>
                                    <td style="font-size: 0.84rem; color: var(--muted-dark); max-width: 320px;">
                                        <?= e($log['details'] ?? '') ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- 6. DBMS Stored Procedure Inspector (Sleek Collapsible/Card) -->
        <div class="ct-card sr">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid var(--line); padding-bottom: 14px; flex-wrap: wrap; gap: 10px;">
                <div>
                    <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--ink); margin: 0; display: flex; align-items: center; gap: 6px;">
                        <span>⚙️</span> DBMS Stored Procedure Verification
                    </h3>
                    <p style="font-size: 0.8rem; color: var(--muted-dark); margin: 2px 0 0 0;">
                        Execute <code>CALL GetTaskStatistics(p_task_id)</code> for DBMS coursework grading &amp; verification
                    </p>
                </div>
            </div>

            <form action="<?= BASE_URL ?>/admin/dashboard.php" method="GET" style="display: flex; gap: 10px; max-width: 500px; margin-bottom: 16px;">
                <input 
                    type="number" 
                    name="lookup_task_id" 
                    class="form-control" 
                    placeholder="Enter Task ID (e.g. 1)" 
                    value="<?= ($proc_task_id > 0) ? e($proc_task_id) : '' ?>"
                    min="1" 
                    required
                    style="height: 42px;"
                >
                <button type="submit" class="ct-pill ct-pill--gold ct-pill--sm" style="white-space: nowrap; border: none; height: 42px; padding: 0 16px;">
                    Execute Procedure
                </button>
            </form>

            <?php if ($proc_error): ?>
                <div class="flash-alert flash-warning" style="font-size: 0.85rem; margin: 0;">
                    <?= e($proc_error) ?>
                </div>
            <?php elseif ($proc_result): ?>
                <div style="background: #FAF8F4; border-radius: 12px; padding: 16px; border-left: 4px solid var(--gold);">
                    <div style="font-weight: 800; color: var(--ink); margin-bottom: 8px; font-size: 0.92rem;">
                        Procedure Result for Task #<?= e($proc_task_id) ?>:
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; font-size: 0.85rem;">
                        <div><strong style="color: var(--ink);">Title:</strong> <?= e($proc_result['task_title'] ?? 'N/A') ?></div>
                        <div><strong style="color: var(--ink);">Status:</strong> <?= e($proc_result['task_status'] ?? 'N/A') ?></div>
                        <div><strong style="color: var(--ink);">Total Applications:</strong> <?= (int)($proc_result['total_applications'] ?? 0) ?></div>
                        <div><strong style="color: var(--ink);">Pending:</strong> <?= (int)($proc_result['pending_applications'] ?? 0) ?></div>
                        <div><strong style="color: var(--ink);">Accepted:</strong> <?= (int)($proc_result['accepted_applications'] ?? 0) ?></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>

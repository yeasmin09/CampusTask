<?php
/**
 * CampusTask - Admin Task Moderation
 * 
 * Midnight Navy + Champagne Gold Theme
 * Admin sidebar layout, filter dock, aggregate stat cards & moderation table
 */

$page_title = 'Task Moderation';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Strict backend check: Only ADMIN can access
require_admin();

// 1. Process Moderation Actions (POST: Cancel, Reopen, or Delete)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!validate_csrf()) {
        set_flash('error', 'Security verification failed (invalid CSRF token). Please try again.');
        redirect('admin/tasks.php');
    }

    $action = $_POST['action'] ?? '';
    $task_id = (int)($_POST['task_id'] ?? 0);

    if ($task_id <= 0) {
        set_flash('error', 'Invalid task specified.');
        redirect('admin/tasks.php');
    }

    // ACTION: DISABLE / CANCEL TASK
    if ($action === 'cancel') {
        try {
            $cancel_stmt = $pdo->prepare('UPDATE tasks SET status = "CANCELLED" WHERE task_id = :id');
            $cancel_stmt->execute([':id' => $task_id]);

            log_admin_activity('CANCEL_TASK', 'TASK', $task_id, "Disabled and marked task #{$task_id} as CANCELLED");
            set_flash('success', "Task #{$task_id} has been disabled and marked as CANCELLED.");
            redirect('admin/tasks.php');
        } catch (Throwable $e) {
            set_flash('error', 'Error disabling task: ' . $e->getMessage());
            redirect('admin/tasks.php');
        }
    }

    // ACTION: RE-OPEN TASK
    elseif ($action === 'reopen') {
        try {
            $reopen_stmt = $pdo->prepare('UPDATE tasks SET status = "OPEN" WHERE task_id = :id');
            $reopen_stmt->execute([':id' => $task_id]);

            log_admin_activity('REOPEN_TASK', 'TASK', $task_id, "Reopened task #{$task_id} to OPEN status");
            set_flash('success', "Task #{$task_id} has been reopened with OPEN status.");
            redirect('admin/tasks.php');
        } catch (Throwable $e) {
            set_flash('error', 'Error reopening task: ' . $e->getMessage());
            redirect('admin/tasks.php');
        }
    }

    // ACTION: DELETE TASK
    elseif ($action === 'delete') {
        try {
            $del_stmt = $pdo->prepare('DELETE FROM tasks WHERE task_id = :id');
            $del_stmt->execute([':id' => $task_id]);

            log_admin_activity('DELETE_TASK', 'TASK', $task_id, "Permanently deleted task #{$task_id} and all associated bids");
            set_flash('success', "Task #{$task_id} and all associated proposals have been permanently deleted.");
            redirect('admin/tasks.php');
        } catch (Throwable $e) {
            set_flash('error', 'Error deleting task: ' . $e->getMessage());
            redirect('admin/tasks.php');
        }
    }
}

// 2. Fetch High-Level Moderation Statistics (Live SQL Aggregates)
$stats_sql = '
    SELECT 
        COUNT(*) AS total_tasks,
        SUM(CASE WHEN status = "OPEN" THEN 1 ELSE 0 END) AS open_tasks,
        SUM(CASE WHEN status = "IN_PROGRESS" THEN 1 ELSE 0 END) AS in_progress_tasks,
        SUM(CASE WHEN status = "COMPLETED" THEN 1 ELSE 0 END) AS completed_tasks,
        SUM(CASE WHEN status = "CANCELLED" THEN 1 ELSE 0 END) AS cancelled_tasks,
        COALESCE(ROUND(AVG(CASE WHEN status != "CANCELLED" THEN budget ELSE NULL END), 2), 0.00) AS avg_budget,
        COALESCE(SUM(CASE WHEN status != "CANCELLED" THEN budget ELSE 0 END), 0.00) AS total_budget
    FROM tasks
';
$stats = $pdo->query($stats_sql)->fetch();

// 3. Search, Filter, and Sort Controls
$categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_id ASC')->fetchAll();

$search = trim($_GET['search'] ?? '');
$category_id = (int)($_GET['category_id'] ?? 0);
$status_filter = trim($_GET['status'] ?? '');
$sort = trim($_GET['sort'] ?? 'id_asc');

$sort_whitelist = [
    'id_asc'        => 't.task_id ASC',
    'id_desc'       => 't.task_id DESC',
    'newest'        => 't.created_at DESC',
    'oldest'        => 't.created_at ASC',
    'budget_high'   => 't.budget DESC',
    'budget_low'    => 't.budget ASC',
    'deadline_near' => 't.deadline ASC',
    'title_az'      => 't.title ASC'
];
$order_by = $sort_whitelist[$sort] ?? 't.task_id ASC';

$where_clauses = [];
$params = [];

if ($search !== '') {
    $where_clauses[] = '(t.title LIKE :s1 OR t.description LIKE :s2 OR u.full_name LIKE :s3 OR u.email LIKE :s4)';
    $params[':s1'] = '%' . $search . '%';
    $params[':s2'] = '%' . $search . '%';
    $params[':s3'] = '%' . $search . '%';
    $params[':s4'] = '%' . $search . '%';
}

if ($category_id > 0) {
    $where_clauses[] = 't.category_id = :cat_id';
    $params[':cat_id'] = $category_id;
}

if ($status_filter !== '' && in_array($status_filter, ['OPEN', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'], true)) {
    $where_clauses[] = 't.status = :status';
    $params[':status'] = $status_filter;
}

$where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

$tasks_query = "
    SELECT 
        t.task_id,
        t.poster_id,
        t.title,
        t.budget,
        t.deadline,
        t.status,
        t.created_at,
        c.category_name,
        u.full_name AS poster_name,
        u.email AS poster_email,
        (SELECT COUNT(*) FROM applications a WHERE a.task_id = t.task_id) AS app_count
    FROM tasks t
    JOIN categories c ON t.category_id = c.category_id
    JOIN users u ON t.poster_id = u.user_id
    $where_sql
    ORDER BY $order_by
";

$stmt = $pdo->prepare($tasks_query);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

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
</style>

<!-- Admin Task Moderation Layout -->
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
                <a href="<?= BASE_URL ?>/admin/dashboard.php" class="dash-nav-link">
                    <span>📊</span> Dashboard
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/users.php" class="dash-nav-link">
                    <span>👥</span> User Governance
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/tasks.php" class="dash-nav-link active">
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
    </aside>

    <!-- Main Workspace Area -->
    <main class="dash-main">
        <!-- Header Banner -->
        <div class="sr" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 24px;">
            <div>
                <div style="font-size: 0.85rem; color: var(--gold); font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 4px;">
                    Marketplace Moderation
                </div>
                <h1 style="font-size: clamp(1.6rem, 3vw, 2.2rem); font-weight: 800; color: var(--white); margin: 0;">
                    Task Supervision &amp; Moderation
                </h1>
                <p style="font-size: 0.88rem; color: var(--muted); margin: 4px 0 0 0;">
                    Audit listings, inspect student agreements, disable violations, and permanently delete tasks.
                </p>
            </div>
            <a href="<?= BASE_URL ?>/admin/dashboard.php" class="ct-pill ct-pill--dark ct-pill--sm">
                &larr; Admin Overview
            </a>
        </div>

        <!-- 4 KPI Stat Cards -->
        <div class="stat-cards-grid sr sr-stagger" style="margin-bottom: 24px;">
            <div class="ct-stat-card stat-gold">
                <div class="ct-stat-number" data-count="<?= (int)($stats['total_tasks'] ?? 0) ?>"><?= (int)($stats['total_tasks'] ?? 0) ?></div>
                <div class="ct-stat-label">Total Listings Posted</div>
            </div>
            <div class="ct-stat-card stat-ivory">
                <div class="ct-stat-number" data-count="<?= (int)($stats['open_tasks'] ?? 0) ?>"><?= (int)($stats['open_tasks'] ?? 0) ?></div>
                <div class="ct-stat-label">Open for Bidding</div>
            </div>
            <div class="ct-stat-card stat-rose">
                <div class="ct-stat-number" data-count="<?= (int)($stats['in_progress_tasks'] ?? 0) ?>"><?= (int)($stats['in_progress_tasks'] ?? 0) ?></div>
                <div class="ct-stat-label">Active / In Progress</div>
            </div>
            <div class="ct-stat-card stat-steel">
                <div class="ct-stat-number" data-count="<?= (int)($stats['cancelled_tasks'] ?? 0) ?>"><?= (int)($stats['cancelled_tasks'] ?? 0) ?></div>
                <div class="ct-stat-label">Cancelled / Disabled</div>
            </div>
        </div>

        <!-- Search & Filter Bar in White Card -->
        <div class="ct-card sr" style="padding: 20px; margin-bottom: 24px;">
            <form action="<?= BASE_URL ?>/admin/tasks.php" method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)) auto auto; gap: 12px; align-items: flex-end;">
                <div>
                    <label class="form-label" style="font-size: 0.76rem;">Search Title / Student</label>
                    <input 
                        type="text" 
                        name="search" 
                        class="form-control" 
                        placeholder="Search keyword..." 
                        value="<?= e($search) ?>"
                        style="height: 42px;"
                    >
                </div>

                <div>
                    <label class="form-label" style="font-size: 0.76rem;">Category</label>
                    <select name="category_id" class="form-control" style="height: 42px;">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['category_id'] ?>" <?= $category_id === (int)$cat['category_id'] ? 'selected' : '' ?>>
                                <?= e($cat['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="form-label" style="font-size: 0.76rem;">Status</label>
                    <select name="status" class="form-control" style="height: 42px;">
                        <option value="">All Statuses</option>
                        <option value="OPEN" <?= $status_filter === 'OPEN' ? 'selected' : '' ?>>OPEN</option>
                        <option value="IN_PROGRESS" <?= $status_filter === 'IN_PROGRESS' ? 'selected' : '' ?>>IN_PROGRESS</option>
                        <option value="COMPLETED" <?= $status_filter === 'COMPLETED' ? 'selected' : '' ?>>COMPLETED</option>
                        <option value="CANCELLED" <?= $status_filter === 'CANCELLED' ? 'selected' : '' ?>>CANCELLED</option>
                    </select>
                </div>

                <div>
                    <label class="form-label" style="font-size: 0.76rem;">Sort By</label>
                    <select name="sort" class="form-control" style="height: 42px;">
                        <option value="id_asc" <?= $sort === 'id_asc' ? 'selected' : '' ?>>Task ID (Ascending: 1, 2, 3...)</option>
                        <option value="id_desc" <?= $sort === 'id_desc' ? 'selected' : '' ?>>Task ID (Descending)</option>
                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                        <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest First</option>
                        <option value="budget_high" <?= $sort === 'budget_high' ? 'selected' : '' ?>>Budget: High to Low</option>
                        <option value="budget_low" <?= $sort === 'budget_low' ? 'selected' : '' ?>>Budget: Low to High</option>
                    </select>
                </div>

                <div>
                    <button type="submit" class="ct-pill ct-pill--gold ct-pill--sm" style="height: 42px; padding: 0 18px; border: none; cursor: pointer;">
                        Apply Filter
                    </button>
                </div>

                <?php if ($search !== '' || $category_id > 0 || $status_filter !== ''): ?>
                    <div>
                        <a href="<?= BASE_URL ?>/admin/tasks.php" class="ct-pill ct-pill--dark ct-pill--sm" style="height: 42px; padding: 0 14px; display: inline-flex; align-items: center;">
                            Reset
                        </a>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <!-- Task Moderation Table -->
        <div class="ct-card sr">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--line); padding-bottom: 14px;">
                <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--ink); margin: 0;">
                    Task Moderation Directory (<?= count($tasks) ?>)
                </h3>
            </div>

            <?php if (empty($tasks)): ?>
                <div style="text-align: center; padding: 42px 16px; background: #FAF8F4; border-radius: 14px;">
                    <p style="color: var(--muted-dark); font-size: 0.95rem; margin: 0;">No tasks found matching filter criteria.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="ct-table">
                        <thead>
                            <tr>
                                <th>Task ID &amp; Title</th>
                                <th>Category</th>
                                <th>Client Poster</th>
                                <th>Bounty</th>
                                <th>Status</th>
                                <th>Proposals</th>
                                <th style="text-align: right;">Moderation Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tasks as $t): ?>
                                <?php 
                                    $st = strtoupper($t['status'] ?? 'OPEN'); 
                                    $sClass = $st === 'OPEN' ? 'status-open' : ($st === 'COMPLETED' ? 'status-completed' : ($st === 'IN_PROGRESS' ? 'status-in-progress' : 'status-cancelled'));
                                ?>
                                <tr>
                                    <td style="max-width: 260px;">
                                        <div style="font-size: 0.72rem; font-family: monospace; color: var(--muted-dark); font-weight: 700;">
                                            #<?= (int)($t['task_id'] ?? 0) ?>
                                        </div>
                                        <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= (int)($t['task_id'] ?? 0) ?>" target="_blank" style="font-weight: 700; color: var(--ink); text-decoration: none; display: block; line-height: 1.35; margin-bottom: 3px;">
                                            <?= e($t['title'] ?? 'Task') ?>
                                        </a>
                                        <div style="font-size: 0.74rem; color: var(--muted-dark);">
                                            Due: <?= date('M d, Y', strtotime($t['deadline'] ?? date('Y-m-d'))) ?> &bull; Posted <?= date('M d, Y', strtotime($t['created_at'] ?? date('Y-m-d'))) ?>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="category-tag">
                                            <?= e($t['category_name'] ?? 'General') ?>
                                        </span>
                                    </td>

                                    <td>
                                        <strong style="color: var(--ink); font-size: 0.88rem;"><?= e($t['poster_name'] ?? 'Student') ?></strong>
                                        <div style="font-size: 0.73rem; color: var(--muted-dark);"><?= e($t['poster_email'] ?? '') ?></div>
                                    </td>

                                    <td style="font-weight: 800; color: var(--ink); font-size: 1rem;">
                                        ৳<?= number_format((float)($t['budget'] ?? 0), 0) ?>
                                    </td>

                                    <td>
                                        <span class="status-badge <?= $sClass ?>">
                                            <?= e($st) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="ct-pill ct-pill--dark ct-pill--sm" style="font-size: 10px; padding: 3px 8px;">
                                            <?= (int)($t['app_count'] ?? 0) ?> bids
                                        </span>
                                    </td>

                                    <!-- Working Moderation Buttons! -->
                                    <td style="text-align: right; white-space: nowrap;">
                                        <?php if ($st !== 'CANCELLED'): ?>
                                            <form action="<?= BASE_URL ?>/admin/tasks.php" method="POST" style="display: inline;" onsubmit="return confirm('Disable Task #<?= (int)($t['task_id'] ?? 0) ?> and mark as CANCELLED?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="cancel">
                                                <input type="hidden" name="task_id" value="<?= (int)($t['task_id'] ?? 0) ?>">
                                                <button type="submit" class="ct-pill ct-pill--outline ct-pill--sm" style="font-size: 11px; padding: 4px 10px; color: #EF4444; border-color: rgba(239,68,68,0.4); cursor: pointer;">
                                                    Disable
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <form action="<?= BASE_URL ?>/admin/tasks.php" method="POST" style="display: inline;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="reopen">
                                                <input type="hidden" name="task_id" value="<?= (int)($t['task_id'] ?? 0) ?>">
                                                <button type="submit" class="ct-pill ct-pill--outline ct-pill--sm" style="font-size: 11px; padding: 4px 10px; color: #10B981; border-color: rgba(16,185,129,0.4); cursor: pointer;">
                                                    Reopen
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <form action="<?= BASE_URL ?>/admin/tasks.php" method="POST" style="display: inline; margin-left: 4px;" onsubmit="return confirm('Permanently delete Task #<?= (int)($t['task_id'] ?? 0) ?>? This cannot be undone.');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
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
    </main>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>

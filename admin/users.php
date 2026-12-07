<?php
/**
 * CampusTask - Admin User Management & Governance
 * 
 * Midnight Navy + Champagne Gold Theme
 * User directory, view details modal, edit user info, add new student/admin, status toggle
 */

$page_title = 'User Management';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Strict backend check: Only ADMIN can access
require_admin();

$errors = [];

// Handle POST Requests (Status Toggle, Create User, Edit User)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!validate_csrf()) {
        set_flash('error', 'Security verification failed (invalid CSRF token). Please try again.');
        redirect('admin/users.php');
    }

    $action = $_POST['action'] ?? '';

    // ACTION 1: TOGGLE STATUS (ACTIVATE / DEACTIVATE)
    if (in_array($action, ['activate', 'deactivate'], true)) {
        $target_id = (int)($_POST['user_id'] ?? 0);

        if ($target_id <= 0) {
            set_flash('error', 'Invalid request parameters.');
            redirect('admin/users.php');
        }

        // Safety Rule 1: Admin cannot deactivate their own account
        if ($target_id === current_user_id() && $action === 'deactivate') {
            set_flash('error', 'You cannot deactivate your own administrative account.');
            redirect('admin/users.php');
        }

        // Query target user
        $stmt = $pdo->prepare('SELECT user_id, full_name, email, role, account_status FROM users WHERE user_id = :id LIMIT 1');
        $stmt->execute([':id' => $target_id]);
        $target_user = $stmt->fetch();

        if (!$target_user) {
            set_flash('error', 'User not found.');
            redirect('admin/users.php');
        }

        // Safety Rule 2: Cannot deactivate another admin
        if ($target_user['role'] === 'ADMIN' && $action === 'deactivate') {
            set_flash('error', 'Administrators cannot deactivate other administrator accounts.');
            redirect('admin/users.php');
        }

        $new_status = ($action === 'activate') ? 'ACTIVE' : 'DEACTIVATED';
        $update_stmt = $pdo->prepare('UPDATE users SET account_status = :status WHERE user_id = :id');
        $update_stmt->execute([
            ':status' => $new_status,
            ':id'     => $target_id
        ]);

        log_admin_activity('TOGGLE_USER_STATUS', 'USER', $target_id, "Changed account status to {$new_status} for {$target_user['full_name']} (#{$target_id})");

        $status_label = ($new_status === 'ACTIVE') ? 'activated' : 'deactivated';
        set_flash('success', "User '{$target_user['full_name']}' has been successfully {$status_label}.");
        redirect('admin/users.php');
    }

    // ACTION 2: CREATE NEW USER (STUDENT OR ADMIN)
    elseif ($action === 'create_user') {
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = strtoupper(trim($_POST['role'] ?? 'STUDENT'));
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';
        $department = trim($_POST['department'] ?? '');
        $student_id = trim($_POST['student_id'] ?? '');
        $academic_level = trim($_POST['academic_level'] ?? 'Undergraduate');

        if ($full_name === '') {
            $errors[] = 'Full name is required.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'A valid university email address is required.';
        }
        if (!in_array($role, ['STUDENT', 'ADMIN'], true)) {
            $role = 'STUDENT';
        }
        if ($password === '' || strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters long.';
        }
        if ($password !== $password_confirm) {
            $errors[] = 'Password confirmation does not match.';
        }

        // Check duplicate email
        if (empty($errors)) {
            $chk = $pdo->prepare('SELECT user_id FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
            $chk->execute([':email' => $email]);
            if ($chk->fetch()) {
                $errors[] = 'This email address is already registered in the system.';
            } else {
                try {
                    $password_hash = password_hash($password, PASSWORD_BCRYPT);
                    $ins_user = $pdo->prepare('
                        INSERT INTO users (full_name, email, password_hash, role, account_status, created_at)
                        VALUES (:full_name, :email, :password_hash, :role, "ACTIVE", NOW())
                    ');
                    $ins_user->execute([
                        ':full_name'     => $full_name,
                        ':email'         => $email,
                        ':password_hash' => $password_hash,
                        ':role'          => $role
                    ]);
                    $new_id = (int)$pdo->lastInsertId();

                    // If student, insert corresponding profile
                    if ($role === 'STUDENT' && $new_id > 0) {
                        $ins_prof = $pdo->prepare('
                            INSERT INTO profiles (user_id, student_id, department, academic_level, created_at)
                            VALUES (:user_id, :student_id, :department, :academic_level, NOW())
                        ');
                        $ins_prof->execute([
                            ':user_id'        => $new_id,
                            ':student_id'     => $student_id ?: null,
                            ':department'     => $department ?: null,
                            ':academic_level' => $academic_level ?: 'Undergraduate'
                        ]);
                    }

                    log_admin_activity('CREATE_USER', 'USER', $new_id, "Created new {$role} account for {$full_name} ({$email})");
                    set_flash('success', "New {$role} account for '{$full_name}' was created successfully!");
                    redirect('admin/users.php');
                } catch (Throwable $e) {
                    $errors[] = 'Database error creating user: ' . $e->getMessage();
                }
            }
        }
    }

    // ACTION 3: EDIT USER INFORMATION
    elseif ($action === 'edit_user') {
        $target_id = (int)($_POST['user_id'] ?? 0);
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = strtoupper(trim($_POST['role'] ?? 'STUDENT'));
        $department = trim($_POST['department'] ?? '');
        $student_id = trim($_POST['student_id'] ?? '');
        $academic_level = trim($_POST['academic_level'] ?? 'Undergraduate');

        if ($target_id <= 0) {
            $errors[] = 'Invalid user ID specified.';
        }
        if ($full_name === '') {
            $errors[] = 'Full name is required.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'A valid email address is required.';
        }
        if (!in_array($role, ['STUDENT', 'ADMIN'], true)) {
            $role = 'STUDENT';
        }

        // Safety: Admin cannot demote themselves to student
        if ($target_id === current_user_id() && $role !== 'ADMIN') {
            $errors[] = 'You cannot demote your own administrative role.';
        }

        // Check email uniqueness if changed
        if (empty($errors)) {
            $chk = $pdo->prepare('SELECT user_id FROM users WHERE LOWER(email) = LOWER(:email) AND user_id != :id LIMIT 1');
            $chk->execute([':email' => $email, ':id' => $target_id]);
            if ($chk->fetch()) {
                $errors[] = 'This email address is already in use by another user.';
            } else {
                try {
                    // Update users table
                    $up_u = $pdo->prepare('UPDATE users SET full_name = :full_name, email = :email, role = :role WHERE user_id = :id');
                    $up_u->execute([
                        ':full_name' => $full_name,
                        ':email'     => $email,
                        ':role'      => $role,
                        ':id'        => $target_id
                    ]);

                    // Update or insert profiles table for students
                    $chk_prof = $pdo->prepare('SELECT profile_id FROM profiles WHERE user_id = :id LIMIT 1');
                    $chk_prof->execute([':id' => $target_id]);
                    $exists_prof = $chk_prof->fetch();

                    if ($exists_prof) {
                        $up_p = $pdo->prepare('UPDATE profiles SET student_id = :student_id, department = :department, academic_level = :academic_level WHERE user_id = :id');
                        $up_p->execute([
                            ':student_id'     => $student_id ?: null,
                            ':department'     => $department ?: null,
                            ':academic_level' => $academic_level ?: 'Undergraduate',
                            ':id'             => $target_id
                        ]);
                    } else {
                        $ins_p = $pdo->prepare('INSERT INTO profiles (user_id, student_id, department, academic_level, created_at) VALUES (:id, :student_id, :department, :academic_level, NOW())');
                        $ins_p->execute([
                            ':id'             => $target_id,
                            ':student_id'     => $student_id ?: null,
                            ':department'     => $department ?: null,
                            ':academic_level' => $academic_level ?: 'Undergraduate'
                        ]);
                    }

                    log_admin_activity('EDIT_USER', 'USER', $target_id, "Updated details for user #{$target_id} ({$full_name})");
                    set_flash('success', "User #{$target_id} ('{$full_name}') was updated successfully!");
                    redirect('admin/users.php');
                } catch (Throwable $e) {
                    $errors[] = 'Database error updating user: ' . $e->getMessage();
                }
            }
        }
    }
}

// Search and Filtering Parameters (GET Request)
$search = trim($_GET['search'] ?? '');
$role_filter = trim($_GET['role'] ?? '');
$status_filter = trim($_GET['status'] ?? '');
$sort = trim($_GET['sort'] ?? 'id_asc');

// Base Query with Task, Application, and Extended Profile details
$sql = "
    SELECT 
        u.user_id,
        u.full_name,
        u.email,
        u.role,
        u.account_status,
        u.created_at,
        p.student_id,
        p.department,
        p.academic_level,
        p.university_name,
        p.academic_year,
        p.bio,
        p.skills,
        (SELECT COUNT(*) FROM tasks t WHERE t.poster_id = u.user_id) AS task_count,
        (SELECT COUNT(*) FROM applications a WHERE a.applicant_id = u.user_id) AS application_count
    FROM users u
    LEFT JOIN profiles p ON u.user_id = p.user_id
    WHERE 1=1
";

$params = [];

if ($search !== '') {
    $sql .= " AND (u.full_name LIKE :search OR u.email LIKE :search OR p.student_id LIKE :search OR p.department LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

if (in_array($role_filter, ['STUDENT', 'ADMIN'], true)) {
    $sql .= " AND u.role = :role";
    $params[':role'] = $role_filter;
}

if (in_array($status_filter, ['ACTIVE', 'DEACTIVATED'], true)) {
    $sql .= " AND u.account_status = :status";
    $params[':status'] = $status_filter;
}

$sort_columns = [
    'id_asc'       => 'u.user_id ASC',
    'id_desc'      => 'u.user_id DESC',
    'newest'       => 'u.created_at DESC',
    'oldest'       => 'u.created_at ASC',
    'name_asc'     => 'u.full_name ASC',
    'name_desc'    => 'u.full_name DESC',
    'tasks'        => 'task_count DESC',
    'applications' => 'application_count DESC',
];

$order_by = $sort_columns[$sort] ?? 'u.user_id ASC';
$sql .= " ORDER BY " . $order_by;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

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

<!-- Admin Layout Grid -->
<div class="dash-layout" style="margin-top: 15px; margin-bottom: 60px;">
    <!-- Dark Deep Sidebar -->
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
                <a href="<?= BASE_URL ?>/admin/users.php" class="dash-nav-link active">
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
                    <span>📄</span> Proposals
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
        <!-- Page Header & Action Cluster -->
        <div class="sr" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
            <div>
                <div style="font-size: 0.85rem; color: var(--gold); font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 4px;">
                    User Governance
                </div>
                <h1 style="font-size: clamp(1.6rem, 3vw, 2.2rem); font-weight: 800; color: var(--white); margin: 0;">
                    User Directory &amp; Governance
                </h1>
                <p style="color: var(--muted); font-size: 0.88rem; margin: 4px 0 0 0;">
                    Inspect student profiles, update credentials, add new users, and govern account access.
                </p>
            </div>
            <div style="display: flex; gap: 10px;">
                <button type="button" id="btnOpenAddUser" class="ct-pill ct-pill--gold" style="border: none; cursor: pointer; box-shadow: 0 4px 14px rgba(230,194,122,0.35);">
                    <span>+</span> Add New User
                </button>
                <a href="<?= BASE_URL ?>/admin/dashboard.php" class="ct-pill ct-pill--dark ct-pill--sm">
                    &larr; Overview
                </a>
            </div>
        </div>

        <!-- Error Alerts -->
        <?php if (!empty($errors)): ?>
            <div class="ct-card sr" style="background: rgba(239, 68, 68, 0.1); border-color: rgba(239, 68, 68, 0.4); margin-bottom: 24px; padding: 16px 20px;">
                <div style="font-weight: 700; color: #EF4444; margin-bottom: 4px;">Please review:</div>
                <ul style="margin: 0; padding-left: 20px; color: #FCA5A5; font-size: 0.88rem;">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Filter Bar inside White Card -->
        <div class="ct-card sr" style="padding: 20px; margin-bottom: 24px;">
            <form action="<?= BASE_URL ?>/admin/users.php" method="GET">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)) auto auto; gap: 12px; align-items: flex-end;">
                    <div>
                        <label class="form-label" style="font-size: 0.76rem;">Search Name / Email / ID</label>
                        <input 
                            type="text" 
                            name="search" 
                            class="form-control" 
                            placeholder="Keyword..." 
                            value="<?= e($search) ?>"
                            style="height: 42px;"
                        >
                    </div>

                    <div>
                        <label class="form-label" style="font-size: 0.76rem;">Role</label>
                        <select name="role" class="form-control" style="height: 42px;">
                            <option value="">All Roles</option>
                            <option value="STUDENT" <?= ($role_filter === 'STUDENT') ? 'selected' : '' ?>>Students</option>
                            <option value="ADMIN" <?= ($role_filter === 'ADMIN') ? 'selected' : '' ?>>Admins</option>
                        </select>
                    </div>

                    <div>
                        <label class="form-label" style="font-size: 0.76rem;">Status</label>
                        <select name="status" class="form-control" style="height: 42px;">
                            <option value="">All Statuses</option>
                            <option value="ACTIVE" <?= ($status_filter === 'ACTIVE') ? 'selected' : '' ?>>Active</option>
                            <option value="DEACTIVATED" <?= ($status_filter === 'DEACTIVATED') ? 'selected' : '' ?>>Deactivated</option>
                        </select>
                    </div>

                    <div>
                        <label class="form-label" style="font-size: 0.76rem;">Sort By</label>
                        <select name="sort" class="form-control" style="height: 42px;">
                            <option value="id_asc" <?= ($sort === 'id_asc') ? 'selected' : '' ?>>ID (Ascending #1, #2...)</option>
                            <option value="id_desc" <?= ($sort === 'id_desc') ? 'selected' : '' ?>>ID (Descending)</option>
                            <option value="newest" <?= ($sort === 'newest') ? 'selected' : '' ?>>Newest First</option>
                            <option value="oldest" <?= ($sort === 'oldest') ? 'selected' : '' ?>>Oldest First</option>
                            <option value="name_asc" <?= ($sort === 'name_asc') ? 'selected' : '' ?>>Name (A → Z)</option>
                            <option value="name_desc" <?= ($sort === 'name_desc') ? 'selected' : '' ?>>Name (Z → A)</option>
                            <option value="tasks" <?= ($sort === 'tasks') ? 'selected' : '' ?>>Most Tasks</option>
                            <option value="applications" <?= ($sort === 'applications') ? 'selected' : '' ?>>Most Proposals</option>
                        </select>
                    </div>

                    <div>
                        <button type="submit" class="ct-pill ct-pill--gold ct-pill--sm" style="height: 42px; border: none; padding: 0 18px; cursor: pointer;">
                            Apply Filter
                        </button>
                    </div>

                    <?php if ($search !== '' || $role_filter !== '' || $status_filter !== ''): ?>
                        <div>
                            <a href="<?= BASE_URL ?>/admin/users.php" class="ct-pill ct-pill--dark ct-pill--sm" style="height: 42px; padding: 0 14px; display: inline-flex; align-items: center;">
                                Reset
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Users Table in White Card -->
        <div class="ct-card sr">
            <div style="margin-bottom: 20px; border-bottom: 1px solid var(--line); padding-bottom: 14px; display: flex; justify-content: space-between; align-items: center;">
                <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--ink); margin: 0;">
                    Registered Accounts (<?= count($users) ?>)
                </h3>
            </div>

            <?php if (empty($users)): ?>
                <div style="text-align: center; padding: 48px 20px; background: #FAF8F4; border-radius: 16px;">
                    <div style="font-size: 2.2rem; margin-bottom: 10px;">👤</div>
                    <h4 style="font-size: 1.15rem; color: var(--ink); margin-bottom: 6px;">No accounts found</h4>
                    <p style="color: var(--muted-dark); font-size: 0.92rem; margin-bottom: 16px;">
                        No user accounts matched your query.
                    </p>
                    <a href="<?= BASE_URL ?>/admin/users.php" class="ct-pill ct-pill--dark ct-pill--sm">Clear Filters</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="ct-table">
                        <thead>
                            <tr>
                                <th>#ID</th>
                                <th>User Identity</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th style="text-align: center;">Tasks</th>
                                <th style="text-align: center;">Proposals</th>
                                <th>Joined</th>
                                <th style="text-align: right;">Governance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <?php 
                                    $is_active = (($u['account_status'] ?? 'ACTIVE') === 'ACTIVE');
                                    $is_self = ((int)($u['user_id'] ?? 0) === current_user_id());
                                ?>
                                <tr>
                                    <td style="font-family: monospace; color: var(--muted-dark); font-size: 0.88rem;">
                                        #<?= (int)($u['user_id'] ?? 0) ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <div class="ct-avatar-circle" style="width: 36px; height: 36px; font-size: 12px;">
                                                <?= strtoupper(mb_substr($u['full_name'] ?? 'U', 0, 1)) ?>
                                            </div>
                                            <div>
                                                <strong style="color: var(--ink); font-size: 0.92rem; display: block;">
                                                    <?= e($u['full_name'] ?? 'User') ?>
                                                </strong>
                                                <span style="font-size: 0.78rem; color: var(--muted-dark);">
                                                    <?= e($u['email'] ?? '') ?>
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if (($u['role'] ?? 'STUDENT') === 'ADMIN'): ?>
                                            <span class="user-badge admin-badge">Admin</span>
                                        <?php else: ?>
                                            <span class="user-badge student-badge">Student</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($is_active): ?>
                                            <span class="status-badge status-open">● Active</span>
                                        <?php else: ?>
                                            <span class="status-badge status-cancelled">✕ Deactivated</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: center; font-weight: 700; color: var(--ink);">
                                        <?= (int)($u['task_count'] ?? 0) ?>
                                    </td>
                                    <td style="text-align: center; font-weight: 700; color: var(--gold-text);">
                                        <?= (int)($u['application_count'] ?? 0) ?>
                                    </td>
                                    <td style="color: var(--muted-dark); font-size: 0.85rem; white-space: nowrap;">
                                        <?= date('M d, Y', strtotime($u['created_at'] ?? date('Y-m-d'))) ?>
                                    </td>
                                    <td style="text-align: right; white-space: nowrap;">
                                        <!-- View Details Button -->
                                        <button 
                                            type="button" 
                                            class="ct-pill ct-pill--outline ct-pill--sm btn-view-user"
                                            data-id="<?= (int)($u['user_id'] ?? 0) ?>"
                                            data-name="<?= e($u['full_name'] ?? 'User') ?>"
                                            data-email="<?= e($u['email'] ?? '') ?>"
                                            data-role="<?= e($u['role'] ?? 'STUDENT') ?>"
                                            data-status="<?= e($u['account_status'] ?? 'ACTIVE') ?>"
                                            data-joined="<?= date('M d, Y', strtotime($u['created_at'] ?? date('Y-m-d'))) ?>"
                                            data-studentid="<?= e($u['student_id'] ?? 'N/A') ?>"
                                            data-department="<?= e($u['department'] ?? 'Not specified') ?>"
                                            data-level="<?= e($u['academic_level'] ?? 'Undergraduate') ?>"
                                            data-year="<?= e($u['academic_year'] ?? 'N/A') ?>"
                                            data-university="<?= e($u['university_name'] ?? 'Ahsanullah University of Science and Technology') ?>"
                                            data-bio="<?= e($u['bio'] ?? 'No bio provided.') ?>"
                                            data-skills="<?= e($u['skills'] ?? 'None listed.') ?>"
                                            data-tasks="<?= (int)($u['task_count'] ?? 0) ?>"
                                            data-proposals="<?= (int)($u['application_count'] ?? 0) ?>"
                                            style="font-size: 11px; padding: 4px 8px; margin-right: 4px; cursor: pointer; color: var(--ink);"
                                        >
                                            View
                                        </button>

                                        <!-- Edit User Button -->
                                        <button 
                                            type="button" 
                                            class="ct-pill ct-pill--dark ct-pill--sm btn-edit-user"
                                            data-id="<?= (int)($u['user_id'] ?? 0) ?>"
                                            data-name="<?= e($u['full_name'] ?? 'User') ?>"
                                            data-email="<?= e($u['email'] ?? '') ?>"
                                            data-role="<?= e($u['role'] ?? 'STUDENT') ?>"
                                            data-department="<?= e($u['department'] ?? '') ?>"
                                            data-studentid="<?= e($u['student_id'] ?? '') ?>"
                                            data-level="<?= e($u['academic_level'] ?? 'Undergraduate') ?>"
                                            style="font-size: 11px; padding: 4px 8px; margin-right: 4px; cursor: pointer;"
                                        >
                                            Edit
                                        </button>

                                        <!-- Status Toggle Button -->
                                        <?php if ($is_self): ?>
                                            <span class="ct-tag" style="font-size: 10px;">Self</span>
                                        <?php elseif (($u['role'] ?? 'STUDENT') === 'ADMIN'): ?>
                                            <span style="font-size: 0.78rem; color: var(--muted-dark); font-style: italic;">Protected</span>
                                        <?php else: ?>
                                            <form action="<?= BASE_URL ?>/admin/users.php" method="POST" style="display: inline-block;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="user_id" value="<?= (int)($u['user_id'] ?? 0) ?>">
                                                <?php if ($is_active): ?>
                                                    <input type="hidden" name="action" value="deactivate">
                                                    <button 
                                                        type="submit" 
                                                        class="ct-pill ct-pill--dark ct-pill--sm"
                                                        style="color: #EF4444 !important; border-color: rgba(239, 68, 68, 0.4); font-size: 11px; padding: 4px 8px; cursor: pointer;"
                                                        onclick="return confirm('Deactivate student account for <?= e($u['full_name'] ?? 'this user') ?>? They will be unable to log in.');"
                                                    >
                                                        Deactivate
                                                    </button>
                                                <?php else: ?>
                                                    <input type="hidden" name="action" value="activate">
                                                    <button 
                                                        type="submit" 
                                                        class="ct-pill ct-pill--gold ct-pill--sm"
                                                        style="font-size: 11px; padding: 4px 8px; cursor: pointer;"
                                                        onclick="return confirm('Re-activate account for <?= e($u['full_name'] ?? 'this user') ?>?');"
                                                    >
                                                        Activate
                                                    </button>
                                                <?php endif; ?>
                                            </form>
                                        <?php endif; ?>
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

<!-- ==========================================
     MODAL 1: VIEW USER DETAILS
     ========================================== -->
<div id="viewUserModal" style="display: none; position: fixed; inset: 0; background: rgba(11, 16, 40, 0.75); backdrop-filter: blur(4px); z-index: 1000; align-items: center; justify-content: center; padding: 20px;">
    <div class="ct-card" style="max-width: 640px; width: 100%; max-height: 90vh; overflow-y: auto; background: #FFFFFF; border-radius: 18px; padding: 28px; box-shadow: 0 20px 50px rgba(0,0,0,0.3); border: 1px solid var(--line);">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1.5px solid var(--line); padding-bottom: 14px; margin-bottom: 18px;">
            <div>
                <span class="ct-tag" style="font-size: 0.72rem; margin-bottom: 4px;">USER PROFILE INSPECTION</span>
                <h3 id="viewModalTitle" style="font-size: 1.25rem; font-weight: 800; color: var(--ink); margin: 0;"></h3>
            </div>
            <button type="button" class="close-view-modal" style="background: none; border: none; font-size: 1.5rem; color: var(--muted-dark); cursor: pointer; padding: 0 4px; line-height: 1;">&times;</button>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; margin-bottom: 16px; background: #FAF9F6; border: 1px solid var(--line); border-radius: 12px; padding: 14px 16px; font-size: 0.88rem;">
            <div>
                <span style="color: var(--muted-dark); font-size: 0.74rem; text-transform: uppercase; display: block;">Email Address</span>
                <strong id="viewModalEmail" style="color: var(--ink);"></strong>
            </div>
            <div>
                <span style="color: var(--muted-dark); font-size: 0.74rem; text-transform: uppercase; display: block;">Role &bull; Status</span>
                <span id="viewModalRole"></span> &bull; <span id="viewModalStatus"></span>
            </div>
            <div>
                <span style="color: var(--muted-dark); font-size: 0.74rem; text-transform: uppercase; display: block;">Department</span>
                <strong id="viewModalDepartment" style="color: var(--ink);"></strong>
            </div>
            <div>
                <span style="color: var(--muted-dark); font-size: 0.74rem; text-transform: uppercase; display: block;">Student ID &bull; Academic Level</span>
                <strong id="viewModalStudentId" style="color: var(--ink); font-family: monospace;"></strong> &bull; <span id="viewModalLevel"></span>
            </div>
            <div>
                <span style="color: var(--muted-dark); font-size: 0.74rem; text-transform: uppercase; display: block;">Member Since</span>
                <span id="viewModalJoined" style="color: var(--ink);"></span>
            </div>
            <div>
                <span style="color: var(--muted-dark); font-size: 0.74rem; text-transform: uppercase; display: block;">Activity Record</span>
                <span id="viewModalActivity" style="color: var(--ink); font-weight: 700;"></span>
            </div>
        </div>

        <div style="margin-bottom: 16px;">
            <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--ink); text-transform: uppercase; margin-bottom: 4px;">
                Skills &amp; Competencies:
            </label>
            <div id="viewModalSkills" style="background: #FAF8F4; border: 1px solid var(--line); border-radius: 8px; padding: 10px 14px; font-size: 0.88rem; color: var(--ink);">
            </div>
        </div>

        <div style="margin-bottom: 20px;">
            <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--ink); text-transform: uppercase; margin-bottom: 4px;">
                About / Bio:
            </label>
            <div id="viewModalBio" style="background: #FAF8F4; border: 1px solid var(--line); border-radius: 8px; padding: 10px 14px; font-size: 0.88rem; color: var(--ink); line-height: 1.5; white-space: pre-line;">
            </div>
        </div>

        <div style="text-align: right;">
            <button type="button" class="ct-pill ct-pill--dark ct-pill--sm close-view-modal" style="padding: 8px 20px; cursor: pointer;">
                Close
            </button>
        </div>
    </div>
</div>

<!-- ==========================================
     MODAL 2: EDIT USER INFORMATION
     ========================================== -->
<div id="editUserModal" style="display: none; position: fixed; inset: 0; background: rgba(11, 16, 40, 0.75); backdrop-filter: blur(4px); z-index: 1000; align-items: center; justify-content: center; padding: 20px;">
    <div class="ct-card" style="max-width: 580px; width: 100%; max-height: 90vh; overflow-y: auto; background: #FFFFFF; border-radius: 18px; padding: 28px; box-shadow: 0 20px 50px rgba(0,0,0,0.3); border: 1px solid var(--line);">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1.5px solid var(--line); padding-bottom: 14px; margin-bottom: 18px;">
            <div>
                <span class="ct-tag" style="font-size: 0.72rem; margin-bottom: 4px;">ADMIN EDIT</span>
                <h3 id="editModalTitle" style="font-size: 1.25rem; font-weight: 800; color: var(--ink); margin: 0;">Edit User Information</h3>
            </div>
            <button type="button" class="close-edit-modal" style="background: none; border: none; font-size: 1.5rem; color: var(--muted-dark); cursor: pointer; padding: 0 4px; line-height: 1;">&times;</button>
        </div>

        <form action="<?= BASE_URL ?>/admin/users.php" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="edit_user">
            <input type="hidden" name="user_id" id="editUserId" value="">

            <div style="margin-bottom: 14px;">
                <label style="display: block; font-size: 0.82rem; font-weight: 700; color: var(--ink); margin-bottom: 4px;">
                    Full Name <span style="color: #EF4444;">*</span>
                </label>
                <input type="text" name="full_name" id="editFullName" class="form-control" required style="height: 40px;">
            </div>

            <div style="margin-bottom: 14px;">
                <label style="display: block; font-size: 0.82rem; font-weight: 700; color: var(--ink); margin-bottom: 4px;">
                    Email Address <span style="color: #EF4444;">*</span>
                </label>
                <input type="email" name="email" id="editEmail" class="form-control" required style="height: 40px;">
            </div>

            <div style="margin-bottom: 14px;">
                <label style="display: block; font-size: 0.82rem; font-weight: 700; color: var(--ink); margin-bottom: 4px;">
                    Role
                </label>
                <select name="role" id="editRole" class="form-control" style="height: 40px;">
                    <option value="STUDENT">STUDENT</option>
                    <option value="ADMIN">ADMIN</option>
                </select>
            </div>

            <!-- Student-Specific Extended Fields -->
            <div id="studentFields" style="background: #FAF9F6; border: 1px solid var(--line); border-radius: 10px; padding: 14px; margin-bottom: 18px;">
                <div style="font-size: 0.78rem; font-weight: 700; color: var(--gold-text); text-transform: uppercase; margin-bottom: 10px;">
                    Student Academic Credentials
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--ink); margin-bottom: 4px;">Student ID</label>
                        <input type="text" name="student_id" id="editStudentId" class="form-control" placeholder="e.g. 220104000" style="height: 38px;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--ink); margin-bottom: 4px;">Academic Level</label>
                        <select name="academic_level" id="editAcademicLevel" class="form-control" style="height: 38px;">
                            <option value="Diploma">Diploma</option>
                            <option value="Undergraduate">Undergraduate</option>
                            <option value="Postgraduate (Master's)">Postgraduate (Master's)</option>
                            <option value="Doctoral (PhD)">Doctoral (PhD)</option>
                            <option value="Postdoctoral">Postdoctoral</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--ink); margin-bottom: 4px;">Academic Department</label>
                    <input type="text" name="department" id="editDepartment" class="form-control" placeholder="e.g. Computer Science & Engineering" style="height: 38px;">
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="ct-pill ct-pill--dark ct-pill--sm close-edit-modal" style="padding: 8px 18px; cursor: pointer;">
                    Cancel
                </button>
                <button type="submit" class="ct-pill ct-pill--gold ct-pill--sm" style="padding: 8px 24px; border: none; cursor: pointer;">
                    Save Updates
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ==========================================
     MODAL 3: ADD NEW USER
     ========================================== -->
<div id="addUserModal" style="display: none; position: fixed; inset: 0; background: rgba(11, 16, 40, 0.75); backdrop-filter: blur(4px); z-index: 1000; align-items: center; justify-content: center; padding: 20px;">
    <div class="ct-card" style="max-width: 580px; width: 100%; max-height: 90vh; overflow-y: auto; background: #FFFFFF; border-radius: 18px; padding: 28px; box-shadow: 0 20px 50px rgba(0,0,0,0.3); border: 1px solid var(--line);">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1.5px solid var(--line); padding-bottom: 14px; margin-bottom: 18px;">
            <div>
                <span class="ct-tag" style="font-size: 0.72rem; margin-bottom: 4px;">PROVISION ACCOUNT</span>
                <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--ink); margin: 0;">Add New Student or Admin</h3>
            </div>
            <button type="button" class="close-add-modal" style="background: none; border: none; font-size: 1.5rem; color: var(--muted-dark); cursor: pointer; padding: 0 4px; line-height: 1;">&times;</button>
        </div>

        <form action="<?= BASE_URL ?>/admin/users.php" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_user">

            <div style="margin-bottom: 14px;">
                <label style="display: block; font-size: 0.82rem; font-weight: 700; color: var(--ink); margin-bottom: 4px;">
                    Full Name <span style="color: #EF4444;">*</span>
                </label>
                <input type="text" name="full_name" class="form-control" placeholder="e.g. Tanvir Hasan" required style="height: 40px;">
            </div>

            <div style="margin-bottom: 14px;">
                <label style="display: block; font-size: 0.82rem; font-weight: 700; color: var(--ink); margin-bottom: 4px;">
                    University Email Address <span style="color: #EF4444;">*</span>
                </label>
                <input type="email" name="email" class="form-control" placeholder="tanvir@student.test" required style="height: 40px;">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                <div>
                    <label style="display: block; font-size: 0.82rem; font-weight: 700; color: var(--ink); margin-bottom: 4px;">
                        Password <span style="color: #EF4444;">*</span>
                    </label>
                    <input type="password" name="password" class="form-control" required placeholder="Min 6 chars" style="height: 40px;">
                </div>
                <div>
                    <label style="display: block; font-size: 0.82rem; font-weight: 700; color: var(--ink); margin-bottom: 4px;">
                        Confirm Password <span style="color: #EF4444;">*</span>
                    </label>
                    <input type="password" name="password_confirm" class="form-control" required placeholder="Re-type password" style="height: 40px;">
                </div>
            </div>

            <div style="margin-bottom: 14px;">
                <label style="display: block; font-size: 0.82rem; font-weight: 700; color: var(--ink); margin-bottom: 4px;">
                    Account Role
                </label>
                <select name="role" id="addRoleSelect" class="form-control" style="height: 40px;">
                    <option value="STUDENT">STUDENT (Marketplace Client &amp; Freelancer)</option>
                    <option value="ADMIN">ADMIN (System Administrator)</option>
                </select>
            </div>

            <!-- Optional Student Academic Fields -->
            <div id="addStudentFieldsBox" style="background: #FAF9F6; border: 1px solid var(--line); border-radius: 10px; padding: 14px; margin-bottom: 18px;">
                <div style="font-size: 0.78rem; font-weight: 700; color: var(--gold-text); text-transform: uppercase; margin-bottom: 10px;">
                    Academic Credentials (Optional for Students)
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--ink); margin-bottom: 4px;">Student ID</label>
                        <input type="text" name="student_id" class="form-control" placeholder="e.g. 220104100" style="height: 38px;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--ink); margin-bottom: 4px;">Academic Level</label>
                        <select name="academic_level" class="form-control" style="height: 38px;">
                            <option value="Undergraduate">Undergraduate</option>
                            <option value="Diploma">Diploma</option>
                            <option value="Postgraduate (Master's)">Postgraduate (Master's)</option>
                            <option value="Doctoral (PhD)">Doctoral (PhD)</option>
                            <option value="Postdoctoral">Postdoctoral</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--ink); margin-bottom: 4px;">Academic Department</label>
                    <input type="text" name="department" class="form-control" placeholder="e.g. Computer Science & Engineering" style="height: 38px;">
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="ct-pill ct-pill--dark ct-pill--sm close-add-modal" style="padding: 8px 18px; cursor: pointer;">
                    Cancel
                </button>
                <button type="submit" class="ct-pill ct-pill--gold ct-pill--sm" style="padding: 8px 24px; border: none; cursor: pointer;">
                    Create Account
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. View User Details Modal Handler
    var viewModal = document.getElementById('viewUserModal');
    var viewBtns = document.querySelectorAll('.btn-view-user');
    var closeViewBtns = document.querySelectorAll('.close-view-modal');

    viewBtns.forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.getElementById('viewModalTitle').textContent = this.getAttribute('data-name') + ' (#' + this.getAttribute('data-id') + ')';
            document.getElementById('viewModalEmail').textContent = this.getAttribute('data-email');
            document.getElementById('viewModalRole').textContent = this.getAttribute('data-role');
            document.getElementById('viewModalStatus').textContent = this.getAttribute('data-status');
            document.getElementById('viewModalDepartment').textContent = this.getAttribute('data-department');
            document.getElementById('viewModalStudentId').textContent = this.getAttribute('data-studentid');
            document.getElementById('viewModalLevel').textContent = this.getAttribute('data-level');
            document.getElementById('viewModalJoined').textContent = this.getAttribute('data-joined');
            document.getElementById('viewModalActivity').textContent = this.getAttribute('data-tasks') + ' tasks posted • ' + this.getAttribute('data-proposals') + ' proposals sent';
            document.getElementById('viewModalSkills').textContent = this.getAttribute('data-skills');
            document.getElementById('viewModalBio').textContent = this.getAttribute('data-bio');

            viewModal.style.display = 'flex';
        });
    });

    closeViewBtns.forEach(function(b) {
        b.addEventListener('click', function() { viewModal.style.display = 'none'; });
    });

    // 2. Edit User Modal Handler
    var editModal = document.getElementById('editUserModal');
    var editBtns = document.querySelectorAll('.btn-edit-user');
    var closeEditBtns = document.querySelectorAll('.close-edit-modal');
    var editRole = document.getElementById('editRole');
    var studentFields = document.getElementById('studentFields');

    editBtns.forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.getElementById('editUserId').value = this.getAttribute('data-id');
            document.getElementById('editFullName').value = this.getAttribute('data-name');
            document.getElementById('editEmail').value = this.getAttribute('data-email');
            document.getElementById('editRole').value = this.getAttribute('data-role');
            document.getElementById('editDepartment').value = this.getAttribute('data-department');
            document.getElementById('editStudentId').value = this.getAttribute('data-studentid');
            document.getElementById('editAcademicLevel').value = this.getAttribute('data-level');
            document.getElementById('editModalTitle').textContent = 'Edit ' + this.getAttribute('data-name') + ' (#' + this.getAttribute('data-id') + ')';

            if (this.getAttribute('data-role') === 'ADMIN') {
                studentFields.style.display = 'none';
            } else {
                studentFields.style.display = 'block';
            }

            editModal.style.display = 'flex';
        });
    });

    if (editRole) {
        editRole.addEventListener('change', function() {
            if (this.value === 'ADMIN') {
                studentFields.style.display = 'none';
            } else {
                studentFields.style.display = 'block';
            }
        });
    }

    closeEditBtns.forEach(function(b) {
        b.addEventListener('click', function() { editModal.style.display = 'none'; });
    });

    // 3. Add User Modal Handler
    var addModal = document.getElementById('addUserModal');
    var btnOpenAdd = document.getElementById('btnOpenAddUser');
    var closeAddBtns = document.querySelectorAll('.close-add-modal');
    var addRoleSelect = document.getElementById('addRoleSelect');
    var addStudentFieldsBox = document.getElementById('addStudentFieldsBox');

    if (btnOpenAdd) {
        btnOpenAdd.addEventListener('click', function() { addModal.style.display = 'flex'; });
    }

    if (addRoleSelect) {
        addRoleSelect.addEventListener('change', function() {
            if (this.value === 'ADMIN') {
                addStudentFieldsBox.style.display = 'none';
            } else {
                addStudentFieldsBox.style.display = 'block';
            }
        });
    }

    closeAddBtns.forEach(function(b) {
        b.addEventListener('click', function() { addModal.style.display = 'none'; });
    });

    // Close on backdrop click
    [viewModal, editModal, addModal].forEach(function(m) {
        if (m) {
            m.addEventListener('click', function(e) {
                if (e.target === m) m.style.display = 'none';
            });
        }
    });
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>

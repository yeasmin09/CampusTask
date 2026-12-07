<?php
/**
 * CampusTask - Admin Category Management
 * 
 * Midnight Navy + Champagne Gold Theme
 * Admin sidebar layout, interactive add/edit form & categories moderation table
 */

$page_title = 'Category Management';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Strict backend check: Only ADMIN can access
require_admin();

$errors = [];
$edit_id = (int)($_GET['edit_id'] ?? 0);
$edit_category = null;

// If editing, fetch current category
if ($edit_id > 0) {
    $edit_stmt = $pdo->prepare('SELECT * FROM categories WHERE category_id = :id LIMIT 1');
    $edit_stmt->execute([':id' => $edit_id]);
    $edit_category = $edit_stmt->fetch();
    if (!$edit_category) {
        set_flash('error', 'Category not found for editing.');
        redirect('admin/categories.php');
    }
}

// Handle POST actions (Add, Edit, Delete)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!validate_csrf()) {
        set_flash('error', 'Security verification failed (invalid CSRF token). Please try again.');
        redirect('admin/categories.php');
    }

    $action = $_POST['action'] ?? '';

    // ACTION: ADD CATEGORY
    if ($action === 'add') {
        $category_name = trim($_POST['category_name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($category_name === '') {
            $errors[] = 'Category name is required.';
        } elseif (mb_strlen($category_name) > 100) {
            $errors[] = 'Category name cannot exceed 100 characters.';
        }

        if (empty($errors)) {
            $dup_check = $pdo->prepare('SELECT category_id FROM categories WHERE LOWER(category_name) = LOWER(:name) LIMIT 1');
            $dup_check->execute([':name' => $category_name]);
            if ($dup_check->fetch()) {
                $errors[] = "A category named '{$category_name}' already exists.";
            } else {
                try {
                    $insert_stmt = $pdo->prepare('INSERT INTO categories (category_name, description, created_at) VALUES (:name, :desc, NOW())');
                    $insert_stmt->execute([
                        ':name' => $category_name,
                        ':desc' => $description ?: null
                    ]);

                    log_admin_activity('CREATE_CATEGORY', 'CATEGORY', (int)$pdo->lastInsertId, "Created category '{$category_name}'");
                    set_flash('success', "Category '{$category_name}' created successfully!");
                    redirect('admin/categories.php');
                } catch (Throwable $e) {
                    $errors[] = 'Database error creating category: ' . $e->getMessage();
                }
            }
        }
    }

    // ACTION: UPDATE CATEGORY
    elseif ($action === 'update') {
        $category_id = (int)($_POST['category_id'] ?? 0);
        $category_name = trim($_POST['category_name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($category_id <= 0) {
            $errors[] = 'Invalid category ID specified.';
        }

        if ($category_name === '') {
            $errors[] = 'Category name is required.';
        } elseif (mb_strlen($category_name) > 100) {
            $errors[] = 'Category name cannot exceed 100 characters.';
        }

        if (empty($errors)) {
            $dup_check = $pdo->prepare('SELECT category_id FROM categories WHERE LOWER(category_name) = LOWER(:name) AND category_id != :id LIMIT 1');
            $dup_check->execute([':name' => $category_name, ':id' => $category_id]);
            if ($dup_check->fetch()) {
                $errors[] = "Another category named '{$category_name}' already exists.";
            } else {
                try {
                    $update_stmt = $pdo->prepare('UPDATE categories SET category_name = :name, description = :desc WHERE category_id = :id');
                    $update_stmt->execute([
                        ':name' => $category_name,
                        ':desc' => $description ?: null,
                        ':id'   => $category_id
                    ]);

                    log_admin_activity('EDIT_CATEGORY', 'CATEGORY', $category_id, "Updated category '{$category_name}' (#{$category_id})");
                    set_flash('success', "Category '{$category_name}' updated successfully!");
                    redirect('admin/categories.php');
                } catch (Throwable $e) {
                    $errors[] = 'Database error updating category: ' . $e->getMessage();
                }
            }
        }
    }

    // ACTION: DELETE CATEGORY
    elseif ($action === 'delete') {
        $category_id = (int)($_POST['category_id'] ?? 0);

        try {
            $del_stmt = $pdo->prepare('DELETE FROM categories WHERE category_id = :id');
            $del_stmt->execute([':id' => $category_id]);

            log_admin_activity('DELETE_CATEGORY', 'CATEGORY', $category_id, "Deleted category #{$category_id}");
            set_flash('success', 'Category deleted successfully.');
            redirect('admin/categories.php');
        } catch (Throwable $e) {
            set_flash('error', 'Database error deleting category: ' . $e->getMessage());
            redirect('admin/categories.php');
        }
    }
}

// Fetch all categories
$categories_stmt = $pdo->query('
    SELECT 
        c.category_id,
        c.category_name,
        c.description,
        c.created_at,
        COUNT(t.task_id) AS task_count
    FROM categories c
    LEFT JOIN tasks t ON c.category_id = t.category_id
    GROUP BY c.category_id
    ORDER BY c.category_id ASC
');
$categories = $categories_stmt->fetchAll();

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

<!-- Admin Categories Layout -->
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
                <a href="<?= BASE_URL ?>/admin/categories.php" class="dash-nav-link active">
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
                    Taxonomy Architecture
                </div>
                <h1 style="font-size: clamp(1.6rem, 3vw, 2.2rem); font-weight: 800; color: var(--white); margin: 0;">
                    Category Management
                </h1>
                <p style="font-size: 0.88rem; color: var(--muted); margin: 4px 0 0 0;">
                    Organize student specializations, refine marketplace filters, and audit task volume.
                </p>
            </div>
            <a href="<?= BASE_URL ?>/admin/dashboard.php" class="ct-pill ct-pill--dark ct-pill--sm">
                &larr; Admin Overview
            </a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="flash-alert flash-error" style="margin-bottom: 20px;">
                <ul style="margin: 0; padding-left: 20px;">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- 2 Column Layout: Add/Edit Form (Left) & Categories Directory (Right) -->
        <div style="display: grid; grid-template-columns: minmax(320px, 380px) 1fr; gap: 24px; align-items: start;">
            <!-- Left Card: Add / Edit Form -->
            <div class="ct-card sr" style="padding: 24px;">
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 18px; border-bottom: 1px solid var(--line); padding-bottom: 12px;">
                    <div style="width: 38px; height: 38px; border-radius: 10px; background: rgba(230,194,122,0.2); color: var(--gold-text); display: flex; align-items: center; justify-content: center; font-size: 1.15rem;">
                        <?= $edit_category ? '✏️' : '📂' ?>
                    </div>
                    <div>
                        <h3 style="font-size: 1.18rem; font-weight: 800; color: var(--ink); margin: 0;">
                            <?= $edit_category ? 'Edit Category' : 'Create Category' ?>
                        </h3>
                        <div style="font-size: 0.78rem; color: var(--muted-dark);">
                            <?= $edit_category ? 'Update classification rules' : 'Expand marketplace taxonomy' ?>
                        </div>
                    </div>
                </div>

                <form action="<?= BASE_URL ?>/admin/categories.php" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="<?= $edit_category ? 'update' : 'add' ?>">
                    <?php if ($edit_category): ?>
                        <input type="hidden" name="category_id" value="<?= (int)($edit_category['category_id'] ?? 0) ?>">
                    <?php endif; ?>

                    <div class="form-group" style="margin-bottom: 18px;">
                        <label for="category_name" class="form-label" style="font-size: 0.78rem;">
                            Category Name <span style="color: #EF4444;">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="category_name" 
                            name="category_name" 
                            class="form-control" 
                            placeholder="e.g. Artificial Intelligence"
                            value="<?= e($edit_category ? ($edit_category['category_name'] ?? '') : ($_POST['category_name'] ?? '')) ?>" 
                            required
                            style="height: 42px;"
                        >
                    </div>

                    <div class="form-group" style="margin-bottom: 22px;">
                        <label for="description" class="form-label" style="font-size: 0.78rem;">
                            Description
                        </label>
                        <textarea 
                            id="description" 
                            name="description" 
                            rows="4" 
                            class="form-control" 
                            placeholder="Briefly describe what tasks fit into this category..."
                        ><?= e($edit_category ? ($edit_category['description'] ?? '') : ($_POST['description'] ?? '')) ?></textarea>
                    </div>

                    <div style="display: flex; gap: 10px; align-items: center;">
                        <button type="submit" class="ct-pill ct-pill--gold" style="flex: 1; border: none; justify-content: center; height: 42px; cursor: pointer;">
                            <?= $edit_category ? 'Save Changes' : 'Create Category' ?>
                        </button>
                        <?php if ($edit_category): ?>
                            <a href="<?= BASE_URL ?>/admin/categories.php" class="ct-pill ct-pill--dark ct-pill--sm" style="height: 42px; display: inline-flex; align-items: center;">
                                Cancel
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Right Card: Categories Table -->
            <div class="ct-card sr">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--line); padding-bottom: 14px;">
                    <div>
                        <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--ink); margin: 0;">
                            Registered Categories (<?= count($categories) ?>)
                        </h3>
                        <p style="font-size: 0.8rem; color: var(--muted-dark); margin: 2px 0 0 0;">
                            Categories for organizing campus tasks
                        </p>
                    </div>
                </div>

                <?php if (empty($categories)): ?>
                    <div style="text-align: center; padding: 36px 16px; background: #FAF8F4; border-radius: 14px;">
                        <p style="color: var(--muted-dark); font-size: 0.9rem; margin: 0;">No categories found.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="ct-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Category Name</th>
                                    <th>Description</th>
                                    <th style="text-align: center;">Tasks Listed</th>
                                    <th style="text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $cat): ?>
                                    <tr>
                                        <td style="font-family: monospace; color: var(--muted-dark); font-size: 0.85rem;">
                                            #<?= (int)($cat['category_id'] ?? 0) ?>
                                        </td>
                                        <td>
                                            <strong style="color: var(--ink); font-size: 0.92rem;">
                                                <?= e($cat['category_name'] ?? 'Category') ?>
                                            </strong>
                                        </td>
                                        <td style="color: var(--muted-dark); font-size: 0.84rem; max-width: 260px;">
                                            <?= !empty($cat['description']) ? e($cat['description']) : '<span style="font-style: italic; opacity: 0.6;">No description</span>' ?>
                                        </td>
                                        <td style="text-align: center;">
                                            <span class="ct-pill ct-pill--dark ct-pill--sm" style="font-size: 10px; padding: 2px 8px;">
                                                <?= (int)($cat['task_count'] ?? 0) ?> tasks
                                            </span>
                                        </td>
                                        <td style="text-align: right; white-space: nowrap;">
                                            <a href="<?= BASE_URL ?>/admin/categories.php?edit_id=<?= (int)($cat['category_id'] ?? 0) ?>" class="ct-pill ct-pill--outline ct-pill--sm" style="font-size: 11px; padding: 4px 10px; color: var(--ink); margin-right: 4px;">
                                                ✏️ Edit
                                            </a>
                                            <form action="<?= BASE_URL ?>/admin/categories.php" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete category \'<?= e($cat['category_name'] ?? '') ?>\'?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="category_id" value="<?= (int)($cat['category_id'] ?? 0) ?>">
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
        </div>
    </main>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>

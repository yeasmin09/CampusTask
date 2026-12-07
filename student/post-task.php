<?php
/**
 * CampusTask - Post a New Task Brief
 * 
 * 2026 Creative UI/UX Direction (FINAL DESIGN LOCK):
 * Palette: Cobalt Blue (#233F9B), Fresh Teal (#17A99A), Creative Tangerine (#FF925C)
 * Multi-table transaction: tasks + task_skills
 */

$page_title = 'Post a Project Brief';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Strict backend check: Only logged-in students can post tasks
require_student();

$current_user_id = current_user_id();
$errors = [];

// 1. Fetch available categories and skills for selection
$categories_stmt = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_id ASC');
$categories = $categories_stmt->fetchAll();

$skills_stmt = $pdo->query('SELECT skill_id, skill_name FROM skills ORDER BY skill_id ASC');
$skills = $skills_stmt->fetchAll();

// Form default values
$title = '';
$category_id = '';
$budget_raw = '';
$deadline = date('Y-m-d', strtotime('+3 days'));
$description = '';
$selected_skills = [];

// 2. Process Form Submission (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $budget_raw = trim($_POST['budget'] ?? '');
    $deadline = trim($_POST['deadline'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $selected_skills = [];
    if (isset($_POST['skills'])) {
        if (is_array($_POST['skills'])) {
            $selected_skills = array_map('intval', $_POST['skills']);
        } else {
            $selected_skills = array_filter(array_map('intval', explode(',', (string)$_POST['skills'])));
        }
    }

    // Validation
    if ($title === '') {
        $errors[] = 'Brief title is required.';
    } elseif (mb_strlen($title) < 5 || mb_strlen($title) > 200) {
        $errors[] = 'Brief title must be between 5 and 200 characters.';
    }

    if ($category_id <= 0) {
        $errors[] = 'Please select a valid category.';
    } else {
        $cat_check = $pdo->prepare('SELECT category_id FROM categories WHERE category_id = :id');
        $cat_check->execute([':id' => $category_id]);
        if (!$cat_check->fetch()) {
            $errors[] = 'The selected category does not exist.';
        }
    }

    if ($budget_raw === '') {
        $errors[] = 'Budget is required.';
    } elseif (!is_numeric($budget_raw) || (float)$budget_raw < 0) {
        $errors[] = 'Budget must be a non-negative number.';
    } else {
        $budget = (float)$budget_raw;
    }

    if ($deadline === '') {
        $errors[] = 'Target deadline date is required.';
    } else {
        $today = date('Y-m-d');
        if ($deadline < $today) {
            $errors[] = 'Deadline date cannot be in the past.';
        }
    }

    if ($description === '') {
        $errors[] = 'Detailed task description is required.';
    } elseif (mb_strlen($description) < 15) {
        $errors[] = 'Please provide a detailed project brief (at least 15 characters).';
    }

    // 3. Database Transaction: Insert into tasks and task_skills
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $insert_task_stmt = $pdo->prepare('
                INSERT INTO tasks (poster_id, category_id, title, description, budget, deadline, status, created_at)
                VALUES (:poster_id, :category_id, :title, :description, :budget, :deadline, "OPEN", NOW())
            ');

            $insert_task_stmt->execute([
                ':poster_id'   => $current_user_id,
                ':category_id' => $category_id,
                ':title'       => $title,
                ':description' => $description,
                ':budget'      => $budget,
                ':deadline'    => $deadline
            ]);

            $new_task_id = (int)$pdo->lastInsertId();

            if (!empty($selected_skills)) {
                $insert_skill_stmt = $pdo->prepare('
                    INSERT INTO task_skills (task_id, skill_id) 
                    VALUES (:task_id, :skill_id)
                ');

                foreach ($selected_skills as $skill_id) {
                    if ($skill_id > 0) {
                        $insert_skill_stmt->execute([
                            ':task_id'  => $new_task_id,
                            ':skill_id' => $skill_id
                        ]);
                    }
                }
            }

            $pdo->commit();

            set_flash('success', 'Project brief published successfully! University peers can now apply.');
            redirect('student/task-details.php?id=' . $new_task_id);

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Failed to post task due to a database error: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 880px; margin: 1.5rem auto 3.5rem auto;">
    <div style="margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div class="scene-subtitle-pill" style="margin-bottom: 0.5rem;">
                <span>✦</span> Client Studio
            </div>
            <h1 style="font-size: 2.25rem; margin-bottom: 0.35rem;">
                Post a Project Brief
            </h1>
            <p style="color: var(--text-secondary); font-size: 1rem; margin: 0;">
                Describe the academic or technical assignment you need peer assistance with.
            </p>
        </div>
        <a href="<?= BASE_URL ?>/student/tasks.php" class="btn btn-ghost btn-sm">
            &larr; Back to Marketplace
        </a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="flash-alert flash-error" style="margin-bottom: 1.75rem;">
            <ul style="margin-left: 1.25rem; margin-bottom: 0;">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card-creative card-creative-tangerine" style="padding: 2.5rem;">
        <form action="<?= BASE_URL ?>/student/post-task.php" method="POST" novalidate>
            <div class="form-group">
                <label for="title" class="form-label">Project Brief Title <span style="color: #EF4444;">*</span></label>
                <input 
                    type="text" 
                    id="title" 
                    name="title" 
                    class="form-control" 
                    placeholder="e.g. Design 10 PowerPoint Presentation Slides for Environmental Seminar"
                    value="<?= e($title) ?>" 
                    required
                >
                <small style="color: var(--text-muted); font-size: 0.82rem; margin-top: 0.35rem; display: block;">
                    Be specific and clear so talented peers can easily discover your project.
                </small>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="form-group">
                    <label for="category_id" class="form-label">Category <span style="color: #EF4444;">*</span></label>
                    <select id="category_id" name="category_id" class="form-control" required>
                        <option value="">-- Choose Category --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['category_id'] ?>" <?= (int)$category_id === (int)$cat['category_id'] ? 'selected' : '' ?>>
                                <?= e($cat['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="budget" class="form-label">Allocated Budget (৳) <span style="color: #EF4444;">*</span></label>
                    <input 
                        type="number" 
                        id="budget" 
                        name="budget" 
                        class="form-control" 
                        step="1" 
                        min="0" 
                        placeholder="e.g. 1500"
                        value="<?= e((string)$budget_raw) ?>" 
                        required
                    >
                    <small style="color: var(--text-muted); font-size: 0.82rem; margin-top: 0.35rem; display: block;">
                        Zero platform fees deducted. 100% goes to the student collaborator.
                    </small>
                </div>
            </div>

            <div class="form-group">
                <label for="deadline" class="form-label">Target Completion Deadline <span style="color: #EF4444;">*</span></label>
                <input 
                    type="date" 
                    id="deadline" 
                    name="deadline" 
                    class="form-control" 
                    min="<?= date('Y-m-d') ?>"
                    value="<?= e($deadline) ?>" 
                    required
                >
            </div>

            <div class="form-group">
                <label for="description" class="form-label">Detailed Project Scope & Deliverables <span style="color: #EF4444;">*</span></label>
                <textarea 
                    id="description" 
                    name="description" 
                    rows="6" 
                    class="form-control" 
                    placeholder="Detail specific deliverables, source materials you will supply, formatting guidelines, citations, tools..."
                    required
                ><?= e($description) ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">
                    Required Student Competencies (Optional)
                </label>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 0.65rem; background: var(--surface-subtle); padding: 1.25rem; border-radius: var(--radius-md); border: 1.5px solid var(--border-color);">
                    <?php foreach ($skills as $skill): ?>
                        <label style="font-size: 0.9rem; font-weight: 500; cursor: pointer; display: inline-flex; align-items: center; gap: 0.45rem; color: var(--text-primary);">
                            <input 
                                type="checkbox" 
                                name="skills[]" 
                                value="<?= (int)$skill['skill_id'] ?>"
                                <?= in_array((int)$skill['skill_id'], $selected_skills, true) ? 'checked' : '' ?>
                            >
                            <?= e($skill['skill_name']) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div style="margin-top: 2rem; display: flex; gap: 1rem; align-items: center;">
                <button type="submit" class="btn btn-tangerine btn-lg">
                    Publish Brief to Marketplace &rarr;
                </button>
                <a href="<?= BASE_URL ?>/student/tasks.php" class="btn btn-ghost btn-lg">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>

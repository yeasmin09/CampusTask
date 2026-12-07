<?php
/**
 * CampusTask - Edit & Delete Own Task (Update & Delete)
 * 
 * 2026 Creative UI/UX Direction (FINAL DESIGN LOCK):
 * Palette: Cobalt Blue (#233F9B), Fresh Teal (#17A99A), Creative Tangerine (#FF925C)
 */

$page_title = 'Edit Task Brief';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Strict backend check: Only logged-in students
require_student();

$current_user_id = current_user_id();
$task_id = (int)($_GET['id'] ?? ($_POST['task_id'] ?? 0));

if ($task_id <= 0) {
    set_flash('error', 'Invalid task ID specified.');
    redirect('student/tasks.php');
}

// 1. Fetch task and verify ownership and OPEN status
$stmt = $pdo->prepare('SELECT * FROM tasks WHERE task_id = :id LIMIT 1');
$stmt->execute([':id' => $task_id]);
$task = $stmt->fetch();

if (!$task) {
    set_flash('error', 'Task not found.');
    redirect('student/tasks.php');
}

if ((int)$task['poster_id'] !== $current_user_id) {
    set_flash('error', 'Unauthorized. You can only edit your own tasks.');
    redirect('student/task-details.php?id=' . $task_id);
}

if ($task['status'] !== 'OPEN') {
    set_flash('error', 'Only tasks with OPEN status can be edited or deleted (Current Status: ' . $task['status'] . ').');
    redirect('student/task-details.php?id=' . $task_id);
}

// 2. Fetch categories and skills
$categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_id ASC')->fetchAll();
$all_skills = $pdo->query('SELECT skill_id, skill_name FROM skills ORDER BY skill_id ASC')->fetchAll();

// Fetch currently associated skills for this task
$current_skills_stmt = $pdo->prepare('SELECT skill_id FROM task_skills WHERE task_id = :task_id');
$current_skills_stmt->execute([':task_id' => $task_id]);
$existing_skill_ids = $current_skills_stmt->fetchAll(PDO::FETCH_COLUMN);

$errors = [];
$title = $task['title'];
$category_id = (int)$task['category_id'];
$budget_raw = $task['budget'];
$deadline = $task['deadline'];
$description = $task['description'];
$selected_skills = $existing_skill_ids;

// 3. Process POST Actions (Update or Delete)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? 'update';

    // ACTION: DELETE
    if ($action === 'delete') {
        try {
            $pdo->beginTransaction();

            $delete_stmt = $pdo->prepare('DELETE FROM tasks WHERE task_id = :id AND poster_id = :poster_id AND status = "OPEN"');
            $delete_stmt->execute([
                ':id'        => $task_id,
                ':poster_id' => $current_user_id
            ]);

            $pdo->commit();
            set_flash('success', 'Task brief deleted successfully.');
            redirect('student/dashboard.php');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Failed to delete task: ' . $e->getMessage();
        }
    }

    // ACTION: UPDATE
    elseif ($action === 'update') {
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
            $errors[] = 'Task title is required.';
        } elseif (mb_strlen($title) < 5 || mb_strlen($title) > 200) {
            $errors[] = 'Task title must be between 5 and 200 characters.';
        }

        if ($category_id <= 0) {
            $errors[] = 'Please select a valid category.';
        }

        if ($budget_raw === '') {
            $errors[] = 'Budget is required.';
        } elseif (!is_numeric($budget_raw) || (float)$budget_raw < 0) {
            $errors[] = 'Budget must be a non-negative number.';
        }

        if ($deadline === '') {
            $errors[] = 'Deadline date is required.';
        }

        if ($description === '') {
            $errors[] = 'Task description is required.';
        } elseif (mb_strlen($description) < 15) {
            $errors[] = 'Please provide a detailed description (at least 15 characters).';
        }

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                $update_task_stmt = $pdo->prepare('
                    UPDATE tasks 
                    SET title = :title, 
                        category_id = :category_id, 
                        budget = :budget, 
                        deadline = :deadline, 
                        description = :description, 
                        updated_at = NOW() 
                    WHERE task_id = :id AND poster_id = :poster_id AND status = "OPEN"
                ');

                $update_task_stmt->execute([
                    ':title'       => $title,
                    ':category_id' => $category_id,
                    ':budget'      => (float)$budget_raw,
                    ':deadline'    => $deadline,
                    ':description' => $description,
                    ':id'          => $task_id,
                    ':poster_id'   => $current_user_id
                ]);

                $delete_skills_stmt = $pdo->prepare('DELETE FROM task_skills WHERE task_id = :task_id');
                $delete_skills_stmt->execute([':task_id' => $task_id]);

                if (!empty($selected_skills)) {
                    $insert_skill_stmt = $pdo->prepare('INSERT INTO task_skills (task_id, skill_id) VALUES (:task_id, :skill_id)');
                    foreach ($selected_skills as $skill_id) {
                        if ($skill_id > 0) {
                            $insert_skill_stmt->execute([
                                ':task_id'  => $task_id,
                                ':skill_id' => $skill_id
                            ]);
                        }
                    }
                }

                $pdo->commit();

                set_flash('success', 'Task brief updated successfully!');
                redirect('student/task-details.php?id=' . $task_id);

            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = 'Database error while saving changes: ' . $e->getMessage();
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 880px; margin: 1.5rem auto 3.5rem auto;">
    <div style="margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div class="scene-subtitle-pill" style="margin-bottom: 0.5rem;">
                <span>✦</span> Modify Project Brief
            </div>
            <h1 style="font-size: 2.25rem; margin-bottom: 0.35rem;">
                Edit Task Brief #<?= $task_id ?>
            </h1>
            <p style="color: var(--text-secondary); font-size: 1rem; margin: 0;">
                Update requirements, allocated budget, or delivery timeline.
            </p>
        </div>
        <div style="display: flex; gap: 0.65rem;">
            <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= $task_id ?>" class="btn btn-ghost btn-sm">
                View Brief
            </a>
            <a href="<?= BASE_URL ?>/student/dashboard.php" class="btn btn-ghost btn-sm">
                Dashboard
            </a>
        </div>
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

    <div class="card-creative card-creative-highlight" style="padding: 2.5rem;">
        <form action="<?= BASE_URL ?>/student/edit-task.php?id=<?= $task_id ?>" method="POST" novalidate>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="task_id" value="<?= $task_id ?>">

            <div class="form-group">
                <label for="title" class="form-label">Brief Title <span style="color: #EF4444;">*</span></label>
                <input 
                    type="text" 
                    id="title" 
                    name="title" 
                    class="form-control" 
                    value="<?= e($title) ?>" 
                    required
                >
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="form-group">
                    <label for="category_id" class="form-label">Category <span style="color: #EF4444;">*</span></label>
                    <select id="category_id" name="category_id" class="form-control" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['category_id'] ?>" <?= (int)$category_id === (int)$cat['category_id'] ? 'selected' : '' ?>>
                                <?= e($cat['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="budget" class="form-label">Budget (৳) <span style="color: #EF4444;">*</span></label>
                    <input 
                        type="number" 
                        id="budget" 
                        name="budget" 
                        class="form-control" 
                        step="1" 
                        min="0" 
                        value="<?= e((string)$budget_raw) ?>" 
                        required
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="deadline" class="form-label">Target Deadline <span style="color: #EF4444;">*</span></label>
                <input 
                    type="date" 
                    id="deadline" 
                    name="deadline" 
                    class="form-control" 
                    value="<?= e($deadline) ?>" 
                    required
                >
            </div>

            <div class="form-group">
                <label for="description" class="form-label">Detailed Brief Description <span style="color: #EF4444;">*</span></label>
                <textarea 
                    id="description" 
                    name="description" 
                    rows="6" 
                    class="form-control" 
                    required
                ><?= e($description) ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">
                    Required Competencies
                </label>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 0.65rem; background: var(--surface-subtle); padding: 1.25rem; border-radius: var(--radius-md); border: 1.5px solid var(--border-color);">
                    <?php foreach ($all_skills as $skill): ?>
                        <label style="font-size: 0.9rem; font-weight: 500; cursor: pointer; display: inline-flex; align-items: center; gap: 0.45rem; color: var(--text-primary);">
                            <input 
                                type="checkbox" 
                                name="skills[]" 
                                value="<?= (int)$skill['skill_id'] ?>"
                                <?= in_array((int)$skill['skill_id'], $selected_skills, false) ? 'checked' : '' ?>
                            >
                            <?= e($skill['skill_name']) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div style="margin-top: 2rem; display: flex; gap: 1rem; align-items: center;">
                <button type="submit" class="btn btn-primary btn-lg">
                    Save Changes &rarr;
                </button>
                <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= $task_id ?>" class="btn btn-ghost btn-lg">
                    Cancel
                </a>
            </div>
        </form>

        <!-- Danger Zone Delete -->
        <div style="margin-top: 2.5rem; padding: 1.5rem; background: rgba(239, 68, 68, 0.08); border: 1.5px solid rgba(239, 68, 68, 0.25); border-radius: var(--radius-md); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <strong style="color: #DC2626; display: block; font-size: 1rem;">Delete Project Brief</strong>
                <span style="color: var(--text-secondary); font-size: 0.88rem;">Permanently remove this listing and all submitted proposals.</span>
            </div>
            <form action="<?= BASE_URL ?>/student/edit-task.php?id=<?= $task_id ?>" method="POST" onsubmit="return confirm('Are you sure you want to permanently delete this task? This action cannot be undone.');">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="task_id" value="<?= $task_id ?>">
                <button type="submit" class="btn" style="background: #DC2626; color: #FFFFFF;">
                    Delete Brief
                </button>
            </form>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>

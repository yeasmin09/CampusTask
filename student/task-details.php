<?php
/**
 * CampusTask - Task Details & Proposal Submission
 * 
 * 2026 Creative UI/UX Direction:
 * Palette: Cobalt Blue (#233F9B), Fresh Teal (#17A99A), Tangerine (#FF925C), Warm Gold (#F4C95D)
 * Typography: Space Grotesk + Inter
 */

// Load configuration and database connection
$config_path = __DIR__ . '/../config/database.php';
if (file_exists($config_path)) {
    require_once $config_path;
} else {
    require_once __DIR__ . '/../config/database.example.php';
}

require_once __DIR__ . '/../includes/auth.php';

$task_id = (int)($_GET['id'] ?? 0);

if ($task_id <= 0) {
    set_flash('error', 'Invalid task specified.');
    redirect('student/tasks.php');
}

// 1. Fetch Task Details with poster profile and category
$stmt = $pdo->prepare('
    SELECT 
        t.*,
        u.full_name AS poster_name,
        u.email AS poster_email,
        p.department AS poster_department,
        p.student_id AS poster_student_id,
        c.category_name,
        (SELECT COUNT(*) FROM applications a WHERE a.task_id = t.task_id) AS total_applicants,
        (SELECT COUNT(*) FROM applications a WHERE a.task_id = t.task_id AND a.status = "ACCEPTED") AS accepted_count
    FROM tasks t
    JOIN users u ON t.poster_id = u.user_id
    LEFT JOIN profiles p ON u.user_id = p.user_id
    JOIN categories c ON t.category_id = c.category_id
    WHERE t.task_id = :id
    LIMIT 1
');
$stmt->execute([':id' => $task_id]);
$task = $stmt->fetch();

if (!$task) {
    set_flash('error', 'The requested task was not found.');
    redirect('student/tasks.php');
}

$page_title = $task['title'];

// 2. Fetch associated skills
$skills_stmt = $pdo->prepare('
    SELECT s.skill_id, s.skill_name 
    FROM task_skills ts 
    JOIN skills s ON ts.skill_id = s.skill_id 
    WHERE ts.task_id = :task_id 
    ORDER BY s.skill_id ASC
');
$skills_stmt->execute([':task_id' => $task_id]);
$skills = $skills_stmt->fetchAll();

// 3. User Authorization and Application Context
$is_logged = is_logged_in();
$user_id = current_user_id();
$user_role = current_user_role();
$is_owner = ($is_logged && (int)$task['poster_id'] === $user_id);
$is_student = ($is_logged && $user_role === 'STUDENT');

// Fetch accepted applicant for this task (if any)
$accepted_stmt = $pdo->prepare('
    SELECT a.application_id, a.applicant_id, a.proposed_budget, 
           u.full_name AS accepted_name, u.email AS accepted_email, 
           p.student_id AS accepted_student_id, p.department AS accepted_department
    FROM applications a
    JOIN users u ON a.applicant_id = u.user_id
    LEFT JOIN profiles p ON u.user_id = p.user_id
    WHERE a.task_id = :task_id AND a.status = "ACCEPTED"
    LIMIT 1
');
$accepted_stmt->execute([':task_id' => $task_id]);
$accepted_applicant = $accepted_stmt->fetch();
$is_accepted_student = ($is_student && $accepted_applicant && (int)$accepted_applicant['applicant_id'] === $user_id);

// Fetch latest work submission for this task (if any)
$sub_stmt = $pdo->prepare('
    SELECT s.*, u.full_name AS student_name, u.email AS student_email
    FROM task_submissions s
    JOIN users u ON s.student_id = u.user_id
    WHERE s.task_id = :task_id
    ORDER BY s.submission_id DESC
    LIMIT 1
');
$sub_stmt->execute([':task_id' => $task_id]);
$latest_submission = $sub_stmt->fetch();

// Check if current student has applied
$existing_app = null;
if ($is_student && !$is_owner) {
    $app_check = $pdo->prepare('
        SELECT application_id, status, proposed_budget, proposal, applied_at 
        FROM applications 
        WHERE task_id = :task_id AND applicant_id = :applicant_id 
        LIMIT 1
    ');
    $app_check->execute([
        ':task_id'      => $task_id,
        ':applicant_id' => $user_id
    ]);
    $existing_app = $app_check->fetch();
}

// 4. Handle POST Actions on Task Details (Work Submission / Owner Approval)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // ACTION: Student Submits Completed Work
    if ($action === 'submit_work') {
        if (!$is_accepted_student) {
            set_flash('error', 'Only the accepted student freelancer can submit completed work for this task.');
            redirect('student/task-details.php?id=' . $task_id);
        }
        if ($task['status'] !== 'IN_PROGRESS') {
            set_flash('error', 'Work can only be submitted for tasks that are currently IN_PROGRESS.');
            redirect('student/task-details.php?id=' . $task_id);
        }

        $notes = trim($_POST['submission_notes'] ?? '');
        $link = trim($_POST['external_link'] ?? '');

        if ($notes === '' || strlen($notes) < 10) {
            set_flash('error', 'Please provide detailed completion notes (minimum 10 characters).');
            redirect('student/task-details.php?id=' . $task_id);
        }

        // File upload handling
        $attachment_file = null;
        if (!empty($_FILES['attachment']['name']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['attachment'];
            $allowed_exts = ['zip', 'rar', 'pdf', 'doc', 'docx', 'txt', 'png', 'jpg', 'jpeg', 'ppt', 'pptx', 'xlsx'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed_exts, true)) {
                set_flash('error', 'Invalid file type. Allowed: zip, rar, pdf, doc, docx, txt, png, jpg, ppt, pptx, xlsx.');
                redirect('student/task-details.php?id=' . $task_id);
            }

            if ($file['size'] > 20 * 1024 * 1024) {
                set_flash('error', 'File size exceeds maximum limit of 20MB.');
                redirect('student/task-details.php?id=' . $task_id);
            }

            $upload_dir = __DIR__ . '/../uploads/submissions/';
            if (!is_dir($upload_dir)) {
                @mkdir($upload_dir, 0777, true);
            }

            $safe_name = 'sub_' . $task_id . '_' . $user_id . '_' . time() . '.' . $ext;
            $dest = $upload_dir . $safe_name;

            if (move_uploaded_file($file['tmp_name'], $dest)) {
                $attachment_file = 'uploads/submissions/' . $safe_name;
            } else {
                set_flash('error', 'Failed to upload attachment file.');
                redirect('student/task-details.php?id=' . $task_id);
            }
        }

        try {
            $ins_sub = $pdo->prepare('
                INSERT INTO task_submissions (task_id, student_id, submission_notes, attachment_file, external_link, status, submitted_at)
                VALUES (:task_id, :student_id, :notes, :file, :link, "SUBMITTED", NOW())
            ');
            $ins_sub->execute([
                ':task_id'    => $task_id,
                ':student_id' => $user_id,
                ':notes'      => $notes,
                ':file'       => $attachment_file,
                ':link'       => $link ?: null
            ]);

            set_flash('success', 'Your completed work has been submitted! The task owner has been notified to review your deliverable.');
            redirect('student/task-details.php?id=' . $task_id);
        } catch (Throwable $e) {
            set_flash('error', 'Database error submitting work: ' . $e->getMessage());
            redirect('student/task-details.php?id=' . $task_id);
        }
    }

    // ACTION: Owner Approves Work & Completes Task
    elseif ($action === 'approve_submission') {
        if (!$is_owner) {
            set_flash('error', 'Only the task poster can approve deliverables.');
            redirect('student/task-details.php?id=' . $task_id);
        }
        if ($task['status'] !== 'IN_PROGRESS') {
            set_flash('error', 'Only tasks currently IN_PROGRESS can be approved.');
            redirect('student/task-details.php?id=' . $task_id);
        }

        $chk = $pdo->prepare('SELECT submission_id FROM task_submissions WHERE task_id = :id AND status = "SUBMITTED" ORDER BY submission_id DESC LIMIT 1');
        $chk->execute([':id' => $task_id]);
        $sub_row = $chk->fetch();

        if (!$sub_row) {
            set_flash('error', 'Cannot complete task: The assigned student has not submitted completed work yet.');
            redirect('student/task-details.php?id=' . $task_id);
        }

        try {
            $pdo->beginTransaction();
            $up_sub = $pdo->prepare('UPDATE task_submissions SET status = "APPROVED", reviewed_at = NOW() WHERE submission_id = :sub_id');
            $up_sub->execute([':sub_id' => $sub_row['submission_id']]);

            $up_task = $pdo->prepare('UPDATE tasks SET status = "COMPLETED", updated_at = NOW() WHERE task_id = :task_id');
            $up_task->execute([':task_id' => $task_id]);
            $pdo->commit();

            set_flash('success', 'Deliverable approved! Task has been marked as COMPLETED. You can now leave a peer review.');
            redirect('student/reviews.php?task_id=' . $task_id);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            set_flash('error', 'Transaction error: ' . $e->getMessage());
            redirect('student/task-details.php?id=' . $task_id);
        }
    }
}

$status_clean = strtolower($task['status']);

require_once __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 1180px; margin: 1.5rem auto 3.5rem auto;">
    <!-- Breadcrumb -->
    <div style="margin-bottom: 1.5rem;">
        <a href="<?= BASE_URL ?>/student/tasks.php" class="btn btn-ghost btn-sm" style="font-size: 0.85rem;">
            &larr; Back to Marketplace
        </a>
    </div>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2.25rem; align-items: start;">
        <!-- Left Column: Detailed Brief -->
        <div>
            <div class="card-creative card-creative-highlight" style="margin-bottom: 2rem;">
                <!-- Header: Category & Status -->
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                    <span class="user-badge student-badge">
                        📁 <?= e($task['category_name']) ?>
                    </span>
                    <span class="status-pill status-<?= $status_clean ?>">
                        <span class="status-dot"></span> <?= e($task['status']) ?>
                    </span>
                </div>

                <h1 style="font-size: 2.1rem; line-height: 1.25; margin-bottom: 0.85rem;">
                    <?= e($task['title']) ?>
                </h1>

                <div style="display: flex; align-items: center; gap: 1rem; font-size: 0.88rem; color: var(--text-muted); margin-bottom: 1.75rem; border-bottom: 1px solid var(--border-light); padding-bottom: 1.25rem;">
                    <span>👤 Posted by <strong><?= e($task['poster_name']) ?></strong></span>
                    <?php if (!empty($task['poster_department'])): ?>
                        <span>&bull; <?= e($task['poster_department']) ?></span>
                    <?php endif; ?>
                    <span>&bull; <?= date('M d, Y', strtotime($task['created_at'])) ?></span>
                </div>

                <!-- Project Scope & Description -->
                <h3 style="font-size: 1.2rem; margin-bottom: 0.75rem;">
                    Project Scope & Brief
                </h3>
                <div style="color: var(--text-secondary); line-height: 1.75; font-size: 0.98rem; white-space: pre-wrap; margin-bottom: 2rem;">
<?= e($task['description']) ?>
                </div>

                <!-- Required Technical Skills -->
                <?php if (!empty($skills)): ?>
                    <h4 style="font-size: 1.05rem; margin-bottom: 0.75rem;">
                        Required Competencies
                    </h4>
                    <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                        <?php foreach ($skills as $skill): ?>
                            <span class="skill-tag" style="font-size: 0.85rem; padding: 0.35rem 0.9rem;">
                                <?= e($skill['skill_name']) ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Application / Workspace Section -->
            <?php if ($is_owner): ?>
                <!-- Task Owner Management Panel -->
                <div class="card-creative card-creative-teal" style="margin-bottom: 2rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 8px;">
                        <h3 style="font-size: 1.3rem; margin: 0;">
                            Task Owner Command Deck
                        </h3>
                        <span class="status-pill status-<?= $status_clean ?>">
                            <span class="status-dot"></span> <?= e($task['status']) ?>
                        </span>
                    </div>

                    <?php if ($task['status'] === 'OPEN'): ?>
                        <p style="color: var(--text-secondary); font-size: 0.95rem; margin-bottom: 1.5rem;">
                            You have received <strong><?= (int)$task['total_applicants'] ?></strong> student proposal<?= (int)$task['total_applicants'] === 1 ? '' : 's' ?> so far. Review applicants and choose one student to assign the work to.
                        </p>
                        <div style="display: flex; gap: 0.85rem; flex-wrap: wrap;">
                            <a href="<?= BASE_URL ?>/student/applications.php?task_id=<?= $task_id ?>" class="btn btn-primary">
                                👥 Review Incoming Proposals (<?= (int)$task['total_applicants'] ?>) &rarr;
                            </a>
                            <a href="<?= BASE_URL ?>/student/edit-task.php?id=<?= $task_id ?>" class="btn btn-ghost">
                                ✏️ Edit Task Brief
                            </a>
                        </div>

                    <?php elseif ($task['status'] === 'IN_PROGRESS'): ?>
                        <div style="background: rgba(16,185,129,0.08); border: 1px solid rgba(16,185,129,0.3); border-radius: var(--radius-md); padding: 16px; margin: 12px 0 18px 0;">
                            <div style="font-size: 0.78rem; text-transform: uppercase; font-weight: 700; color: #059669; letter-spacing: 0.05em; margin-bottom: 4px;">
                                🎯 Active Freelancer Contract
                            </div>
                            <div style="font-size: 1.05rem; font-weight: 700; color: var(--ink);">
                                Assigned to: <?= e($accepted_applicant['accepted_name'] ?? 'Student') ?>
                            </div>
                            <div style="font-size: 0.85rem; color: var(--muted-dark); margin-top: 2px;">
                                <?= e($accepted_applicant['accepted_department'] ?? 'Department') ?> &bull; <?= e($accepted_applicant['accepted_email'] ?? '') ?>
                                &bull; Agreed Bounty: <strong>৳ <?= number_format((float)($accepted_applicant['proposed_budget'] ?? $task['budget']), 0) ?></strong>
                            </div>
                        </div>

                        <!-- Check if Student Submitted Work -->
                        <?php if ($latest_submission && $latest_submission['status'] === 'SUBMITTED'): ?>
                            <div style="background: #FFFBEB; border: 1.5px solid #FCD34D; border-radius: var(--radius-md); padding: 20px; margin-bottom: 18px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                    <div style="font-size: 0.82rem; font-weight: 800; color: #B45309; text-transform: uppercase; letter-spacing: 0.05em; display: flex; align-items: center; gap: 6px;">
                                        <span class="pulse-dot" style="background: #F59E0B;"></span> Deliverable Submitted for Your Review
                                    </div>
                                    <span style="font-size: 0.75rem; color: var(--muted-dark);">
                                        Submitted <?= date('M d, Y g:i A', strtotime($latest_submission['submitted_at'])) ?>
                                    </span>
                                </div>

                                <div style="font-size: 0.95rem; color: var(--ink); line-height: 1.6; margin-bottom: 14px; white-space: pre-wrap; background: #FFF; padding: 14px; border-radius: 8px; border: 1px solid rgba(0,0,0,0.06);">
                                    <?= e($latest_submission['submission_notes']) ?>
                                </div>

                                <div style="display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 16px;">
                                    <?php if (!empty($latest_submission['attachment_file'])): ?>
                                        <a href="<?= BASE_URL ?>/<?= e($latest_submission['attachment_file']) ?>" download class="ct-pill ct-pill--dark ct-pill--sm" style="font-size: 11px;">
                                            📎 Download Attached Deliverable
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($latest_submission['external_link'])): ?>
                                        <a href="<?= e($latest_submission['external_link']) ?>" target="_blank" rel="noopener noreferrer" class="ct-pill ct-pill--outline ct-pill--sm" style="font-size: 11px;">
                                            🔗 Open Project Link &nearr;
                                        </a>
                                    <?php endif; ?>
                                </div>

                                <form action="<?= BASE_URL ?>/student/task-details.php?id=<?= $task_id ?>" method="POST" onsubmit="return confirm('Approve this completed deliverable and mark the task as COMPLETED?');">
                                    <input type="hidden" name="action" value="approve_submission">
                                    <button type="submit" class="btn btn-tangerine" style="width: 100%; font-size: 1rem; font-weight: 700; padding: 12px;">
                                        ✓ Approve &amp; Complete Task
                                    </button>
                                </form>
                            </div>
                        <?php else: ?>
                            <div style="background: #FAF8F4; border: 1px dashed var(--line); border-radius: var(--radius-md); padding: 16px; margin-bottom: 16px;">
                                <div style="font-size: 0.92rem; color: var(--ink); font-weight: 600; margin-bottom: 4px;">
                                    ⏳ Waiting for Freelancer Deliverable
                                </div>
                                <p style="font-size: 0.85rem; color: var(--muted-dark); margin: 0;">
                                    <?= e($accepted_applicant['accepted_name'] ?? 'The student') ?> is currently working on this task. Once they submit their completed work, you will be able to inspect attachments, test links, and approve completion here.
                                </p>
                            </div>
                        <?php endif; ?>

                        <div style="display: flex; gap: 0.85rem; flex-wrap: wrap;">
                            <a href="<?= BASE_URL ?>/student/applications.php?task_id=<?= $task_id ?>" class="btn btn-primary">
                                👥 Proposal &amp; Contract Desk &rarr;
                            </a>
                        </div>

                    <?php elseif ($task['status'] === 'COMPLETED'): ?>
                        <div style="background: rgba(16,185,129,0.08); border: 1px solid rgba(16,185,129,0.3); border-radius: var(--radius-md); padding: 16px; margin: 12px 0 18px 0;">
                            <div style="font-size: 1.05rem; font-weight: 700; color: #059669; margin-bottom: 2px;">
                                ✅ Task Successfully Completed
                            </div>
                            <div style="font-size: 0.88rem; color: var(--muted-dark);">
                                Completed by: <strong><?= e($accepted_applicant['accepted_name'] ?? 'Student') ?></strong>
                            </div>
                        </div>

                        <?php if ($latest_submission): ?>
                            <div style="background: #FAF8F4; border: 1px solid var(--line); border-radius: var(--radius-md); padding: 16px; margin-bottom: 18px;">
                                <strong style="font-size: 0.88rem; color: var(--ink); display: block; margin-bottom: 6px;">Approved Deliverable:</strong>
                                <p style="font-size: 0.9rem; color: var(--muted-dark); margin-bottom: 10px; line-height: 1.5; white-space: pre-wrap;"><?= e($latest_submission['submission_notes']) ?></p>
                                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                                    <?php if (!empty($latest_submission['attachment_file'])): ?>
                                        <a href="<?= BASE_URL ?>/<?= e($latest_submission['attachment_file']) ?>" download class="ct-pill ct-pill--dark ct-pill--sm">
                                            📎 Download Files
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($latest_submission['external_link'])): ?>
                                        <a href="<?= e($latest_submission['external_link']) ?>" target="_blank" rel="noopener noreferrer" class="ct-pill ct-pill--outline ct-pill--sm">
                                            🔗 Open Project Link &nearr;
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div style="display: flex; gap: 0.85rem; flex-wrap: wrap;">
                            <a href="<?= BASE_URL ?>/student/reviews.php?task_id=<?= $task_id ?>" class="btn btn-teal">
                                ★ Manage Peer Review
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

            <!-- ACCEPTED STUDENT (HIRED FREELANCER WORKSPACE) -->
            <?php elseif ($is_accepted_student): ?>
                <div class="card-creative card-creative-tangerine" style="margin-bottom: 2rem;">
                    <!-- Banner: You got this task! -->
                    <div style="background: linear-gradient(135deg, rgba(230,194,122,0.25) 0%, rgba(245,158,11,0.15) 100%); border: 1.5px solid var(--gold); border-radius: var(--radius-md); padding: 18px; margin-bottom: 20px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-bottom: 6px;">
                            <span style="font-size: 0.82rem; font-weight: 800; color: #7A5A1E; text-transform: uppercase; letter-spacing: 0.08em; display: flex; align-items: center; gap: 6px;">
                                🎯 Assigned to Me &bull; Contract Active
                            </span>
                            <span class="status-badge status-open" style="font-size: 11px;">
                                Accepted Freelancer
                            </span>
                        </div>
                        <h3 style="font-size: 1.35rem; font-weight: 800; color: var(--ink); margin: 0 0 4px 0;">
                            🎉 You Got This Task!
                        </h3>
                        <p style="font-size: 0.9rem; color: var(--ink); margin: 0; line-height: 1.5;">
                            The client accepted your proposal of <strong>৳ <?= number_format((float)($accepted_applicant['proposed_budget'] ?? $task['budget']), 0) ?></strong>. Complete the brief and submit your deliverables below.
                        </p>
                    </div>

                    <?php if ($task['status'] === 'IN_PROGRESS'): ?>
                        <?php if ($latest_submission && $latest_submission['status'] === 'SUBMITTED'): ?>
                            <!-- Deliverable Submitted Card -->
                            <div style="background: #FAF8F4; border: 1.5px solid #10B981; border-radius: var(--radius-md); padding: 20px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                    <strong style="color: #059669; font-size: 1.05rem; display: flex; align-items: center; gap: 6px;">
                                        ✅ Deliverable Submitted for Review
                                    </strong>
                                    <span style="font-size: 0.76rem; color: var(--muted-dark);">
                                        <?= date('M d, Y g:i A', strtotime($latest_submission['submitted_at'])) ?>
                                    </span>
                                </div>
                                <p style="font-size: 0.88rem; color: var(--muted-dark); margin-bottom: 14px;">
                                    Your work has been submitted to <strong><?= e($task['poster_name']) ?></strong>. Once the client approves your submission, the task will be marked as Completed.
                                </p>

                                <div style="background: #FFF; border: 1px solid var(--line); border-radius: 8px; padding: 14px; margin-bottom: 14px;">
                                    <strong style="font-size: 0.8rem; color: var(--muted-dark); display: block; text-transform: uppercase; margin-bottom: 4px;">Your Submission Notes:</strong>
                                    <div style="font-size: 0.92rem; color: var(--ink); line-height: 1.55; white-space: pre-wrap;"><?= e($latest_submission['submission_notes']) ?></div>
                                </div>

                                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                                    <?php if (!empty($latest_submission['attachment_file'])): ?>
                                        <a href="<?= BASE_URL ?>/<?= e($latest_submission['attachment_file']) ?>" download class="ct-pill ct-pill--dark ct-pill--sm">
                                            📎 Attached File
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($latest_submission['external_link'])): ?>
                                        <a href="<?= e($latest_submission['external_link']) ?>" target="_blank" rel="noopener noreferrer" class="ct-pill ct-pill--outline ct-pill--sm">
                                            🔗 External Link &nearr;
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>

                        <?php else: ?>
                            <!-- Submit Work Form -->
                            <div id="submit-work">
                                <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--ink); margin-bottom: 4px;">
                                    Submit Completed Work
                                </h3>
                                <p style="color: var(--text-secondary); font-size: 0.88rem; margin-bottom: 1.5rem;">
                                    Provide completion details, upload files, or link your deliverables for client review.
                                </p>

                                <form action="<?= BASE_URL ?>/student/task-details.php?id=<?= $task_id ?>" method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="action" value="submit_work">

                                    <div class="form-group" style="margin-bottom: 1.25rem;">
                                        <label for="submission_notes" class="form-label" style="font-weight: 700; font-size: 0.88rem;">
                                            Work Completion Notes / Summary <span style="color: #EF4444;">*</span>
                                        </label>
                                        <textarea 
                                            id="submission_notes" 
                                            name="submission_notes" 
                                            rows="5" 
                                            class="form-control" 
                                            placeholder="Detail the work done, steps completed, or key findings..." 
                                            required
                                            style="font-size: 0.92rem; line-height: 1.6;"
                                        ></textarea>
                                        <small style="color: var(--text-muted); font-size: 0.78rem; display: block; margin-top: 4px;">
                                            Minimum 10 characters required.
                                        </small>
                                    </div>

                                    <div class="form-group" style="margin-bottom: 1.25rem;">
                                        <label for="external_link" class="form-label" style="font-weight: 700; font-size: 0.88rem;">
                                            External Deliverable Link (Optional)
                                        </label>
                                        <input 
                                            type="url" 
                                            id="external_link" 
                                            name="external_link" 
                                            class="form-control" 
                                            placeholder="e.g. https://github.com/username/project or Google Drive link"
                                            style="font-size: 0.92rem; height: 42px;"
                                        >
                                    </div>

                                    <div class="form-group" style="margin-bottom: 1.5rem;">
                                        <label for="attachment" class="form-label" style="font-weight: 700; font-size: 0.88rem;">
                                            Attach Deliverable File (Optional)
                                        </label>
                                        <input 
                                            type="file" 
                                            id="attachment" 
                                            name="attachment" 
                                            class="form-control"
                                            style="font-size: 0.88rem; padding: 8px;"
                                        >
                                        <small style="color: var(--text-muted); font-size: 0.76rem; display: block; margin-top: 4px;">
                                            Accepted formats: ZIP, RAR, PDF, DOCX, TXT, PNG, JPG, PPTX, XLSX (Max 20MB).
                                        </small>
                                    </div>

                                    <button type="submit" class="btn btn-tangerine btn-lg" style="width: 100%; font-weight: 700;">
                                        📤 Submit Deliverable for Review &rarr;
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>

                    <?php elseif ($task['status'] === 'COMPLETED'): ?>
                        <div style="background: rgba(16,185,129,0.08); border: 1.5px solid #10B981; border-radius: var(--radius-md); padding: 20px;">
                            <div style="font-size: 1.25rem; font-weight: 800; color: #059669; margin-bottom: 6px;">
                                🏆 Task Completed &amp; Approved!
                            </div>
                            <p style="font-size: 0.92rem; color: var(--ink); margin-bottom: 14px; line-height: 1.5;">
                                The client approved your work submission. This contract is now officially completed!
                            </p>
                            <a href="<?= BASE_URL ?>/student/reviews.php?task_id=<?= $task_id ?>" class="btn btn-teal">
                                ★ View / Write Review &rarr;
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

            <!-- OTHER APPLICANTS (PENDING / REJECTED NOTICES) -->
            <?php elseif ($existing_app): ?>
                <?php $app_st = strtoupper($existing_app['status']); ?>
                <div class="card-creative card-creative-teal" style="margin-bottom: 2rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <h3 style="font-size: 1.3rem; margin: 0;">
                            Proposal Submission
                        </h3>
                        <span class="status-pill status-<?= ($app_st === 'ACCEPTED') ? 'completed' : (($app_st === 'PENDING') ? 'in-progress' : 'cancelled') ?>">
                            <span class="status-dot"></span> <?= e($app_st) ?>
                        </span>
                    </div>

                    <?php if ($app_st === 'PENDING'): ?>
                        <p style="color: var(--text-secondary); font-size: 0.95rem; margin-bottom: 1rem;">
                            Your proposal was submitted on <strong><?= date('M d, Y', strtotime($existing_app['applied_at'])) ?></strong> with an offered rate of <strong style="color: var(--brand-cobalt);">৳ <?= number_format((float)$existing_app['proposed_budget'], 0) ?></strong>. The task owner is currently reviewing proposals.
                        </p>
                    <?php elseif ($app_st === 'REJECTED'): ?>
                        <div style="background: rgba(239,68,68,0.08); border: 1px solid rgba(239,68,68,0.25); border-radius: 8px; padding: 14px; margin-bottom: 1rem;">
                            <strong style="color: #EF4444; font-size: 0.92rem; display: block; margin-bottom: 4px;">Position Filled</strong>
                            <p style="color: var(--muted-dark); font-size: 0.88rem; margin: 0;">
                                The task owner has selected another student freelancer for this project. Keep exploring other open tasks across campus!
                            </p>
                        </div>
                    <?php endif; ?>

                    <div style="background: var(--surface-subtle); padding: 1.25rem; border-radius: var(--radius-md); font-size: 0.9rem; color: var(--text-secondary); margin-bottom: 1.5rem; line-height: 1.6;">
                        <strong style="color: var(--text-primary); display: block; margin-bottom: 0.35rem;">Your Proposal Pitch:</strong>
                        <?= nl2br(e($existing_app['proposal'])) ?>
                    </div>
                    <a href="<?= BASE_URL ?>/student/my-applications.php" class="btn btn-outline-cobalt btn-sm">
                        View All My Active Proposals &rarr;
                    </a>
                </div>

            <?php elseif ($is_student && $task['status'] === 'OPEN'): ?>
                <!-- Student Proposal Submission Form -->
                <div class="card-creative card-creative-tangerine">
                    <h3 style="font-size: 1.35rem; margin-bottom: 0.35rem;">
                        Submit Your Freelance Proposal
                    </h3>
                    <p style="color: var(--text-secondary); font-size: 0.92rem; margin-bottom: 1.75rem;">
                        Explain your relevant course/technical experience, delivery plan, and proposed rate.
                    </p>

                    <form action="<?= BASE_URL ?>/student/apply.php" method="POST">
                        <input type="hidden" name="task_id" value="<?= $task_id ?>">

                        <div class="form-group">
                            <label for="proposed_budget" class="form-label">
                                Your Proposed Rate (৳) <span style="color: #EF4444;">*</span>
                            </label>
                            <input 
                                type="number" 
                                id="proposed_budget" 
                                name="proposed_budget" 
                                class="form-control" 
                                step="1" 
                                min="0"
                                value="<?= e((string)$task['budget']) ?>"
                                required
                            >
                            <small style="color: var(--text-muted); font-size: 0.82rem; margin-top: 0.35rem; display: block;">
                                Client posted budget is ৳ <?= number_format((float)$task['budget'], 0) ?>. You may offer your rate.
                            </small>
                        </div>

                        <div class="form-group">
                            <label for="proposal" class="form-label">
                                Why are you suited for this project? <span style="color: #EF4444;">*</span>
                            </label>
                            <textarea 
                                id="proposal" 
                                name="proposal" 
                                rows="5" 
                                class="form-control" 
                                placeholder="Describe your relevant skills, past coursework or projects, delivery timeline, and approach..."
                                required
                            ></textarea>
                            <small style="color: var(--text-muted); font-size: 0.82rem; margin-top: 0.35rem; display: block;">
                                Minimum 10 characters required.
                            </small>
                        </div>

                        <button type="submit" class="btn btn-tangerine btn-lg" style="width: 100%;">
                            Submit Proposal to Client &rarr;
                        </button>
                    </form>
                </div>

            <?php elseif ($task['status'] !== 'OPEN'): ?>
                <!-- Status Closed Notice -->
                <div class="card-creative" style="text-align: center; padding: 2.5rem 1.5rem; background: var(--surface-subtle);">
                    <div style="font-size: 2rem; margin-bottom: 0.5rem;">🔒</div>
                    <h4 style="font-size: 1.15rem; margin-bottom: 0.35rem;">
                        Proposals Closed
                    </h4>
                    <p style="font-size: 0.9rem; color: var(--text-muted); margin: 0;">
                        This task is currently <strong><?= e($task['status']) ?></strong> and is not accepting further student proposals.
                    </p>
                </div>

            <?php else: ?>
                <!-- Guest Call To Action -->
                <div class="card-creative" style="text-align: center; padding: 2.5rem 1.5rem;">
                    <h3 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
                        Want to apply for this campus brief?
                    </h3>
                    <p style="color: var(--text-secondary); font-size: 0.92rem; max-width: 440px; margin: 0 auto 1.5rem auto;">
                        Sign in to your university student account to submit your proposal and proposed budget.
                    </p>
                    <div style="display: flex; gap: 0.75rem; justify-content: center;">
                        <a href="<?= BASE_URL ?>/login.php" class="btn btn-primary">
                            Sign In
                        </a>
                        <a href="<?= BASE_URL ?>/register.php" class="btn btn-ghost">
                            Join Free
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right Column: Sidebar Specs -->
        <div>
            <!-- Financial & Timeline Summary -->
            <div class="card-creative" style="margin-bottom: 1.75rem;">
                <h3 style="font-size: 1.15rem; margin-bottom: 1.25rem;">
                    Project Parameters
                </h3>
                
                <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 0.85rem; border-bottom: 1px solid var(--border-light); margin-bottom: 0.85rem;">
                    <span style="color: var(--text-secondary); font-size: 0.92rem;">Client Budget</span>
                    <span class="budget-badge">
                        ৳ <?= number_format((float)$task['budget'], 0) ?>
                    </span>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 0.85rem; border-bottom: 1px solid var(--border-light); margin-bottom: 0.85rem;">
                    <span style="color: var(--text-secondary); font-size: 0.92rem;">Target Deadline</span>
                    <strong style="color: var(--text-primary); font-size: 0.92rem;">
                        <?= date('M d, Y', strtotime($task['deadline'])) ?>
                    </strong>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 0.85rem; border-bottom: 1px solid var(--border-light); margin-bottom: 0.85rem;">
                    <span style="color: var(--text-secondary); font-size: 0.92rem;">Status</span>
                    <span class="status-pill status-<?= $status_clean ?>">
                        <?= e($task['status']) ?>
                    </span>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="color: var(--text-secondary); font-size: 0.92rem;">Applicants</span>
                    <strong style="color: var(--brand-teal); font-size: 0.92rem;">
                        <?= (int)$task['total_applicants'] ?> proposals
                    </strong>
                </div>
            </div>

            <!-- Client Credential Box -->
            <div class="card-creative">
                <h3 style="font-size: 1.15rem; margin-bottom: 1.25rem;">
                    About Client
                </h3>

                <div style="display: flex; align-items: center; gap: 0.85rem; margin-bottom: 1rem;">
                    <div style="width: 48px; height: 48px; border-radius: var(--radius-md); background: var(--grad-cobalt-teal); color: #FFFFFF; font-weight: 700; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                        <?= strtoupper(substr($task['poster_name'], 0, 1)) ?>
                    </div>
                    <div>
                        <strong style="color: var(--text-primary); display: block; font-size: 1rem;">
                            <?= e($task['poster_name']) ?>
                        </strong>
                        <span style="color: var(--text-muted); font-size: 0.82rem;">
                            <?= !empty($task['poster_department']) ? e($task['poster_department']) : 'University Student' ?>
                        </span>
                    </div>
                </div>

                <div style="background: var(--surface-subtle); padding: 0.85rem 1rem; border-radius: var(--radius-md); font-size: 0.84rem; color: var(--text-secondary); line-height: 1.5;">
                    <div style="color: #F59E0B; font-weight: 700; margin-bottom: 0.25rem;">
                        ★ Verified University Member
                    </div>
                    100% Academic Trust Guarantee &bull; 0% Fee
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>

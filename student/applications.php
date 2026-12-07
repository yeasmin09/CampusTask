<?php
/**
 * CampusTask - Manage Task Proposals (Task Owner View)
 * 
 * Midnight Navy + Champagne Gold Theme
 * Review incoming applicant proposals, accept candidates, mark complete
 */

$page_title = 'Manage Proposals';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Strict backend check: Student role required
require_student();

$current_student_id = current_user_id();
$task_id = (int)($_REQUEST['task_id'] ?? 0);

if ($task_id <= 0) {
    set_flash('error', 'Invalid task specified.');
    redirect('student/dashboard.php');
}

// 1. Fetch Task Details and Verify Ownership
$stmt = $pdo->prepare('
    SELECT t.task_id, t.poster_id, t.title, t.description, t.budget, t.deadline, t.status, c.category_name
    FROM tasks t
    LEFT JOIN categories c ON t.category_id = c.category_id
    WHERE t.task_id = :id
    LIMIT 1
');
$stmt->execute([':id' => $task_id]);
$task = $stmt->fetch();

if (!$task) {
    set_flash('error', 'Task not found.');
    redirect('student/dashboard.php');
}

if ((int)$task['poster_id'] !== $current_student_id) {
    set_flash('error', 'Access denied. You can only manage proposals for tasks you posted.');
    redirect('student/dashboard.php');
}

// 2. Handle POST Actions (Accept, Reject, Mark Completed, Cancel Task)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';
    $application_id = (int)($_POST['application_id'] ?? 0);

    // ACTION: Accept Applicant (Mandatory Database Transaction)
    if ($action === 'accept') {
        if ($task['status'] !== 'OPEN') {
            set_flash('error', 'Applicants can only be accepted when the task is OPEN.');
            redirect('student/applications.php?task_id=' . $task_id);
        }

        if ($application_id <= 0) {
            set_flash('error', 'Invalid application selected.');
            redirect('student/applications.php?task_id=' . $task_id);
        }

        $app_check = $pdo->prepare('SELECT application_id, status FROM applications WHERE application_id = :app_id AND task_id = :task_id LIMIT 1');
        $app_check->execute([':app_id' => $application_id, ':task_id' => $task_id]);
        $app_row = $app_check->fetch();

        if (!$app_row || $app_row['status'] !== 'PENDING') {
            set_flash('error', 'Application is no longer pending or does not exist.');
            redirect('student/applications.php?task_id=' . $task_id);
        }

        try {
            $pdo->beginTransaction();

            $accept_stmt = $pdo->prepare('UPDATE applications SET status = "ACCEPTED" WHERE application_id = :app_id');
            $accept_stmt->execute([':app_id' => $application_id]);

            $reject_others_stmt = $pdo->prepare('
                UPDATE applications 
                SET status = "REJECTED" 
                WHERE task_id = :task_id AND application_id != :app_id AND status = "PENDING"
            ');
            $reject_others_stmt->execute([
                ':task_id' => $task_id,
                ':app_id'  => $application_id
            ]);

            $task_status_stmt = $pdo->prepare('UPDATE tasks SET status = "IN_PROGRESS", updated_at = NOW() WHERE task_id = :task_id');
            $task_status_stmt->execute([':task_id' => $task_id]);

            $pdo->commit();

            set_flash('success', 'Applicant accepted! Task is now IN_PROGRESS and candidate notified.');
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('error', 'Transaction failed: Unable to accept application.');
        }

        redirect('student/applications.php?task_id=' . $task_id);
    }

    // ACTION: Reject a single application
    if ($action === 'reject') {
        if ($task['status'] !== 'OPEN') {
            set_flash('error', 'Cannot reject applications on non-open tasks.');
            redirect('student/applications.php?task_id=' . $task_id);
        }

        $reject_stmt = $pdo->prepare('
            UPDATE applications 
            SET status = "REJECTED" 
            WHERE application_id = :app_id AND task_id = :task_id AND status = "PENDING"
        ');
        $reject_stmt->execute([':app_id' => $application_id, ':task_id' => $task_id]);

        set_flash('info', 'Proposal has been rejected.');
        redirect('student/applications.php?task_id=' . $task_id);
    }

    // ACTION: Approve Student Deliverable & Mark task as COMPLETED
    if ($action === 'complete' || $action === 'approve_submission') {
        if ($task['status'] !== 'IN_PROGRESS') {
            set_flash('error', 'Only tasks currently IN_PROGRESS can be approved as COMPLETED.');
            redirect('student/applications.php?task_id=' . $task_id);
        }

        // Strict verification: an active submission MUST exist
        $sub_check = $pdo->prepare('SELECT submission_id FROM task_submissions WHERE task_id = :id AND status = "SUBMITTED" ORDER BY submission_id DESC LIMIT 1');
        $sub_check->execute([':id' => $task_id]);
        $sub_row = $sub_check->fetch();

        if (!$sub_row) {
            set_flash('error', 'Cannot complete task: The assigned student has not submitted completed work yet. Tasks must be delivered and reviewed before completion.');
            redirect('student/applications.php?task_id=' . $task_id);
        }

        try {
            $pdo->beginTransaction();

            $up_sub = $pdo->prepare('UPDATE task_submissions SET status = "APPROVED", reviewed_at = NOW() WHERE submission_id = :sub_id');
            $up_sub->execute([':sub_id' => $sub_row['submission_id']]);

            $complete_stmt = $pdo->prepare('UPDATE tasks SET status = "COMPLETED", updated_at = NOW() WHERE task_id = :task_id');
            $complete_stmt->execute([':task_id' => $task_id]);

            $pdo->commit();

            set_flash('success', 'Deliverable approved! Task has been marked as COMPLETED. You can now write a review for the student freelancer.');
            redirect('student/reviews.php?task_id=' . $task_id);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            set_flash('error', 'Transaction error: ' . $e->getMessage());
            redirect('student/applications.php?task_id=' . $task_id);
        }
    }

    // ACTION: Request Revision from Student
    if ($action === 'request_revision') {
        if ($task['status'] !== 'IN_PROGRESS') {
            set_flash('error', 'Revisions can only be requested on IN_PROGRESS tasks.');
            redirect('student/applications.php?task_id=' . $task_id);
        }

        $sub_check = $pdo->prepare('SELECT submission_id FROM task_submissions WHERE task_id = :id AND status = "SUBMITTED" ORDER BY submission_id DESC LIMIT 1');
        $sub_check->execute([':id' => $task_id]);
        $sub_row = $sub_check->fetch();

        if (!$sub_row) {
            set_flash('error', 'No active submission found to request revision for.');
            redirect('student/applications.php?task_id=' . $task_id);
        }

        $rev_notes = trim($_POST['revision_notes'] ?? '');
        $up_rev = $pdo->prepare('UPDATE task_submissions SET status = "REVISION_REQUESTED", review_notes = :notes, reviewed_at = NOW() WHERE submission_id = :sub_id');
        $up_rev->execute([':notes' => $rev_notes ?: null, ':sub_id' => $sub_row['submission_id']]);

        set_flash('info', 'Revision requested. The student freelancer has been notified to adjust their deliverable.');
        redirect('student/applications.php?task_id=' . $task_id);
    }

    // ACTION: Cancel task
    if ($action === 'cancel') {
        if ($task['status'] === 'COMPLETED' || $task['status'] === 'CANCELLED') {
            set_flash('error', 'This task cannot be cancelled.');
            redirect('student/applications.php?task_id=' . $task_id);
        }

        try {
            $pdo->beginTransaction();

            $cancel_apps = $pdo->prepare('UPDATE applications SET status = "REJECTED" WHERE task_id = :task_id AND status = "PENDING"');
            $cancel_apps->execute([':task_id' => $task_id]);

            $cancel_task = $pdo->prepare('UPDATE tasks SET status = "CANCELLED", updated_at = NOW() WHERE task_id = :task_id');
            $cancel_task->execute([':task_id' => $task_id]);

            $pdo->commit();
            set_flash('info', 'Task has been cancelled.');
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('error', 'Failed to cancel task.');
        }

        redirect('student/applications.php?task_id=' . $task_id);
    }
}

// 3. Fetch All Applicants for this Task
$applicants_stmt = $pdo->prepare('
    SELECT 
        a.application_id,
        a.proposal,
        a.proposed_budget,
        a.status AS app_status,
        a.applied_at,
        u.user_id AS applicant_user_id,
        u.full_name AS applicant_name,
        u.email AS applicant_email,
        p.student_id,
        p.department,
        p.bio
    FROM applications a
    JOIN users u ON a.applicant_id = u.user_id
    LEFT JOIN profiles p ON u.user_id = p.user_id
    WHERE a.task_id = :task_id
    ORDER BY 
        CASE a.status 
            WHEN "ACCEPTED" THEN 1
            WHEN "PENDING" THEN 2
            WHEN "REJECTED" THEN 3
            ELSE 4 
        END,
        a.application_id ASC
');
$applicants_stmt->execute([':task_id' => $task_id]);
$applicants = $applicants_stmt->fetchAll();

// 4. Fetch Accepted Applicant & Latest Deliverable Submission
$accepted_applicant = null;
$accepted_stmt = $pdo->prepare('
    SELECT a.*, u.full_name AS accepted_name, u.email AS accepted_email, p.student_id, p.department
    FROM applications a
    JOIN users u ON a.applicant_id = u.user_id
    LEFT JOIN profiles p ON u.user_id = p.user_id
    WHERE a.task_id = :task_id AND a.status = "ACCEPTED"
    LIMIT 1
');
$accepted_stmt->execute([':task_id' => $task_id]);
$accepted_applicant = $accepted_stmt->fetch();

$latest_submission = null;
try {
    $sub_stmt = $pdo->prepare('
        SELECT * FROM task_submissions 
        WHERE task_id = :task_id 
        ORDER BY submission_id DESC 
        LIMIT 1
    ');
    $sub_stmt->execute([':task_id' => $task_id]);
    $latest_submission = $sub_stmt->fetch();
} catch (Exception $e) {
    // If table not present
}

$t_status = strtoupper($task['status']);
$taskBadge = $t_status === 'OPEN' ? 'status-open' : ($t_status === 'COMPLETED' ? 'status-completed' : ($t_status === 'IN_PROGRESS' ? 'status-in-progress' : 'status-cancelled'));

require_once __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 1200px; margin: 10px auto 50px auto;">
    <!-- Brief Overview Header Card -->
    <div class="ct-card sr" style="margin-bottom: 28px; padding: 32px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px; margin-bottom: 18px;">
            <div>
                <div class="ct-tag" style="margin-bottom: 8px;">✦ PROPOSAL &amp; CONTRACT DESK</div>
                <h1 style="font-size: clamp(1.8rem, 3.5vw, 2.5rem); font-weight: 800; color: var(--ink); margin: 0 0 6px 0;">
                    <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= e($task['task_id']) ?>" style="color: var(--ink);">
                        <?= e($task['title']) ?>
                    </a>
                </h1>
            </div>
            <div>
                <span class="status-badge <?= $taskBadge ?>">
                    <?php if ($t_status === 'IN_PROGRESS'): ?><span class="pulse-dot"></span><?php endif; ?>
                    <?= e($task['status']) ?>
                </span>
            </div>
        </div>

        <div style="display: flex; gap: 24px; flex-wrap: wrap; margin-bottom: 16px; font-size: 0.95rem; color: var(--muted-dark);">
            <div><strong>Category:</strong> <span style="color: var(--ink);"><?= e($task['category_name'] ?? 'General') ?></span></div>
            <div><strong>Budget:</strong> <span style="color: var(--ink); font-weight: 700;">৳<?= number_format((float)$task['budget'], 0) ?></span></div>
            <div><strong>Deadline:</strong> <span style="color: var(--ink);"><?= date('M d, Y', strtotime($task['deadline'])) ?></span></div>
            <?php if ($accepted_applicant): ?>
                <div><strong>Assigned Freelancer:</strong> <span style="color: var(--ink); font-weight: 700;"><?= e($accepted_applicant['accepted_name']) ?></span></div>
            <?php endif; ?>
        </div>

        <p style="color: var(--muted-dark); line-height: 1.6; margin-bottom: 24px; font-size: 0.95rem;">
            <?= nl2br(e($task['description'])) ?>
        </p>

        <!-- DELIVERABLE REVIEW & APPROVAL SECTION (When IN_PROGRESS) -->
        <?php if ($task['status'] === 'IN_PROGRESS'): ?>
            <div style="margin-bottom: 24px;">
                <?php if ($latest_submission && $latest_submission['status'] === 'SUBMITTED'): ?>
                    <div style="background: linear-gradient(135deg, rgba(245,158,11,0.06) 0%, rgba(230,194,122,0.12) 100%); border: 2px solid var(--gold); border-radius: var(--radius-md); padding: 24px;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 10px; margin-bottom: 14px;">
                            <div>
                                <span style="font-size: 0.8rem; font-weight: 800; color: #7A5A1E; text-transform: uppercase; letter-spacing: 0.08em; display: inline-block; margin-bottom: 4px;">
                                    🔔 Deliverable Submitted for Client Review
                                </span>
                                <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--ink); margin: 0;">
                                    Work Submitted by <?= e($accepted_applicant['accepted_name'] ?? 'Freelancer') ?>
                                </h3>
                            </div>
                            <span style="font-size: 0.82rem; color: var(--muted-dark); background: #FFF; padding: 4px 10px; border-radius: 999px; border: 1px solid var(--line);">
                                <?= date('M d, Y g:i A', strtotime($latest_submission['submitted_at'])) ?>
                            </span>
                        </div>

                        <div style="background: #FFF; border: 1px solid var(--line); border-radius: 8px; padding: 16px; margin-bottom: 16px;">
                            <strong style="font-size: 0.8rem; color: var(--muted-dark); display: block; text-transform: uppercase; margin-bottom: 6px;">Freelancer Submission Notes:</strong>
                            <div style="font-size: 0.95rem; color: var(--ink); line-height: 1.6; white-space: pre-wrap;"><?= e($latest_submission['submission_notes']) ?></div>
                        </div>

                        <div style="display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 20px;">
                            <?php if (!empty($latest_submission['attachment_file'])): ?>
                                <a href="<?= BASE_URL ?>/<?= e($latest_submission['attachment_file']) ?>" download class="ct-pill ct-pill--dark ct-pill--sm">
                                    📎 Download Attached Deliverable
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($latest_submission['external_link'])): ?>
                                <a href="<?= e($latest_submission['external_link']) ?>" target="_blank" rel="noopener noreferrer" class="ct-pill ct-pill--outline ct-pill--sm">
                                    🔗 Open Project Link &nearr;
                                </a>
                            <?php endif; ?>
                        </div>

                        <div style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
                            <form action="<?= BASE_URL ?>/student/applications.php?task_id=<?= e($task_id) ?>" method="POST" style="display: inline;" onsubmit="return confirm('Approve this completed deliverable and mark the task as COMPLETED?');">
                                <input type="hidden" name="action" value="complete">
                                <button type="submit" class="ct-pill ct-pill--gold" style="padding: 10px 22px; font-weight: 700; font-size: 0.95rem;">
                                    ✓ Approve &amp; Complete Task
                                </button>
                            </form>

                            <button type="button" class="ct-pill ct-pill--dark ct-pill--sm" onclick="document.getElementById('revision-form-box').style.display = document.getElementById('revision-form-box').style.display === 'none' ? 'block' : 'none';">
                                ↺ Request Changes / Revision
                            </button>
                        </div>

                        <div id="revision-form-box" style="display: none; margin-top: 16px; padding-top: 16px; border-top: 1px dashed var(--line);">
                            <form action="<?= BASE_URL ?>/student/applications.php?task_id=<?= e($task_id) ?>" method="POST">
                                <input type="hidden" name="action" value="request_revision">
                                <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--ink); margin-bottom: 6px;">Notes for Student Revision:</label>
                                <textarea name="revision_notes" rows="3" class="form-control" placeholder="Specify what adjustments or fixes are needed..." style="width: 100%; margin-bottom: 10px; font-size: 0.9rem;" required></textarea>
                                <button type="submit" class="ct-pill ct-pill--dark ct-pill--sm">Submit Revision Request</button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="background: #FAF8F4; border: 1.5px dashed var(--line); border-radius: var(--radius-md); padding: 18px;">
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 4px;">
                            <span style="font-size: 1.1rem;">⏳</span>
                            <strong style="color: var(--ink); font-size: 0.98rem;">Waiting for Student Deliverable</strong>
                        </div>
                        <p style="color: var(--muted-dark); font-size: 0.88rem; margin: 0; line-height: 1.5;">
                            <strong><?= e($accepted_applicant['accepted_name'] ?? 'The assigned student') ?></strong> is currently executing this contract. The &ldquo;Approve &amp; Complete&rdquo; action will be enabled here once they submit their completed deliverable.
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($task['status'] === 'COMPLETED'): ?>
            <div style="background: rgba(16,185,129,0.08); border: 1px solid rgba(16,185,129,0.3); border-radius: var(--radius-md); padding: 18px; margin-bottom: 24px;">
                <div style="font-size: 1.05rem; font-weight: 700; color: #059669; margin-bottom: 4px;">
                    ✅ Task Successfully Completed
                </div>
                <p style="color: var(--muted-dark); font-size: 0.88rem; margin: 0 0 12px 0;">
                    Delivered by <strong><?= e($accepted_applicant['accepted_name'] ?? 'Student Freelancer') ?></strong> and approved.
                </p>
                <a href="<?= BASE_URL ?>/student/reviews.php?task_id=<?= e($task_id) ?>" class="ct-pill ct-pill--gold ct-pill--sm">
                    ★ Write or View Peer Review &rarr;
                </a>
            </div>
        <?php endif; ?>

        <!-- Task Management Actions Footer -->
        <div style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center; padding-top: 18px; border-top: 1px solid var(--line);">
            <?php if (in_array($task['status'], ['OPEN', 'IN_PROGRESS'], true)): ?>
                <form action="<?= BASE_URL ?>/student/applications.php?task_id=<?= e($task_id) ?>" method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="cancel">
                    <button type="submit" class="ct-pill ct-pill--dark ct-pill--sm" style="color: #EF4444 !important; border-color: rgba(239,68,68,0.4);" onclick="return confirm('Are you sure you want to cancel this task?');">
                        Cancel Task
                    </button>
                </form>
            <?php endif; ?>

            <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= e($task_id) ?>" class="ct-pill ct-pill--outline ct-pill--sm">
                View Task Page &nearr;
            </a>

            <a href="<?= BASE_URL ?>/student/dashboard.php" class="ct-pill ct-pill--dark ct-pill--sm" style="margin-left: auto;">
                &larr; Back to Workspace
            </a>
        </div>
    </div>

    <!-- Incoming Applicants List Card -->
    <div class="ct-card sr">
        <div style="margin-bottom: 20px; border-bottom: 1px solid var(--line); padding-bottom: 14px;">
            <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--ink); margin: 0;">
                Incoming Proposals (<?= count($applicants) ?>)
            </h3>
            <p style="font-size: 0.82rem; color: var(--muted-dark); margin: 2px 0 0 0;">
                Review pitches and accept the best campus talent
            </p>
        </div>

        <?php if (empty($applicants)): ?>
            <div style="text-align: center; padding: 48px 20px; background: #FAF8F4; border-radius: 16px;">
                <div style="font-size: 2.2rem; margin-bottom: 10px;">👥</div>
                <h4 style="font-size: 1.15rem; color: var(--ink); margin-bottom: 6px;">No proposals yet</h4>
                <p style="color: var(--muted-dark); font-size: 0.92rem; margin: 0;">
                    Student freelancers across campus will appear here as soon as they submit proposals.
                </p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="ct-table">
                    <thead>
                        <tr>
                            <th>#ID</th>
                            <th>Student</th>
                            <th>Department / ID</th>
                            <th>Offered Rate</th>
                            <th>Pitch & Proposal</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applicants as $app): ?>
                            <?php 
                                $app_st = strtoupper($app['app_status']);
                                $appBadgeClass = $app_st === 'ACCEPTED' ? 'status-completed' : ($app_st === 'PENDING' ? 'status-in-progress' : 'status-cancelled');
                            ?>
                            <tr>
                                <td style="font-family: monospace; color: var(--muted-dark); font-size: 0.88rem;">
                                    #<?= (int)($app['application_id'] ?? 0) ?>
                                </td>
                                <td>
                                    <strong><?= e($app['applicant_name']) ?></strong>
                                    <div style="font-size: 0.78rem; color: var(--muted-dark);"><?= e($app['applicant_email']) ?></div>
                                </td>
                                <td style="font-size: 0.86rem; color: var(--ink);">
                                    <?= !empty($app['department']) ? e($app['department']) : 'Student' ?><br>
                                    <span style="color: var(--muted-dark); font-size: 0.78rem;">
                                        <?= !empty($app['student_id']) ? e($app['student_id']) : 'ID: Verified' ?>
                                    </span>
                                </td>
                                <td style="font-weight: 700; color: var(--ink);">
                                    ৳<?= number_format((float)$app['proposed_budget'], 0) ?>
                                </td>
                                <td style="max-width: 320px;">
                                    <div style="font-size: 0.88rem; color: var(--muted-dark); line-height: 1.55;">
                                        <?= nl2br(e($app['proposal'])) ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge <?= $appBadgeClass ?>">
                                        <?php if ($app_st === 'PENDING'): ?>
                                            <span class="pulse-dot"></span>
                                        <?php endif; ?>
                                        <?= e($app['app_status']) ?>
                                    </span>
                                </td>
                                <td style="color: var(--muted-dark); font-size: 0.85rem;">
                                    <?= date('M d', strtotime($app['applied_at'])) ?>
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <?php if ($task['status'] === 'OPEN' && $app['app_status'] === 'PENDING'): ?>
                                        <form action="<?= BASE_URL ?>/student/applications.php?task_id=<?= e($task_id) ?>" method="POST" style="display: inline-block;">
                                            <input type="hidden" name="action" value="accept">
                                            <input type="hidden" name="application_id" value="<?= e($app['application_id']) ?>">
                                            <button 
                                                type="submit" 
                                                class="ct-pill ct-pill--gold ct-pill--sm"
                                                onclick="return confirm('Accept this student? Other pending applications will be rejected and the task marked IN_PROGRESS.');"
                                            >
                                                Accept
                                            </button>
                                        </form>

                                        <form action="<?= BASE_URL ?>/student/applications.php?task_id=<?= e($task_id) ?>" method="POST" style="display: inline-block;">
                                            <input type="hidden" name="action" value="reject">
                                            <input type="hidden" name="application_id" value="<?= e($app['application_id']) ?>">
                                            <button 
                                                type="submit" 
                                                class="ct-pill ct-pill--dark ct-pill--sm"
                                                style="color: #EF4444 !important; border-color: rgba(239,68,68,0.4);"
                                                onclick="return confirm('Reject this proposal?');"
                                            >
                                                Reject
                                            </button>
                                        </form>
                                    <?php elseif ($app['app_status'] === 'ACCEPTED'): ?>
                                        <span class="status-badge status-completed" style="font-weight: 700;">🎯 Selected Collaborator</span>
                                    <?php elseif ($app['app_status'] === 'REJECTED'): ?>
                                        <span class="status-badge status-cancelled">Rejected</span>
                                    <?php else: ?>
                                        <span class="status-badge status-cancelled">Not Selected</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>

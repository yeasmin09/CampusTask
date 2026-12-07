<?php
/**
 * CampusTask - My Proposals & Applications
 * 
 * Midnight Navy + Champagne Gold Theme
 * White cards, hover tables, status badges & pill action buttons
 */

$page_title = 'My Proposals';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Strict backend check: Only STUDENT users can view own applications
require_student();

$current_student_id = current_user_id();

// Handle Application Withdrawal (POST Request)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';
    $application_id = (int)($_POST['application_id'] ?? 0);

    if ($action === 'withdraw' && $application_id > 0) {
        $stmt = $pdo->prepare('
            SELECT application_id, task_id, status 
            FROM applications 
            WHERE application_id = :app_id AND applicant_id = :student_id 
            LIMIT 1
        ');
        $stmt->execute([
            ':app_id'     => $application_id,
            ':student_id' => $current_student_id
        ]);
        $app = $stmt->fetch();

        if (!$app) {
            set_flash('error', 'Application not found or unauthorized.');
        } elseif ($app['status'] !== 'PENDING') {
            set_flash('error', 'Only PENDING applications can be withdrawn (Current Status: ' . $app['status'] . ').');
        } else {
            $update_stmt = $pdo->prepare('
                UPDATE applications 
                SET status = "WITHDRAWN" 
                WHERE application_id = :app_id
            ');
            $update_stmt->execute([':app_id' => $application_id]);

            set_flash('success', 'Your proposal has been withdrawn.');
        }

        redirect('student/my-applications.php');
    }
}

// Filter by Status (Optional query param)
$status_filter = trim($_GET['status'] ?? '');

// Fetch all applications submitted by the logged-in student
$sql = "
    SELECT 
        a.application_id,
        a.task_id,
        a.proposal,
        a.proposed_budget,
        a.status AS app_status,
        a.applied_at,
        t.title AS task_title,
        t.budget AS task_budget,
        t.deadline AS task_deadline,
        t.status AS task_status,
        c.category_name,
        poster.full_name AS poster_name
    FROM applications a
    JOIN tasks t ON a.task_id = t.task_id
    LEFT JOIN categories c ON t.category_id = c.category_id
    JOIN users poster ON t.poster_id = poster.user_id
    WHERE a.applicant_id = :student_id
";

$params = [':student_id' => $current_student_id];

if (in_array($status_filter, ['PENDING', 'ACCEPTED', 'REJECTED', 'WITHDRAWN'], true)) {
    $sql .= " AND a.status = :status";
    $params[':status'] = $status_filter;
}

$sql .= " ORDER BY a.application_id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$my_applications = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 1200px; margin: 10px auto 50px auto;">
    <!-- Page Header & Action -->
    <div class="sr" style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 28px; flex-wrap: wrap; gap: 16px;">
        <div>
            <div class="ct-tag" style="margin-bottom: 8px;">✦ FREELANCER DESK</div>
            <h1 style="font-size: clamp(2rem, 4vw, 2.8rem); font-weight: 800; color: var(--white); margin: 0 0 6px 0;">
                My Submitted Proposals
            </h1>
            <p style="color: var(--muted); font-size: 0.95rem; margin: 0;">
                Track the status and client decisions on your freelance project applications.
            </p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/student/tasks.php" class="ct-pill ct-pill--gold">
                Explore Open Tasks &rarr;
            </a>
        </div>
    </div>

    <!-- Status Filter Buttons Row -->
    <div class="sr" style="display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 24px;">
        <a href="<?= BASE_URL ?>/student/my-applications.php" 
           class="ct-pill <?= empty($status_filter) ? 'ct-pill--gold' : 'ct-pill--outline' ?> ct-pill--sm">
           All Proposals
        </a>
        <a href="<?= BASE_URL ?>/student/my-applications.php?status=PENDING" 
           class="ct-pill <?= ($status_filter === 'PENDING') ? 'ct-pill--gold' : 'ct-pill--outline' ?> ct-pill--sm">
           Pending Decision
        </a>
        <a href="<?= BASE_URL ?>/student/my-applications.php?status=ACCEPTED" 
           class="ct-pill <?= ($status_filter === 'ACCEPTED') ? 'ct-pill--gold' : 'ct-pill--outline' ?> ct-pill--sm">
           Accepted Gigs
        </a>
        <a href="<?= BASE_URL ?>/student/my-applications.php?status=REJECTED" 
           class="ct-pill <?= ($status_filter === 'REJECTED') ? 'ct-pill--gold' : 'ct-pill--outline' ?> ct-pill--sm">
           Rejected
        </a>
        <a href="<?= BASE_URL ?>/student/my-applications.php?status=WITHDRAWN" 
           class="ct-pill <?= ($status_filter === 'WITHDRAWN') ? 'ct-pill--gold' : 'ct-pill--outline' ?> ct-pill--sm">
           Withdrawn
        </a>
    </div>

    <!-- White Card with Applications Table -->
    <div class="ct-card sr">
        <div style="margin-bottom: 20px; border-bottom: 1px solid var(--line); padding-bottom: 14px; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--ink); margin: 0;">
                    Applications Log (<?= count($my_applications) ?>)
                </h3>
                <p style="font-size: 0.82rem; color: var(--muted-dark); margin: 2px 0 0 0;">
                    Complete history of your submissions
                </p>
            </div>
        </div>

        <?php if (empty($my_applications)): ?>
            <div style="text-align: center; padding: 48px 20px; background: #FAF8F4; border-radius: 16px;">
                <div style="font-size: 2.2rem; margin-bottom: 10px;">📄</div>
                <h4 style="font-size: 1.15rem; color: var(--ink); margin-bottom: 6px;">No proposals found</h4>
                <p style="color: var(--muted-dark); font-size: 0.92rem; margin-bottom: 20px;">
                    You haven't submitted any proposals matching this criteria.
                </p>
                <a href="<?= BASE_URL ?>/student/tasks.php" class="ct-pill ct-pill--gold ct-pill--sm">
                    Browse Marketplace &rarr;
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="ct-table">
                    <thead>
                        <tr>
                            <th>#ID</th>
                            <th>Project Brief</th>
                            <th>Client</th>
                            <th>Client Budget</th>
                            <th>Your Offer</th>
                            <th>Status</th>
                            <th>Submitted</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($my_applications as $app): ?>
                            <?php 
                                $a_status = strtoupper($app['app_status']);
                                if ($a_status === 'ACCEPTED') {
                                    $badgeClass = 'status-completed';
                                } elseif ($a_status === 'PENDING') {
                                    $badgeClass = 'status-in-progress';
                                } else {
                                    $badgeClass = 'status-cancelled';
                                }
                            ?>
                            <tr>
                                <td style="font-family: monospace; color: var(--muted-dark); font-size: 0.88rem;">
                                    #<?= (int)($app['application_id'] ?? 0) ?>
                                </td>
                                <td>
                                    <strong>
                                        <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= e($app['task_id']) ?>" style="color: var(--ink); font-size: 0.95rem;">
                                            <?= e($app['task_title']) ?>
                                        </a>
                                    </strong>
                                    <div style="font-size: 0.78rem; color: var(--muted-dark); margin-top: 3px;">
                                        <?= e($app['category_name'] ?? 'General') ?> &bull; Due <?= date('M d', strtotime($app['task_deadline'] ?? $app['deadline'] ?? date('Y-m-d'))) ?>
                                    </div>
                                    <div style="font-size: 0.82rem; color: var(--muted-dark); margin-top: 5px; font-style: italic; max-width: 320px;">
                                        &ldquo;<?= e(mb_strimwidth($app['proposal'] ?? '', 0, 75, '...')) ?>&rdquo;
                                    </div>
                                </td>
                                <td style="color: var(--ink); font-weight: 500;">
                                    <?= e($app['poster_name'] ?? 'Task Poster') ?>
                                </td>
                                <td style="color: var(--muted-dark); font-weight: 500;">
                                    ৳<?= number_format((float)($app['task_budget'] ?? $app['budget'] ?? 0), 0) ?>
                                </td>
                                <td style="font-weight: 700; color: var(--ink);">
                                    ৳<?= number_format((float)($app['proposed_budget'] ?? 0), 0) ?>
                                </td>
                                <td>
                                    <span class="status-badge <?= $badgeClass ?>">
                                        <?php if ($a_status === 'PENDING'): ?>
                                            <span class="pulse-dot"></span>
                                        <?php endif; ?>
                                        <?= $a_status === 'ACCEPTED' ? 'ACCEPTED (HIRED)' : e($app['app_status'] ?? 'PENDING') ?>
                                    </span>
                                </td>
                                <td style="color: var(--muted-dark); font-size: 0.85rem;">
                                    <?= date('M d, Y', strtotime($app['applied_at'] ?? date('Y-m-d'))) ?>
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <?php if ($app['app_status'] === 'PENDING'): ?>
                                        <form action="<?= BASE_URL ?>/student/my-applications.php" method="POST" style="display: inline-block;">
                                            <input type="hidden" name="action" value="withdraw">
                                            <input type="hidden" name="application_id" value="<?= e($app['application_id']) ?>">
                                            <button 
                                                type="submit" 
                                                class="ct-pill ct-pill--dark ct-pill--sm"
                                                onclick="return confirm('Are you sure you want to withdraw this proposal?');"
                                                style="color: #EF4444 !important; border-color: rgba(239, 68, 68, 0.4);"
                                            >
                                                Withdraw
                                            </button>
                                        </form>
                                    <?php elseif ($app['app_status'] === 'ACCEPTED' && $app['task_status'] === 'IN_PROGRESS'): ?>
                                        <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= e($app['task_id']) ?>#submit-work" class="ct-pill ct-pill--gold ct-pill--sm">
                                            🎯 Submit Work &rarr;
                                        </a>
                                    <?php elseif ($app['app_status'] === 'ACCEPTED' && $app['task_status'] === 'COMPLETED'): ?>
                                        <a href="<?= BASE_URL ?>/student/reviews.php?task_id=<?= e($app['task_id']) ?>" class="ct-pill ct-pill--gold ct-pill--sm">
                                            Leave Review
                                        </a>
                                    <?php else: ?>
                                        <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= e($app['task_id']) ?>" class="ct-pill ct-pill--dark ct-pill--sm">
                                            View Task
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
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>

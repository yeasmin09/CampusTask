<?php
/**
 * CampusTask - Peer Reviews & Reputation Ratings
 * 
 * Midnight Navy + Champagne Gold Theme
 * White cards, gold star ratings, avatar initials & verified peer feedback
 */

$page_title = 'Peer Review & Reputation';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Strict backend check: Student role required
require_student();

$current_user_id = current_user_id();
$task_id = (int)($_REQUEST['task_id'] ?? 0);

if ($task_id <= 0) {
    set_flash('error', 'Invalid task specified.');
    redirect('student/dashboard.php');
}

// 1. Fetch Task Details
$task_stmt = $pdo->prepare('
    SELECT t.task_id, t.title, t.description, t.budget, t.deadline, t.status, t.poster_id,
           poster.full_name AS poster_name
    FROM tasks t
    JOIN users poster ON t.poster_id = poster.user_id
    WHERE t.task_id = :id
    LIMIT 1
');
$task_stmt->execute([':id' => $task_id]);
$task = $task_stmt->fetch();

if (!$task) {
    set_flash('error', 'Task not found.');
    redirect('student/dashboard.php');
}

if ($task['status'] !== 'COMPLETED') {
    set_flash('error', 'Reviews can only be submitted for COMPLETED tasks (Current Status: ' . $task['status'] . ').');
    redirect('student/dashboard.php');
}

// 2. Fetch the Accepted Freelancer for this Task
$app_stmt = $pdo->prepare('
    SELECT a.application_id, a.applicant_id, freelancer.full_name AS freelancer_name
    FROM applications a
    JOIN users freelancer ON a.applicant_id = freelancer.user_id
    WHERE a.task_id = :task_id AND a.status = "ACCEPTED"
    LIMIT 1
');
$app_stmt->execute([':task_id' => $task_id]);
$accepted_applicant = $app_stmt->fetch();

if (!$accepted_applicant) {
    set_flash('error', 'No accepted freelancer found for this task.');
    redirect('student/dashboard.php');
}

$poster_id = (int)$task['poster_id'];
$freelancer_id = (int)$accepted_applicant['applicant_id'];

// 3. Derive Reviewer and Reviewee strictly on the server
$is_poster = ($current_user_id === $poster_id);
$is_freelancer = ($current_user_id === $freelancer_id);

if (!$is_poster && !$is_freelancer) {
    set_flash('error', 'Only the task poster and the accepted freelancer can submit a review for this task.');
    redirect('student/dashboard.php');
}

if ($is_poster) {
    $reviewer_id = $poster_id;
    $reviewee_id = $freelancer_id;
    $reviewee_name = $accepted_applicant['freelancer_name'] ?? $accepted_applicant['full_name'] ?? 'Freelancer';
    $reviewee_role_label = 'Freelancer';
} else {
    $reviewer_id = $freelancer_id;
    $reviewee_id = $poster_id;
    $reviewee_name = $task['poster_name'] ?? 'Task Client';
    $reviewee_role_label = 'Task Client';
}

// 4. Check if current user has already submitted a review
$existing_review_stmt = $pdo->prepare('
    SELECT review_id, rating, comment, created_at
    FROM reviews
    WHERE task_id = :task_id AND reviewer_id = :reviewer_id
    LIMIT 1
');
$existing_review_stmt->execute([
    ':task_id'     => $task_id,
    ':reviewer_id' => $reviewer_id
]);
$my_review = $existing_review_stmt->fetch();

// 5. Handle New Review Submission (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if ($my_review) {
        set_flash('error', 'You have already submitted a review for this task.');
        redirect('student/reviews.php?task_id=' . $task_id);
    }

    $rating = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    $errors = [];

    if ($rating < 1 || $rating > 5) {
        $errors[] = 'Please select a valid rating between 1 and 5 stars.';
    }

    if ($comment === '') {
        $errors[] = 'Please provide constructive feedback.';
    } elseif (strlen($comment) < 5) {
        $errors[] = 'Comment is too short. Please provide at least 5 characters.';
    }

    if (empty($errors)) {
        try {
            $insert_review = $pdo->prepare('
                INSERT INTO reviews (task_id, reviewer_id, reviewee_id, rating, comment, created_at)
                VALUES (:task_id, :reviewer_id, :reviewee_id, :rating, :comment, NOW())
            ');
            $insert_review->execute([
                ':task_id'     => $task_id,
                ':reviewer_id' => $reviewer_id,
                ':reviewee_id' => $reviewee_id,
                ':rating'      => $rating,
                ':comment'     => $comment
            ]);

            set_flash('success', 'Your verified peer review has been recorded!');
            redirect('student/reviews.php?task_id=' . $task_id);
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                set_flash('error', 'You have already submitted a review for this task.');
            } else {
                set_flash('error', 'Database error: ' . $e->getMessage());
            }
            redirect('student/reviews.php?task_id=' . $task_id);
        }
    }
}

// 6. Fetch All Reviews for this Task
$all_task_reviews_stmt = $pdo->prepare('
    SELECT r.review_id, r.rating, r.comment, r.created_at,
           reviewer.full_name AS reviewer_name,
           reviewee.full_name AS reviewee_name
    FROM reviews r
    JOIN users reviewer ON r.reviewer_id = reviewer.user_id
    JOIN users reviewee ON r.reviewee_id = reviewee.user_id
    WHERE r.task_id = :task_id
    ORDER BY r.review_id ASC
');
$all_task_reviews_stmt->execute([':task_id' => $task_id]);
$task_reviews = $all_task_reviews_stmt->fetchAll();

// 7. Calculate Reviewee Overall Average Rating
$avg_stmt = $pdo->prepare('
    SELECT AVG(rating) AS avg_rating, COUNT(*) AS total_count
    FROM reviews
    WHERE reviewee_id = :reviewee_id
');
$avg_stmt->execute([':reviewee_id' => $reviewee_id]);
$reviewee_stats = $avg_stmt->fetch();
$avg_rating = !empty($reviewee_stats['avg_rating']) ? round((float)$reviewee_stats['avg_rating'], 1) : null;
$total_reviews = (int)($reviewee_stats['total_count'] ?? 0);

// Helper for Initials
function get_initials($name) {
    $words = explode(' ', trim($name));
    $initials = '';
    foreach (array_slice($words, 0, 2) as $w) {
        $initials .= strtoupper(mb_substr($w, 0, 1));
    }
    return $initials ?: 'CT';
}

require_once __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 1100px; margin: 10px auto 50px auto;">
    <!-- Completed Task Overview Card -->
    <div class="ct-card sr" style="margin-bottom: 28px; padding: 32px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px; margin-bottom: 16px;">
            <div>
                <div class="ct-tag" style="margin-bottom: 8px;">✦ VERIFIED COMPLETION</div>
                <h1 style="font-size: clamp(1.8rem, 3.5vw, 2.4rem); font-weight: 800; color: var(--ink); margin: 0 0 6px 0;">
                    <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= e($task['task_id']) ?>" style="color: var(--ink);">
                        <?= e($task['title']) ?>
                    </a>
                </h1>
            </div>
            <div>
                <span class="status-badge status-completed">
                    ✓ Delivered
                </span>
            </div>
        </div>

        <div style="display: flex; gap: 24px; flex-wrap: wrap; font-size: 0.95rem; color: var(--muted-dark); padding-top: 8px; border-top: 1px solid var(--line);">
            <div><strong>Client:</strong> <span style="color: var(--ink);"><?= e($task['poster_name'] ?? 'Task Poster') ?></span></div>
            <div><strong>Freelancer:</strong> <span style="color: var(--ink);"><?= e($accepted_applicant['freelancer_name'] ?? $accepted_applicant['applicant_name'] ?? 'Freelancer') ?></span></div>
            <div><strong>Bounty:</strong> <span style="color: var(--ink); font-weight: 700;">৳<?= number_format((float)($task['budget'] ?? 0), 0) ?></span></div>
        </div>
    </div>

    <!-- 2 Column Layout: Review Form / My Review (Left) & Reputation History (Right) -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 28px; margin-bottom: 32px;">
        <!-- Left Column: Review Form or My Review -->
        <div>
            <?php if ($my_review): ?>
                <div class="ct-card sr" style="padding: 32px;">
                    <div class="ct-tag" style="margin-bottom: 12px;">YOUR SUBMISSION</div>
                    <h3 style="font-size: 1.3rem; font-weight: 700; color: var(--ink); margin-bottom: 14px;">
                        Review for <?= e($reviewee_name) ?>
                    </h3>
                    
                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 18px;">
                        <span style="color: #D97706; font-size: 1.4rem; letter-spacing: 0.1em;">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <?= ($i <= $my_review['rating']) ? '★' : '☆' ?>
                            <?php endfor; ?>
                        </span>
                        <strong style="color: var(--ink); font-size: 1.15rem;">
                            <?= (int)$my_review['rating'] ?>.0 / 5.0
                        </strong>
                    </div>

                    <div style="background: #FAF8F4; padding: 20px; border-radius: 16px; border-left: 4px solid var(--gold); font-size: 0.95rem; color: var(--ink); line-height: 1.6; margin-bottom: 16px;">
                        &ldquo;<?= nl2br(e($my_review['comment'])) ?>&rdquo;
                    </div>

                    <div style="font-size: 0.82rem; color: var(--muted-dark);">
                        Submitted on <?= date('M d, Y', strtotime($my_review['created_at'])) ?>
                    </div>
                </div>
            <?php else: ?>
                <!-- Write Review Form Card -->
                <div class="ct-card sr" style="padding: 32px;">
                    <div class="ct-tag" style="margin-bottom: 10px;">PEER EVALUATION</div>
                    <h3 style="font-size: 1.4rem; font-weight: 800; color: var(--ink); margin-bottom: 6px;">
                        Review <?= e($reviewee_name) ?>
                    </h3>
                    <p style="color: var(--muted-dark); font-size: 0.9rem; margin-bottom: 22px;">
                        Rate your collaboration to build verified student reputation on campus.
                    </p>

                    <?php if (!empty($errors)): ?>
                        <div class="flash-alert flash-error" style="animation: shakeError 0.45s ease; margin-bottom: 20px;">
                            <ul style="margin: 0; padding-left: 18px; font-size: 0.9rem;">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= e($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form action="<?= BASE_URL ?>/student/reviews.php?task_id=<?= e($task_id) ?>" method="POST">
                        <!-- Rating Select Input with Gold Accent -->
                        <div class="form-group">
                            <label for="rating" class="form-label">
                                Star Score (1 to 5 Stars) <span style="color: #EF4444;">*</span>
                            </label>
                            <select id="rating" name="rating" class="form-control" required style="font-weight: 600;">
                                <option value="">-- Select Star Rating --</option>
                                <option value="5" <?= (($_POST['rating'] ?? '') === '5') ? 'selected' : '' ?>>★★★★★ (5 Stars - Outstanding Quality)</option>
                                <option value="4" <?= (($_POST['rating'] ?? '') === '4') ? 'selected' : '' ?>>★★★★☆ (4 Stars - Very Good)</option>
                                <option value="3" <?= (($_POST['rating'] ?? '') === '3') ? 'selected' : '' ?>>★★★☆☆ (3 Stars - Satisfactory)</option>
                                <option value="2" <?= (($_POST['rating'] ?? '') === '2') ? 'selected' : '' ?>>★★☆☆☆ (2 Stars - Needs Improvement)</option>
                                <option value="1" <?= (($_POST['rating'] ?? '') === '1') ? 'selected' : '' ?>>★☆☆☆☆ (1 Star - Poor Deliverable)</option>
                            </select>
                        </div>

                        <!-- Feedback Comment Textarea -->
                        <div class="form-group" style="margin-bottom: 24px;">
                            <label for="comment" class="form-label">
                                Constructive Feedback &amp; Recommendation <span style="color: #EF4444;">*</span>
                            </label>
                            <textarea 
                                id="comment" 
                                name="comment" 
                                class="form-control" 
                                rows="5" 
                                placeholder="Describe project quality, communication, adherence to timeline, and technical execution..."
                                required
                            ><?= e($_POST['comment'] ?? '') ?></textarea>
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" class="ct-pill ct-pill--gold ct-pill--lg" style="width: 100%; border: none;">
                            Submit Verified Review &rarr;
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right Column: Overall Rating & Existing Task Reviews List -->
        <div>
            <!-- Reviewee Aggregate Score Card -->
            <div class="ct-card sr" style="text-align: center; padding: 32px; margin-bottom: 24px;">
                <h4 style="font-size: 1.15rem; font-weight: 700; color: var(--ink); margin-bottom: 12px;">
                    <?= e($reviewee_name) ?>'s Reputation
                </h4>
                
                <?php if ($avg_rating !== null): ?>
                    <div class="ct-stat-number" data-count="<?= $avg_rating ?>" style="font-size: 3.5rem; font-weight: 800; color: #D97706; line-height: 1;">
                        <?= number_format($avg_rating, 1) ?>
                    </div>
                    <div style="color: #D97706; font-size: 1.4rem; margin: 8px 0;">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <?= ($i <= round($avg_rating)) ? '★' : '☆' ?>
                        <?php endfor; ?>
                    </div>
                    <div style="font-size: 0.88rem; color: var(--muted-dark);">
                        Based on <?= $total_reviews ?> verified peer <?= ($total_reviews === 1) ? 'review' : 'reviews' ?>
                    </div>
                <?php else: ?>
                    <div style="color: var(--muted-dark); font-size: 0.95rem; padding: 24px 0;">
                        No previous reviews recorded yet for this student.
                    </div>
                <?php endif; ?>
            </div>

            <!-- List of Existing Reviews on this Task with Avatar Initials -->
            <div class="ct-card sr" style="padding: 28px;">
                <h4 style="font-size: 1.15rem; font-weight: 700; color: var(--ink); margin-bottom: 18px; border-bottom: 1px solid var(--line); padding-bottom: 12px;">
                    Project Reviews (<?= count($task_reviews) ?>/2)
                </h4>

                <?php if (empty($task_reviews)): ?>
                    <p style="color: var(--muted-dark); font-size: 0.92rem; margin: 0; text-align: center; padding: 20px 0;">
                        No reviews posted yet for this deliverable.
                    </p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 16px;">
                        <?php foreach ($task_reviews as $r): ?>
                            <div style="padding: 16px; background: #FAF8F4; border-radius: 16px; border: 1px solid var(--line);">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <div class="ct-avatar-circle" style="width: 34px; height: 34px; font-size: 12px;">
                                            <?= get_initials($r['reviewer_name']) ?>
                                        </div>
                                        <div>
                                            <strong style="color: var(--ink); font-size: 0.92rem; display: block;">
                                                <?= e($r['reviewer_name']) ?>
                                            </strong>
                                            <span style="font-size: 0.75rem; color: var(--muted-dark);">
                                                Reviewed <?= e($r['reviewee_name']) ?>
                                            </span>
                                        </div>
                                    </div>
                                    <span style="color: #D97706; font-weight: 700; font-size: 0.95rem;">
                                        ★ <?= (int)$r['rating'] ?>.0
                                    </span>
                                </div>
                                <p style="font-size: 0.88rem; color: var(--ink); margin-bottom: 8px; line-height: 1.55;">
                                    &ldquo;<?= nl2br(e($r['comment'])) ?>&rdquo;
                                </p>
                                <div style="font-size: 0.76rem; color: var(--muted-dark);">
                                    <?= date('M d, Y', strtotime($r['created_at'])) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div>
        <a href="<?= BASE_URL ?>/student/dashboard.php" class="ct-pill ct-pill--dark ct-pill--sm">
            &larr; Return to Workspace
        </a>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>

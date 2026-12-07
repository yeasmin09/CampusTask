<?php
/**
 * CampusTask - Admin Review Moderation
 * 
 * Midnight Navy + Champagne Gold Theme
 * Review moderation registry, rating filters & admin deletion
 */

$page_title = 'Review Moderation';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Strict backend check: Only ADMIN can moderate reviews
require_admin();

// Handle Delete Review (POST Request)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!validate_csrf()) {
        set_flash('error', 'Security verification failed (invalid CSRF token). Please try again.');
        redirect('admin/reviews.php');
    }

    $action = $_POST['action'] ?? '';
    $review_id = (int)($_POST['review_id'] ?? 0);

    if ($action === 'delete' && $review_id > 0) {
        $stmt = $pdo->prepare('DELETE FROM reviews WHERE review_id = :id');
        $stmt->execute([':id' => $review_id]);

        log_admin_activity('DELETE_REVIEW', 'REVIEW', $review_id, "Permanently deleted review #{$review_id}");
        set_flash('success', "Review #{$review_id} has been permanently deleted.");
        redirect('admin/reviews.php');
    }
}

// Search and Filter Parameters
$search = trim($_GET['search'] ?? '');
$rating_filter = (int)($_GET['rating'] ?? 0);
$sort = trim($_GET['sort'] ?? 'id_asc');

$sql = "
    SELECT 
        r.review_id,
        r.task_id,
        r.rating,
        r.comment,
        r.created_at,
        reviewer.user_id AS reviewer_id,
        reviewer.full_name AS reviewer_name,
        reviewer.email AS reviewer_email,
        reviewee.user_id AS reviewee_id,
        reviewee.full_name AS reviewee_name,
        reviewee.email AS reviewee_email,
        t.title AS task_title
    FROM reviews r
    JOIN users reviewer ON r.reviewer_id = reviewer.user_id
    JOIN users reviewee ON r.reviewee_id = reviewee.user_id
    JOIN tasks t ON r.task_id = t.task_id
    WHERE 1=1
";

$params = [];

if ($search !== '') {
    $sql .= " AND (reviewer.full_name LIKE :search OR reviewee.full_name LIKE :search OR t.title LIKE :search OR r.comment LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

if ($rating_filter >= 1 && $rating_filter <= 5) {
    $sql .= " AND r.rating = :rating";
    $params[':rating'] = $rating_filter;
}

$sort_map = [
    'id_asc'      => 'r.review_id ASC',
    'id_desc'     => 'r.review_id DESC',
    'newest'      => 'r.created_at DESC',
    'oldest'      => 'r.created_at ASC',
    'rating_high' => 'r.rating DESC, r.created_at DESC',
    'rating_low'  => 'r.rating ASC, r.created_at DESC',
];

$order_by = $sort_map[$sort] ?? 'r.review_id ASC';
$sql .= " ORDER BY " . $order_by;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reviews = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 1240px; margin: 10px auto 50px auto;">
    <!-- Page Header -->
    <div class="sr" style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 28px; flex-wrap: wrap; gap: 16px;">
        <div>
            <div class="ct-tag" style="margin-bottom: 8px;">⭐ PEER TRUST &amp; INTEGRITY</div>
            <h1 style="font-size: clamp(2rem, 4vw, 2.8rem); font-weight: 800; color: var(--white); margin: 0 0 6px 0;">
                Review Moderation Desk
            </h1>
            <p style="color: var(--muted); font-size: 0.95rem; margin: 0;">
                Monitor student ratings, evaluate dispute feedback, and preserve marketplace authenticity.
            </p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/admin/dashboard.php" class="ct-pill ct-pill--dark">
                &larr; Command Center
            </a>
        </div>
    </div>

    <!-- Search & Filter Controls in White Card -->
    <div class="ct-card sr" style="padding: 24px; margin-bottom: 26px;">
        <form action="<?= BASE_URL ?>/admin/reviews.php" method="GET">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)) auto auto; gap: 14px; align-items: flex-end;">
                <!-- Search Input -->
                <div style="grid-column: span 1;">
                    <label class="form-label" style="font-size: 0.8rem; text-transform: uppercase;">Search Feedback</label>
                    <input 
                        type="text" 
                        name="search" 
                        class="form-control" 
                        placeholder="Search student, task, or comment..." 
                        value="<?= e($search) ?>"
                    >
                </div>

                <!-- Rating Filter -->
                <div>
                    <label class="form-label" style="font-size: 0.8rem; text-transform: uppercase;">Rating Filter</label>
                    <select name="rating" class="form-control">
                        <option value="">All Star Ratings</option>
                        <option value="5" <?= ($rating_filter === 5) ? 'selected' : '' ?>>5 Stars (★★★★★)</option>
                        <option value="4" <?= ($rating_filter === 4) ? 'selected' : '' ?>>4 Stars (★★★★☆)</option>
                        <option value="3" <?= ($rating_filter === 3) ? 'selected' : '' ?>>3 Stars (★★★☆☆)</option>
                        <option value="2" <?= ($rating_filter === 2) ? 'selected' : '' ?>>2 Stars (★★☆☆☆)</option>
                        <option value="1" <?= ($rating_filter === 1) ? 'selected' : '' ?>>1 Star (★☆☆☆☆)</option>
                    </select>
                </div>

                <!-- Sort Filter -->
                <div>
                    <label class="form-label" style="font-size: 0.8rem; text-transform: uppercase;">Sort By</label>
                    <select name="sort" class="form-control">
                        <option value="id_asc" <?= ($sort === 'id_asc') ? 'selected' : '' ?>>ID (Ascending #1, #2...)</option>
                        <option value="id_desc" <?= ($sort === 'id_desc') ? 'selected' : '' ?>>ID (Descending)</option>
                        <option value="newest" <?= ($sort === 'newest') ? 'selected' : '' ?>>Newest First</option>
                        <option value="oldest" <?= ($sort === 'oldest') ? 'selected' : '' ?>>Oldest First</option>
                        <option value="rating_high" <?= ($sort === 'rating_high') ? 'selected' : '' ?>>Highest Rating</option>
                        <option value="rating_low" <?= ($sort === 'rating_low') ? 'selected' : '' ?>>Lowest Rating</option>
                    </select>
                </div>

                <!-- Action Buttons -->
                <div>
                    <button type="submit" class="ct-pill ct-pill--gold ct-pill--sm" style="height: 48px; border: none;">
                        Apply Filter
                    </button>
                </div>

                <div>
                    <a href="<?= BASE_URL ?>/admin/reviews.php" class="ct-pill ct-pill--dark ct-pill--sm" style="height: 48px;">
                        Reset
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Reviews Registry in White Card -->
    <div class="ct-card sr">
        <div style="margin-bottom: 20px; border-bottom: 1px solid var(--line); padding-bottom: 14px; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--ink); margin: 0;">
                    Peer Review Registry
                </h3>
                <p style="font-size: 0.82rem; color: var(--muted-dark); margin: 2px 0 0 0;">
                    Displaying <strong><?= count($reviews) ?></strong> verified peer evaluations
                </p>
            </div>
        </div>

        <?php if (empty($reviews)): ?>
            <div style="text-align: center; padding: 48px 20px; background: #FAF8F4; border-radius: 16px;">
                <div style="font-size: 2.2rem; margin-bottom: 10px;">⭐</div>
                <h4 style="font-size: 1.15rem; color: var(--ink); margin-bottom: 6px;">No reviews found</h4>
                <p style="color: var(--muted-dark); font-size: 0.92rem; margin-bottom: 20px;">
                    No reviews matched your search keyword or star rating filter.
                </p>
                <a href="<?= BASE_URL ?>/admin/reviews.php" class="ct-pill ct-pill--dark ct-pill--sm">Clear Filters</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="ct-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">ID</th>
                            <th>Associated Task</th>
                            <th>Reviewer &rarr; Freelancer</th>
                            <th style="width: 140px;">Rating</th>
                            <th>Peer Feedback</th>
                            <th>Date</th>
                            <th style="text-align: right;">Moderation</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reviews as $rev): ?>
                            <tr>
                                <td style="font-family: monospace; color: var(--muted-dark); font-size: 0.88rem;">
                                    #<?= (int)($rev['review_id'] ?? 0) ?>
                                </td>
                                <td style="max-width: 220px;">
                                    <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= (int)($rev['task_id'] ?? 0) ?>" target="_blank" style="font-weight: 600; color: var(--ink);">
                                        <?= e($rev['task_title'] ?? 'Task') ?>
                                    </a>
                                </td>
                                <td>
                                    <div style="font-size: 0.88rem; color: var(--ink);">
                                        <strong><?= e($rev['reviewer_name'] ?? 'Student') ?></strong>
                                        <span style="color: var(--gold-text); margin: 0 4px;">&rarr;</span>
                                        <strong><?= e($rev['reviewee_name'] ?? 'Student') ?></strong>
                                    </div>
                                    <div style="font-size: 0.75rem; color: var(--muted-dark); margin-top: 2px;">
                                        <?= e($rev['reviewer_email'] ?? '') ?>
                                    </div>
                                </td>
                                <td style="white-space: nowrap;">
                                    <span style="color: #D97706; font-size: 1rem; letter-spacing: 0.05em;">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <?= ($i <= (int)($rev['rating'] ?? 5)) ? '★' : '☆' ?>
                                        <?php endfor; ?>
                                    </span>
                                    <span style="font-weight: 800; font-size: 0.85rem; margin-left: 4px; color: var(--ink);">
                                        <?= (int)($rev['rating'] ?? 5) ?>.0
                                    </span>
                                </td>
                                <td style="max-width: 300px;">
                                    <div style="font-size: 0.86rem; color: var(--ink); background: #FAF8F4; padding: 10px 14px; border-radius: 12px; border: 1px solid var(--line); line-height: 1.5; font-style: italic;">
                                        &ldquo;<?= nl2br(e($rev['comment'] ?? '')) ?>&rdquo;
                                    </div>
                                </td>
                                <td style="color: var(--muted-dark); font-size: 0.85rem; white-space: nowrap;">
                                    <?= date('M d, Y', strtotime($rev['created_at'] ?? date('Y-m-d'))) ?>
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <form action="<?= BASE_URL ?>/admin/reviews.php" method="POST" style="display: inline-block;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="review_id" value="<?= (int)($rev['review_id'] ?? 0) ?>">
                                        <button 
                                            type="submit" 
                                            class="ct-pill ct-pill--dark ct-pill--sm"
                                            style="color: #EF4444 !important; border-color: rgba(239, 68, 68, 0.4);"
                                            onclick="return confirm('Permanently delete Review #<?= (int)($rev['review_id'] ?? 0) ?>? This action cannot be undone.');"
                                        >
                                            Delete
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

<?php
require_once __DIR__ . '/../includes/footer.php';
?>

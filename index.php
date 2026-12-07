<?php
/**
 * CampusTask - Creative Professional Student Freelancing Marketplace
 * 
 * Midnight Navy + Champagne Gold Theme (Home Experience)
 * Matches Reference Screenshot 1: Continuous Immersive Scrolling
 */

$page_title = 'CampusTask — Student Freelance Task Marketplace';
$full_width_layout = true;

// Load configuration and database connection
$config_path = __DIR__ . '/config/database.php';
if (file_exists($config_path)) {
    require_once $config_path;
} else {
    require_once __DIR__ . '/config/database.example.php';
}

require_once __DIR__ . '/includes/auth.php';

// Safe Data Retrieval: Fetch categories and latest tasks
$all_categories = [];
$latest_tasks = [];

if (isset($pdo) && $pdo !== null) {
    try {
        $categories_stmt = $pdo->query('
            SELECT c.category_id, c.category_name, c.description, COUNT(t.task_id) AS task_count 
            FROM categories c 
            LEFT JOIN tasks t ON c.category_id = t.category_id AND t.status != "CANCELLED"
            GROUP BY c.category_id, c.category_name, c.description
            ORDER BY c.category_id ASC
        ');
        if ($categories_stmt) {
            $all_categories = $categories_stmt->fetchAll();
        }
    } catch (Exception $e) {
        $all_categories = [];
    }

    try {
        $latest_tasks_stmt = $pdo->query('
            SELECT t.task_id, t.title, t.description, t.budget, t.deadline, t.status, t.created_at,
                   u.full_name AS poster_name, c.category_name,
                   (SELECT COUNT(*) FROM applications a WHERE a.task_id = t.task_id) AS app_count
            FROM tasks t
            JOIN users u ON t.poster_id = u.user_id
            LEFT JOIN categories c ON t.category_id = c.category_id
            WHERE t.status IN ("OPEN", "IN_PROGRESS")
            ORDER BY t.task_id ASC
            LIMIT 6
        ');
        if ($latest_tasks_stmt) {
            $latest_tasks = $latest_tasks_stmt->fetchAll();
        }
    } catch (Exception $e) {
        $latest_tasks = [];
    }
}

// Fallback high-quality categories if database is empty
if (empty($all_categories)) {
    $all_categories = [
        ['category_id' => 1, 'category_name' => 'UI/UX Design', 'task_count' => 4],
        ['category_id' => 2, 'category_name' => 'Web Development', 'task_count' => 6],
        ['category_id' => 3, 'category_name' => 'Presentation', 'task_count' => 5],
        ['category_id' => 4, 'category_name' => 'Academic Writing', 'task_count' => 5],
        ['category_id' => 5, 'category_name' => 'Tutoring', 'task_count' => 3],
        ['category_id' => 6, 'category_name' => 'Data Science', 'task_count' => 4]
    ];
}

// Helper for Initials
if (!function_exists('get_avatar_initials')) {
    function get_avatar_initials($name) {
        $words = explode(' ', trim($name));
        $initials = '';
        foreach (array_slice($words, 0, 2) as $w) {
            $initials .= strtoupper(mb_substr($w, 0, 1));
        }
        return $initials ?: 'CT';
    }
}

// Include shared header layout
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="padding-top: 10px;">
    <!-- =============================================================
         1. HERO SECTION (Reference Screenshot 1)
         ============================================================= -->
    <section class="ct-hero sr">
        <!-- Left Hero Narrative -->
        <div>
            <!-- Line 1: Small muted gold text -->
            <div class="ct-hero-eyebrow anim-fade-up anim-delay-1">
                Get Your Campus Tasks Done By
            </div>

            <!-- Line 2 & 3: "Talented" in Gold, "Student Helpers" in White -->
            <h1 class="ct-hero-title anim-fade-up anim-delay-2">
                <span class="text-gold">Talented</span><br>
                <span>Student Helpers</span>
            </h1>

            <!-- Hero Paragraph -->
            <p class="ct-hero-desc anim-fade-up anim-delay-3">
                A smarter way for university students to connect, collaborate and grow. Post or take campus proposals, browse peer experts, and build verified reputation.
            </p>

            <!-- Pill CTA Buttons -->
            <div class="ct-hero-actions anim-fade-up anim-delay-4">
                <a href="<?= BASE_URL ?>/student/post-task.php" class="ct-pill ct-pill--gold">
                    Post a Task
                </a>
                <a href="<?= BASE_URL ?>/student/tasks.php" class="ct-pill ct-pill--outline">
                    Browse Tasks
                </a>
            </div>
        </div>

        <!-- Right 3D Dimensional Art Stage -->
        <div class="anim-fade-up anim-delay-2" style="position: relative;">
            <?php include __DIR__ . '/includes/hero-art.php'; ?>
        </div>
    </section>

    <!-- =============================================================
         2. CATEGORY PILLS ROW / MARQUEE (Reference Screenshot 1)
         ============================================================= -->
    <section id="categories" class="sr" style="margin: 20px 0 50px;">
        <div class="ct-pills-row">
            <?php foreach ($all_categories as $cat): ?>
                <a href="<?= BASE_URL ?>/student/tasks.php?category_id=<?= (int)$cat['category_id'] ?>" 
                   class="ct-pill ct-pill--dark ct-pill--sm" 
                   style="border-color: rgba(230, 194, 122, 0.25);">
                    <?= e($cat['category_name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- =============================================================
         3. "WHY CAMPUSTASK" 3 GLASS CARDS (Reference Screenshot 1)
         ============================================================= -->
    <section class="sr" style="margin-bottom: 70px;">
        <div class="ct-grid grid-3">
            <!-- Glass Card 1 -->
            <div class="ct-glass-card float-1" data-parallax-depth="15">
                <h4 style="font-size: 1.15rem; font-weight: 700; color: var(--gold); margin-bottom: 8px;">
                    One account
                </h4>
                <p style="font-size: 0.92rem; color: var(--ivory); line-height: 1.6; margin: 0;">
                    Post tasks and apply to work with the same student account. Zero friction.
                </p>
            </div>

            <!-- Glass Card 2 -->
            <div class="ct-glass-card float-2" data-parallax-depth="20">
                <h4 style="font-size: 1.15rem; font-weight: 700; color: var(--gold); margin-bottom: 8px;">
                    Safe and organized
                </h4>
                <p style="font-size: 0.92rem; color: var(--ivory); line-height: 1.6; margin: 0;">
                    Clear deadlines, transparent budgets, and peer escrow protect every project.
                </p>
            </div>

            <!-- Glass Card 3 -->
            <div class="ct-glass-card float-3" data-parallax-depth="15">
                <h4 style="font-size: 1.15rem; font-weight: 700; color: var(--gold); margin-bottom: 8px;">
                    Reviews that count
                </h4>
                <p style="font-size: 0.92rem; color: var(--ivory); line-height: 1.6; margin: 0;">
                    Reviews appear after task completion, creating real campus reputation.
                </p>
            </div>
        </div>
    </section>

    <!-- =============================================================
         4. LATEST TASKS GRID (Reference Screenshot 1)
         ============================================================= -->
    <section class="sr" style="margin-bottom: 80px;">
        <div class="ct-section-header">
            <div>
                <h2 style="font-size: clamp(1.8rem, 3.5vw, 2.5rem); font-weight: 800; color: var(--white); margin: 0;">
                    Latest tasks
                </h2>
            </div>
            <div>
                <a href="<?= BASE_URL ?>/student/tasks.php" style="color: var(--gold); font-weight: 600; font-size: 0.95rem;">
                    See all tasks &rarr;
                </a>
            </div>
        </div>

        <?php if (empty($latest_tasks)): ?>
            <div class="ct-card" style="text-align: center; padding: 48px;">
                <p style="color: var(--muted-dark); font-size: 1rem; margin: 0;">
                    No open tasks at the moment. Be the first to post one!
                </p>
            </div>
        <?php else: ?>
            <div class="ct-grid grid-3">
                <?php foreach ($latest_tasks as $task): ?>
                    <div class="ct-task-card sr">
                        <div>
                            <div class="ct-task-card-header">
                                <span class="ct-tag"><?= e($task['category_name'] ?? 'Task') ?></span>
                                <span class="status-badge status-open">Open</span>
                            </div>

                            <h3 class="ct-task-title">
                                <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= e($task['task_id']) ?>">
                                    <?= e($task['title']) ?>
                                </a>
                            </h3>

                            <p class="ct-task-desc">
                                <?= e(mb_strimwidth($task['description'], 0, 95, '...')) ?>
                            </p>
                        </div>

                        <div>
                            <div class="ct-task-divider"></div>
                            <div class="ct-task-footer">
                                <div class="ct-task-meta">
                                    <div class="ct-avatar-circle">
                                        <?= get_avatar_initials($task['poster_name']) ?>
                                    </div>
                                    <div>
                                        <div class="ct-task-price">
                                            ৳<?= number_format((float)$task['budget'], 0) ?> <span>BDT</span>
                                        </div>
                                        <div class="ct-task-due">
                                            Due <?= date('M d', strtotime($task['deadline'])) ?>
                                        </div>
                                    </div>
                                </div>

                                <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= e($task['task_id']) ?>" class="btn-circle-gold" aria-label="View task details">
                                    &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- =============================================================
         5. HOW IT WORKS (Big Outlined Numbers 01–04)
         ============================================================= -->
    <section id="how-it-works" class="sr" style="margin-bottom: 70px;">
        <h2 style="font-size: clamp(1.8rem, 3.5vw, 2.5rem); font-weight: 800; color: var(--white); margin-bottom: 24px;">
            How it works
        </h2>

        <div class="ct-steps-grid">
            <!-- Step 01 -->
            <div class="ct-step-card sr">
                <div class="ct-step-num">01</div>
                <div class="ct-step-title">Post</div>
                <div class="ct-step-desc">
                    Describe the task, budget, and time you need it done.
                </div>
            </div>

            <!-- Step 02 -->
            <div class="ct-step-card sr">
                <div class="ct-step-num">02</div>
                <div class="ct-step-title">Apply</div>
                <div class="ct-step-desc">
                    Students send proposals and discuss delivery details.
                </div>
            </div>

            <!-- Step 03 -->
            <div class="ct-step-card sr">
                <div class="ct-step-num">03</div>
                <div class="ct-step-title">Choose</div>
                <div class="ct-step-desc">
                    Accept your applicant; the project starts right away.
                </div>
            </div>

            <!-- Step 04 -->
            <div class="ct-step-card sr">
                <div class="ct-step-num">04</div>
                <div class="ct-step-title">Review</div>
                <div class="ct-step-desc">
                    Deliver the work and leave feedback that stays.
                </div>
            </div>
        </div>
    </section>

    <!-- =============================================================
         6. GOLD CTA BAND (Reference Screenshot 1)
         ============================================================= -->
    <section class="sr" style="margin-bottom: 80px;">
        <div class="ct-cta-band">
            <div>
                <h2 style="font-size: clamp(1.6rem, 3vw, 2.3rem); font-weight: 800; color: var(--ink); margin-bottom: 6px;">
                    Ready to post your first task?
                </h2>
                <p style="color: #6B4E12; font-size: 1rem; margin: 0; font-weight: 500;">
                    Join the university student freelancer community today.
                </p>
            </div>
            <div>
                <a href="<?= BASE_URL ?>/student/post-task.php" class="ct-pill ct-pill--dark ct-pill--lg">
                    CREATE A PROJECT &rarr;
                </a>
            </div>
        </div>
    </section>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>

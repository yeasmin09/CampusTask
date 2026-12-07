<?php
/**
 * CampusTask - Task Marketplace List, Search, Filter & Sort
 * 
 * Midnight Navy + Champagne Gold Theme (Marketplace Experience)
 * Matches Reference Screenshot 2: Pill Search, Status Tabs, Filter Card & Task Grid
 */

$page_title = 'Explore Marketplace Tasks';

// Load configuration and database connection
$config_path = __DIR__ . '/../config/database.php';
if (file_exists($config_path)) {
    require_once $config_path;
} else {
    require_once __DIR__ . '/../config/database.example.php';
}

require_once __DIR__ . '/../includes/auth.php';

// 1. Fetch Categories and Skills for Filter Controls
$categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_id ASC')->fetchAll();
$all_skills = $pdo->query('SELECT skill_id, skill_name FROM skills ORDER BY skill_id ASC')->fetchAll();

// 2. Parse Search, Filter, and Sort Query Parameters
$search_query = trim($_GET['q'] ?? $_GET['search'] ?? '');
$category_filter = (int)($_GET['category'] ?? $_GET['category_id'] ?? 0);
$skill_filter = (int)($_GET['skill'] ?? 0);
$min_budget = trim($_GET['min_budget'] ?? '');
$max_budget = trim($_GET['max_budget'] ?? '');
$status_filter = strtolower(trim($_GET['status'] ?? 'available'));
$sort_by = trim($_GET['sort'] ?? 'id_asc');

// Whitelist array for ORDER BY
$sort_map = [
    'id_asc'        => 't.task_id ASC',
    'id_desc'       => 't.task_id DESC',
    'newest'        => 't.created_at DESC',
    'oldest'        => 't.created_at ASC',
    'budget_low'    => 't.budget ASC',
    'budget_high'   => 't.budget DESC',
    'deadline_near' => 't.deadline ASC',
    'title_az'      => 't.title ASC',
    'title_za'      => 't.title DESC'
];
$order_sql = $sort_map[$sort_by] ?? 't.task_id ASC';

// 3. Build Dynamic WHERE Conditions and Parameters
$where_clauses = [];
$params = [];

if ($search_query !== '') {
    $where_clauses[] = '(t.title LIKE :search_title OR t.description LIKE :search_desc)';
    $params[':search_title'] = '%' . $search_query . '%';
    $params[':search_desc']  = '%' . $search_query . '%';
}

if ($category_filter > 0) {
    $where_clauses[] = 't.category_id = :category_id';
    $params[':category_id'] = $category_filter;
}

if ($skill_filter > 0) {
    $where_clauses[] = 'EXISTS (SELECT 1 FROM task_skills ts_filter WHERE ts_filter.task_id = t.task_id AND ts_filter.skill_id = :skill_id)';
    $params[':skill_id'] = $skill_filter;
}

if ($min_budget !== '' && is_numeric($min_budget)) {
    $where_clauses[] = 't.budget >= :min_budget';
    $params[':min_budget'] = (float)$min_budget;
}
if ($max_budget !== '' && is_numeric($max_budget)) {
    $where_clauses[] = 't.budget <= :max_budget';
    $params[':max_budget'] = (float)$max_budget;
}

// Status filter: available (OPEN), assigned (IN_PROGRESS), completed (COMPLETED), all
if ($status_filter === 'available' || $status_filter === 'open') {
    $where_clauses[] = 't.status = "OPEN"';
} elseif ($status_filter === 'assigned' || $status_filter === 'in_progress') {
    $where_clauses[] = 't.status = "IN_PROGRESS"';
} elseif ($status_filter === 'completed') {
    $where_clauses[] = 't.status = "COMPLETED"';
}

$where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

// 4. Execute Main Query with Joins and GROUP_CONCAT for skills
$sql = "
    SELECT 
        t.task_id,
        t.poster_id,
        t.category_id,
        t.title,
        t.description,
        t.budget,
        t.deadline,
        t.status,
        t.created_at,
        u.full_name AS poster_name,
        c.category_name,
        COALESCE(app_counts.application_count, 0) AS application_count,
        GROUP_CONCAT(DISTINCT s.skill_name ORDER BY s.skill_name ASC SEPARATOR '||') AS skills_list
    FROM tasks t
    JOIN users u ON t.poster_id = u.user_id
    JOIN categories c ON t.category_id = c.category_id
    LEFT JOIN task_skills ts ON t.task_id = ts.task_id
    LEFT JOIN skills s ON ts.skill_id = s.skill_id
    LEFT JOIN (
        SELECT task_id, COUNT(*) AS application_count 
        FROM applications 
        GROUP BY task_id
    ) app_counts ON t.task_id = app_counts.task_id
    $where_sql
    GROUP BY t.task_id
    ORDER BY $order_sql
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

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
require_once __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 1240px; margin: 10px auto 60px auto; padding: 0 16px;">
    <!-- =============================================================
         1. MARKETPLACE HEADLINE & PILL SEARCH BAR (Screenshot 2)
         ============================================================= -->
    <div class="sr" style="margin-bottom: 28px;">
        <div style="font-size: 0.95rem; color: var(--gold); font-weight: 600; margin-bottom: 2px;">
            Find your next
        </div>
        <h1 style="font-size: clamp(2.4rem, 5vw, 3.8rem); font-weight: 800; color: var(--white); margin: 0 0 20px 0; letter-spacing: -0.02em;">
            Task
        </h1>

        <!-- Search Bar with Pill Input & Search Button -->
        <form action="<?= BASE_URL ?>/student/tasks.php" method="GET" style="display: flex; gap: 10px; max-width: 620px; align-items: center; background: rgba(255,255,255,0.08); border: 1.5px solid rgba(230,194,122,0.4); border-radius: 35px; padding: 4px 6px 4px 22px; backdrop-filter: blur(8px);">
            <!-- Retain current filters -->
            <input type="hidden" name="status" value="<?= e($status_filter) ?>">
            <?php if ($category_filter > 0): ?>
                <input type="hidden" name="category" value="<?= e($category_filter) ?>">
            <?php endif; ?>

            <input 
                type="text" 
                name="q" 
                value="<?= e($search_query) ?>" 
                placeholder="Search by title or description..." 
                style="flex: 1; background: transparent; border: none; outline: none; color: var(--white); font-size: 0.95rem; font-family: inherit;"
            >
            <button type="submit" class="ct-pill ct-pill--gold ct-pill--sm" style="height: 42px; border: none;">
                Search
            </button>
        </form>
    </div>

    <!-- =============================================================
         2. STATUS TABS (Screenshot 2: Available, Assigned, Completed)
         ============================================================= -->
    <div class="sr" style="display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 30px;">
        <a href="<?= BASE_URL ?>/student/tasks.php?status=available<?= $search_query ? '&q=' . urlencode($search_query) : '' ?>" 
           class="ct-pill <?= ($status_filter === 'available' || $status_filter === 'open') ? 'ct-pill--gold' : 'ct-pill--outline' ?> ct-pill--sm">
            AVAILABLE
        </a>
        <a href="<?= BASE_URL ?>/student/tasks.php?status=assigned<?= $search_query ? '&q=' . urlencode($search_query) : '' ?>" 
           class="ct-pill <?= ($status_filter === 'assigned' || $status_filter === 'in_progress') ? 'ct-pill--gold' : 'ct-pill--outline' ?> ct-pill--sm">
            ASSIGNED
        </a>
        <a href="<?= BASE_URL ?>/student/tasks.php?status=completed<?= $search_query ? '&q=' . urlencode($search_query) : '' ?>" 
           class="ct-pill <?= ($status_filter === 'completed') ? 'ct-pill--gold' : 'ct-pill--outline' ?> ct-pill--sm">
            COMPLETED
        </a>
    </div>

    <!-- =============================================================
         3. MAIN 2-COLUMN MARKETPLACE LAYOUT (Filters + Cards Grid)
         ============================================================= -->
    <div style="display: grid; grid-template-columns: 280px 1fr; gap: 32px; align-items: start;">
        <!-- Left Column: Filter Card (Screenshot 2) -->
        <div class="ct-card sr" style="padding: 24px; border-radius: var(--r-card);">
            <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--ink); margin-bottom: 18px; border-bottom: 1px solid var(--line); padding-bottom: 10px;">
                Filters
            </h3>

            <form action="<?= BASE_URL ?>/student/tasks.php" method="GET">
                <input type="hidden" name="status" value="<?= e($status_filter) ?>">
                <?php if ($search_query !== ''): ?>
                    <input type="hidden" name="q" value="<?= e($search_query) ?>">
                <?php endif; ?>

                <!-- Category Dropdown -->
                <div class="form-group" style="margin-bottom: 16px;">
                    <label class="form-label" style="font-size: 0.8rem; text-transform: uppercase;">Category</label>
                    <select name="category" class="form-control" style="font-size: 0.88rem;">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat['category_id']) ?>" <?= ($category_filter === (int)$cat['category_id']) ? 'selected' : '' ?>>
                                <?= e($cat['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Budget Range (Min / Max) -->
                <div class="form-group" style="margin-bottom: 16px;">
                    <label class="form-label" style="font-size: 0.8rem; text-transform: uppercase;">Budget Range (BDT)</label>
                    <div style="display: flex; gap: 8px;">
                        <input type="number" name="min_budget" class="form-control" placeholder="Min" value="<?= e($min_budget) ?>" style="font-size: 0.88rem; padding: 0 10px;">
                        <input type="number" name="max_budget" class="form-control" placeholder="Max" value="<?= e($max_budget) ?>" style="font-size: 0.88rem; padding: 0 10px;">
                    </div>
                </div>

                <!-- Skill Filter -->
                <div class="form-group" style="margin-bottom: 16px;">
                    <label class="form-label" style="font-size: 0.8rem; text-transform: uppercase;">Skill</label>
                    <select name="skill" class="form-control" style="font-size: 0.88rem;">
                        <option value="">Any Skill</option>
                        <?php foreach ($all_skills as $sk): ?>
                            <option value="<?= e($sk['skill_id']) ?>" <?= ($skill_filter === (int)$sk['skill_id']) ? 'selected' : '' ?>>
                                <?= e($sk['skill_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Sort By -->
                <div class="form-group" style="margin-bottom: 22px;">
                    <label class="form-label" style="font-size: 0.8rem; text-transform: uppercase;">Sort By</label>
                    <select name="sort" class="form-control" style="font-size: 0.88rem;">
                        <option value="id_asc" <?= ($sort_by === 'id_asc') ? 'selected' : '' ?>>ID (Ascending #1, #2...)</option>
                        <option value="id_desc" <?= ($sort_by === 'id_desc') ? 'selected' : '' ?>>ID (Descending)</option>
                        <option value="newest" <?= ($sort_by === 'newest') ? 'selected' : '' ?>>Newest</option>
                        <option value="oldest" <?= ($sort_by === 'oldest') ? 'selected' : '' ?>>Oldest</option>
                        <option value="budget_high" <?= ($sort_by === 'budget_high') ? 'selected' : '' ?>>Highest Bounty</option>
                        <option value="budget_low" <?= ($sort_by === 'budget_low') ? 'selected' : '' ?>>Lowest Bounty</option>
                        <option value="deadline_near" <?= ($sort_by === 'deadline_near') ? 'selected' : '' ?>>Earliest Deadline</option>
                    </select>
                </div>

                <!-- Buttons: Apply + Reset -->
                <div style="display: flex; gap: 8px;">
                    <button type="submit" class="ct-pill ct-pill--gold ct-pill--sm" style="flex: 1; border: none;">
                        Apply
                    </button>
                    <a href="<?= BASE_URL ?>/student/tasks.php?status=<?= e($status_filter) ?>" class="ct-pill ct-pill--dark ct-pill--sm" style="flex: 1; text-align: center;">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Right Column: Task Cards Grid (Screenshot 2) -->
        <div>
            <!-- Tasks Count Line -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                <span style="font-size: 0.92rem; color: var(--muted); font-weight: 500;">
                    Showing <strong><?= count($tasks) ?></strong> active tasks
                </span>
                <?php if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'STUDENT'): ?>
                    <a href="<?= BASE_URL ?>/student/post-task.php" class="ct-pill ct-pill--gold ct-pill--sm">
                        + Post a Task
                    </a>
                <?php endif; ?>
            </div>

            <?php if (empty($tasks)): ?>
                <div class="ct-card sr" style="text-align: center; padding: 48px 20px;">
                    <div style="font-size: 2.2rem; margin-bottom: 10px;">🔍</div>
                    <h3 style="font-size: 1.25rem; color: var(--ink); margin-bottom: 6px;">No tasks found</h3>
                    <p style="color: var(--muted-dark); font-size: 0.92rem; margin-bottom: 20px;">
                        Try resetting your search query or adjusting your filters.
                    </p>
                    <a href="<?= BASE_URL ?>/student/tasks.php" class="ct-pill ct-pill--gold ct-pill--sm">
                        Clear All Filters
                    </a>
                </div>
            <?php else: ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(290px, 1fr)); gap: 20px;">
                    <?php foreach ($tasks as $task): ?>
                        <?php 
                            $t_status = strtoupper($task['status']);
                            $badgeClass = $t_status === 'OPEN' ? 'status-open' : ($t_status === 'COMPLETED' ? 'status-completed' : 'status-in-progress');
                            $skills = !empty($task['skills_list']) ? explode('||', $task['skills_list']) : [];
                        ?>
                        <div class="ct-task-card sr">
                            <div>
                                <!-- Top Tag + Status Badge -->
                                <div class="ct-task-card-header">
                                    <span class="ct-tag"><?= e($task['category_name']) ?></span>
                                    <span class="status-badge <?= $badgeClass ?>">
                                        <?php if ($t_status === 'IN_PROGRESS'): ?><span class="pulse-dot"></span><?php endif; ?>
                                        <?= e($task['status']) ?>
                                    </span>
                                </div>

                                <!-- Task Title -->
                                <h3 class="ct-task-title">
                                    <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= e($task['task_id']) ?>">
                                        <?= e($task['title']) ?>
                                    </a>
                                </h3>

                                <!-- Description Snippet -->
                                <p class="ct-task-desc">
                                    <?= e(mb_strimwidth($task['description'], 0, 95, '...')) ?>
                                </p>

                                <!-- Skill Badges if any -->
                                <?php if (!empty($skills)): ?>
                                    <div class="ct-task-skills">
                                        <?php foreach (array_slice($skills, 0, 3) as $sk): ?>
                                            <span style="font-size: 10px; background: #FAF8F4; color: var(--muted-dark); padding: 2px 8px; border-radius: 12px; border: 1px solid var(--line);">
                                                <?= e($sk) ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div>
                                <div class="ct-task-divider"></div>

                                <!-- Footer: Avatar + Price + Round Arrow Button -->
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
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>

<?php
/**
 * CampusTask - Shared Premium Header Layout
 * 
 * Midnight Navy + Champagne Gold Theme (2026 UI/UX)
 * Palette: Navy (#0B1028), Glow (#262F78), Gold (#E6C27A), Ivory (#F5F1E8)
 * Typography: Poppins (400/500/600/700/800)
 */

// Ensure configuration and database connection are loaded
if (!defined('BASE_URL')) {
    $local_config = __DIR__ . '/../config/database.php';
    if (file_exists($local_config)) {
        require_once $local_config;
    } else {
        require_once __DIR__ . '/../config/database.example.php';
    }
}

// Check logged in user status and role
$is_logged_in = isset($_SESSION['user_id']);
$user_role = $_SESSION['role'] ?? null;
$user_name = $_SESSION['full_name'] ?? 'User';

// Fetch logged-in user profile picture for navbar avatar
$nav_profile_img = '';
if ($is_logged_in && isset($pdo) && $pdo !== null) {
    try {
        $nav_prof_stmt = $pdo->prepare('SELECT profile_image FROM profiles WHERE user_id = :uid LIMIT 1');
        $nav_prof_stmt->execute([':uid' => $_SESSION['user_id']]);
        $nav_profile_img = $nav_prof_stmt->fetchColumn() ?: '';
    } catch (Throwable $e) {
        $nav_profile_img = '';
    }
}
$has_nav_avatar = !empty($nav_profile_img) && (
    file_exists(dirname(__DIR__) . '/' . $nav_profile_img) || 
    str_starts_with($nav_profile_img, 'data:image') ||
    str_starts_with($nav_profile_img, 'http://') ||
    str_starts_with($nav_profile_img, 'https://')
);
$nav_avatar_url = (str_starts_with($nav_profile_img, 'http://') || str_starts_with($nav_profile_img, 'https://') || str_starts_with($nav_profile_img, 'data:image'))
    ? $nav_profile_img
    : (BASE_URL . '/' . ltrim($nav_profile_img, '/'));
$nav_avatar_letter = mb_strtoupper(mb_substr(trim($user_name), 0, 1, 'UTF-8'), 'UTF-8');
if ($nav_avatar_letter === '') {
    $nav_avatar_letter = 'U';
}
$nav_profile_url = ($user_role === 'ADMIN') ? (BASE_URL . '/admin/profile.php') : (BASE_URL . '/student/profile.php');

// Retrieve any pending flash notification
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? e($page_title) . ' | CampusTask' : 'CampusTask — Student Freelance Marketplace' ?></title>
    
    <!-- Typography: Poppins from Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Core Design System & Animations -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/animations.css">

    <!-- Motion & Interaction Scripts -->
    <script src="<?= BASE_URL ?>/assets/js/main.js" defer></script>
</head>
<body>

<!-- High-Impact Scroll Progress Indicator -->
<div id="scrollProgress"></div>

<!-- Midnight Navy Sticky Navbar -->
<header class="navbar">
    <div class="nav-container">
        <!-- Brand Identity with Outlined "Task" -->
        <a href="<?= BASE_URL ?>/index.php" class="nav-brand">
            <span class="nav-brand-text">Campus<span class="nav-brand-task">Task</span></span>
        </a>

        <!-- Main Navigation Links with Gold Dots -->
        <nav class="nav-menu">
            <?php if (!$is_logged_in): ?>
                <a href="<?= BASE_URL ?>/index.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'index.php') ? 'active' : '' ?>">Home</a>
                <span class="nav-dot">•</span>
                <a href="<?= BASE_URL ?>/student/tasks.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'tasks.php') ? 'active' : '' ?>">Marketplace</a>
                <span class="nav-dot">•</span>
                <a href="<?= BASE_URL ?>/index.php#categories" class="nav-link">Categories</a>
                <span class="nav-dot">•</span>
                <a href="<?= BASE_URL ?>/index.php#how-it-works" class="nav-link">How It Works</a>
            <?php elseif ($user_role === 'ADMIN'): ?>
                <a href="<?= BASE_URL ?>/admin/dashboard.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'dashboard.php') ? 'active' : '' ?>">Dashboard</a>
                <span class="nav-dot">•</span>
                <a href="<?= BASE_URL ?>/admin/users.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'users.php') ? 'active' : '' ?>">Users</a>
                <span class="nav-dot">•</span>
                <a href="<?= BASE_URL ?>/admin/tasks.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'tasks.php') ? 'active' : '' ?>">Tasks</a>
                <span class="nav-dot">•</span>
                <a href="<?= BASE_URL ?>/admin/proposals.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'proposals.php') ? 'active' : '' ?>">Proposals</a>
                <span class="nav-dot">•</span>
                <a href="<?= BASE_URL ?>/admin/categories.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'categories.php') ? 'active' : '' ?>">Categories</a>
                <span class="nav-dot">•</span>
                <a href="<?= BASE_URL ?>/admin/skills.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'skills.php') ? 'active' : '' ?>">Skills</a>
                <span class="nav-dot">•</span>
                <a href="<?= BASE_URL ?>/admin/reviews.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'reviews.php') ? 'active' : '' ?>">Reviews</a>
                <span class="nav-dot">•</span>
                <a href="<?= BASE_URL ?>/admin/profile.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'profile.php') ? 'active' : '' ?>">Profile</a>
            <?php elseif ($user_role === 'STUDENT'): ?>
                <a href="<?= BASE_URL ?>/student/dashboard.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'dashboard.php') ? 'active' : '' ?>">Dashboard</a>
                <span class="nav-dot">•</span>
                <a href="<?= BASE_URL ?>/student/tasks.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'tasks.php') ? 'active' : '' ?>">Marketplace</a>
                <span class="nav-dot">•</span>
                <a href="<?= BASE_URL ?>/student/post-task.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'post-task.php') ? 'active' : '' ?>">Post a Task</a>
                <span class="nav-dot">•</span>
                <a href="<?= BASE_URL ?>/student/my-applications.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'my-applications.php') ? 'active' : '' ?>">My Proposals</a>
                <span class="nav-dot">•</span>
                <a href="<?= BASE_URL ?>/student/profile.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'profile.php') ? 'active' : '' ?>">Profile</a>
            <?php endif; ?>
        </nav>

        <!-- Right Side Actions & Auth Buttons -->
        <div class="nav-actions">
            <?php if (!$is_logged_in): ?>
                <a href="<?= BASE_URL ?>/login.php" class="ct-pill ct-pill--outline">Login</a>
                <a href="<?= BASE_URL ?>/register.php" class="ct-pill ct-pill--gold">Join Free</a>
            <?php else: ?>
                <div style="display: flex; align-items: center; gap: 0.85rem;">
                    <span class="user-badge <?= $user_role === 'ADMIN' ? 'admin-badge' : 'student-badge' ?>">
                        <?= e($user_role) ?>
                    </span>
                    <a href="<?= e($nav_profile_url) ?>" title="<?= e($user_name) ?>" style="display: inline-flex; align-items: center; justify-content: center; width: 38px; height: 38px; min-width: 38px; border-radius: 50%; border: 1.5px solid var(--gold, #F2C867); overflow: hidden; text-decoration: none; flex-shrink: 0; box-shadow: 0 2px 8px rgba(230, 194, 122, 0.25); vertical-align: middle;">
                        <?php if ($has_nav_avatar): ?>
                            <img src="<?= e($nav_avatar_url) ?>" alt="<?= e($user_name) ?>" style="width: 100%; height: 100%; object-fit: cover; display: block; border-radius: 50%;">
                        <?php else: ?>
                            <span style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #1E293B, #0F172A); color: var(--gold, #F2C867); font-weight: 700; font-size: 0.95rem; line-height: 1; user-select: none;">
                                <?= e($nav_avatar_letter) ?>
                            </span>
                        <?php endif; ?>
                    </a>
                    <a href="<?= BASE_URL ?>/logout.php" class="ct-pill ct-pill--outline" style="height: 38px; padding: 0 16px; font-size: 11px;">Logout</a>
                </div>
            <?php endif; ?>

            <!-- Mobile Hamburger Toggle -->
            <button class="nav-hamburger" aria-label="Toggle navigation menu" aria-expanded="false">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </div>
</header>

<?php if (empty($full_width_layout)): ?>
<!-- Main Page Container -->
<div class="container main-wrapper">
    <!-- Flash Messages (Handled by CSS/JS Toast system) -->
    <?php if ($flash): ?>
        <div class="flash-alert flash-<?= e($flash['type']) ?>" role="alert">
            <span><?= e($flash['message']) ?></span>
        </div>
    <?php endif; ?>
<?php else: ?>
    <!-- Standalone Flash Messages Container for Full-Width Pages -->
    <?php if ($flash): ?>
        <div class="container" style="padding-top: 1.5rem; position: relative; z-index: 100;">
            <div class="flash-alert flash-<?= e($flash['type']) ?>" role="alert">
                <span><?= e($flash['message']) ?></span>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php
/**
 * CampusTask - Role-Based Access Control (RBAC) & Authentication Helpers
 * 
 * Course: CSE 2291 - Database Management System (DBMS)
 * Role: Access Control (Person B)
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

/**
 * Check if the user is currently authenticated.
 *
 * @return bool
 */
function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get the current logged-in user's ID.
 *
 * @return int|null
 */
function current_user_id(): ?int {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * Get the current logged-in user's role ('STUDENT' or 'ADMIN').
 *
 * @return string|null
 */
function current_user_role(): ?string {
    return $_SESSION['role'] ?? null;
}

/**
 * Restrict access to authenticated users only.
 * If not authenticated, redirects to login page with an error flash message.
 *
 * @return void
 */
function require_login(): void {
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to access this page.');
        redirect('login.php');
    }

    // Optional real-time status check against database if $pdo is available
    global $pdo;
    if (isset($pdo) && $pdo !== null) {
        try {
            $stmt = $pdo->prepare('SELECT account_status FROM users WHERE user_id = :id LIMIT 1');
            $stmt->execute([':id' => current_user_id()]);
            $status = $stmt->fetchColumn();

            // Only terminate session if account is explicitly marked DEACTIVATED and not a demo account (1, 2, 3)
            if ($status === 'DEACTIVATED' && !in_array((int)current_user_id(), [1, 2, 3], true)) {
                $_SESSION = [];
                session_destroy();
                session_start();
                set_flash('error', 'Your account has been deactivated. Please contact an administrator.');
                redirect('login.php');
            }
        } catch (Throwable $e) {
            // Silently continue if database is undergoing migration/testing
        }
    }
}

/**
 * Restrict access to STUDENT users only.
 * Prevents Admins or guests from executing student-only actions.
 *
 * @return void
 */
function require_student(): void {
    require_login();

    if (current_user_role() !== 'STUDENT') {
        set_flash('error', 'Access denied. Student account required.');
        if (current_user_role() === 'ADMIN') {
            redirect('admin/dashboard.php');
        } else {
            redirect('login.php');
        }
    }
}

/**
 * Restrict access to ADMIN users only.
 * Prevents Students or guests from accessing administrative moderation pages.
 *
 * @return void
 */
function require_admin(): void {
    require_login();

    if (current_user_role() !== 'ADMIN') {
        set_flash('error', 'Access denied. Administrator privileges required.');
        if (current_user_role() === 'STUDENT') {
            redirect('student/dashboard.php');
        } else {
            redirect('login.php');
        }
    }
}

/**
 * Generate or retrieve current CSRF token for forms.
 *
 * @return string
 */
function csrf_token(): string {
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        try {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        } catch (Throwable $e) {
            $_SESSION['csrf_token'] = md5(uniqid(mt_rand(), true));
        }
    }
    return $_SESSION['csrf_token'];
}

/**
 * Return an HTML hidden input containing the CSRF token.
 *
 * @return string
 */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Validate submitted CSRF token against session token.
 *
 * @return bool
 */
function validate_csrf(): bool {
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    $token = $_POST['csrf_token'] ?? '';
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Record an administrative activity in the audit log.
 *
 * @param string $action
 * @param string $target_type
 * @param int|null $target_id
 * @param string $details
 * @return void
 */
function log_admin_activity(string $action, string $target_type, ?int $target_id, string $details): void {
    global $pdo;
    if (!isset($pdo) || $pdo === null) return;
    try {
        $admin_id = current_user_id() ?? 1;
        $admin_name = $_SESSION['full_name'] ?? 'System Administrator';
        $stmt = $pdo->prepare('
            INSERT INTO admin_activity_logs (admin_id, admin_name, action, target_type, target_id, details, created_at) 
            VALUES (:admin_id, :admin_name, :action, :target_type, :target_id, :details, NOW())
        ');
        $stmt->execute([
            ':admin_id'    => $admin_id,
            ':admin_name'  => $admin_name,
            ':action'      => $action,
            ':target_type' => $target_type,
            ':target_id'   => $target_id,
            ':details'     => $details
        ]);
    } catch (Throwable $e) {
        // Fail-safe to avoid breaking primary action if logs table has migration delay
    }
}

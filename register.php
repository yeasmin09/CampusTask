<?php
/**
 * CampusTask - Student Registration & Onboarding
 * 
 * Midnight Navy + Champagne Gold Theme
 * Centered white card on dark canvas with gold focus ring & motion
 */

$page_title = 'Join CampusTask';

// Load configuration and database connection
$config_path = __DIR__ . '/config/database.php';
if (file_exists($config_path)) {
    require_once $config_path;
} else {
    require_once __DIR__ . '/config/database.example.php';
}

// If already logged in, redirect to respective dashboard
if (isset($_SESSION['user_id'])) {
    if (($_SESSION['role'] ?? '') === 'ADMIN') {
        redirect('admin/dashboard.php');
    } else {
        redirect('student/dashboard.php');
    }
}

$errors = [];
$full_name = '';
$email = '';

// Process registration form submission
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    // 1. Validation
    if ($full_name === '') {
        $errors[] = 'Full name is required.';
    } elseif (mb_strlen($full_name) < 3 || mb_strlen($full_name) > 100) {
        $errors[] = 'Full name must be between 3 and 100 characters.';
    }

    if ($email === '') {
        $errors[] = 'University email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid university email address.';
    }

    if ($password === '') {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }

    if ($password !== $password_confirm) {
        $errors[] = 'Password confirmation does not match.';
    }

    // 2. Check for duplicate email and create account if valid
    if (empty($errors)) {
        if (!isset($pdo) || $pdo === null) {
            $errors[] = 'Database connection error. Please ensure MySQL is running in XAMPP.';
        } else {
            try {
                $check_stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = :email LIMIT 1');
                $check_stmt->execute([':email' => $email]);
                if ($check_stmt->fetch()) {
                    $errors[] = 'This university email address is already registered. Please sign in instead.';
                } else {
                    $password_hash = password_hash($password, PASSWORD_BCRYPT);

                    $insert_stmt = $pdo->prepare('
                        INSERT INTO users (full_name, email, password_hash, role, account_status, created_at)
                        VALUES (:full_name, :email, :password_hash, :role, :account_status, NOW())
                    ');

                    $insert_stmt->execute([
                        ':full_name'      => $full_name,
                        ':email'          => $email,
                        ':password_hash'  => $password_hash,
                        ':role'           => 'STUDENT',
                        ':account_status' => 'ACTIVE'
                    ]);

                    $new_user_id = (int)$pdo->lastInsertId();

                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $new_user_id;
                    $_SESSION['full_name'] = $full_name;
                    $_SESSION['role'] = 'STUDENT';

                    set_flash('success', 'Account created successfully! Welcome to CampusTask, ' . $full_name . '.');
                    redirect('student/dashboard.php');
                }
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors[] = 'This email address is already registered.';
                } else {
                    $errors[] = 'A database error occurred during registration: ' . $e->getMessage();
                }
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width: 500px; margin: 30px auto; padding: 0 16px;">
    <!-- Centered White Card on Dark Canvas -->
    <div class="ct-card sr revealed" style="border-radius: var(--r-card); padding: 40px 36px; box-shadow: var(--shadow-card);">
        
        <!-- Header / Greeting -->
        <div style="text-align: center; margin-bottom: 26px;">
            <div class="ct-tag" style="margin-bottom: 12px;">✦ JOIN FREE</div>
            <h1 style="font-size: 2.2rem; font-weight: 800; color: var(--ink); margin-bottom: 8px;">
                Create Account
            </h1>
            <p style="font-size: 0.92rem; color: var(--muted-dark); margin: 0;">
                Join university student freelancers on campus.
            </p>
        </div>

        <!-- Error Alert with One-Time Shake Animation -->
        <?php if (!empty($errors)): ?>
            <div class="flash-alert flash-error" style="animation: shakeError 0.45s ease; margin-bottom: 20px;">
                <ul style="margin: 0; padding-left: 18px; font-size: 0.9rem;">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Registration Form -->
        <form action="<?= BASE_URL ?>/register.php" method="POST" novalidate>
            <!-- Full Name -->
            <div class="form-group">
                <label for="full_name" class="form-label">Full Name <span style="color: #EF4444;">*</span></label>
                <input 
                    type="text" 
                    id="full_name" 
                    name="full_name" 
                    class="form-control" 
                    placeholder="e.g. Tanvir Hassan"
                    value="<?= e($full_name) ?>" 
                    required 
                    autocomplete="name"
                >
            </div>

            <!-- Email -->
            <div class="form-group">
                <label for="email" class="form-label">University Email <span style="color: #EF4444;">*</span></label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    class="form-control" 
                    placeholder="e.g. tanvir@student.test"
                    value="<?= e($email) ?>" 
                    required 
                    autocomplete="email"
                >
            </div>

            <!-- Password -->
            <div class="form-group">
                <label for="password" class="form-label">Password (Min. 6 chars) <span style="color: #EF4444;">*</span></label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    class="form-control" 
                    placeholder="Create a strong password"
                    required 
                    autocomplete="new-password"
                >
            </div>

            <!-- Password Confirmation -->
            <div class="form-group" style="margin-bottom: 24px;">
                <label for="password_confirm" class="form-label">Confirm Password <span style="color: #EF4444;">*</span></label>
                <input 
                    type="password" 
                    id="password_confirm" 
                    name="password_confirm" 
                    class="form-control" 
                    placeholder="Re-enter your password"
                    required 
                    autocomplete="new-password"
                >
                <div style="margin-top: 8px;">
                    <label style="font-size: 0.85rem; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; color: var(--muted-dark);">
                        <input type="checkbox" id="togglePassword"> Show passwords
                    </label>
                </div>
            </div>

            <!-- Gold Pill Submit Button -->
            <button type="submit" class="ct-pill ct-pill--gold ct-pill--lg" style="width: 100%; border: none;">
                Create Free Account &rarr;
            </button>
        </form>

        <!-- Footer / Sign In Link -->
        <div style="margin-top: 24px; padding-top: 18px; border-top: 1px solid var(--line); font-size: 0.9rem; color: var(--muted-dark); text-align: center;">
            Already have an account? 
            <a href="<?= BASE_URL ?>/login.php" style="font-weight: 700; color: #8A6420; margin-left: 4px;">
                Sign In &rarr;
            </a>
        </div>
    </div>
</div>

<script>
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    const passwordConfirmInput = document.getElementById('password_confirm');

    if (togglePassword && passwordInput && passwordConfirmInput) {
        togglePassword.addEventListener('change', function() {
            const newType = this.checked ? 'text' : 'password';
            passwordInput.type = newType;
            passwordConfirmInput.type = newType;
        });
    }
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>

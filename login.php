<?php
/**
 * CampusTask - User Authentication (Sign In)
 * 
 * Midnight Navy + Champagne Gold Theme
 * Centered white card on dark canvas with gold accents & motion
 */

$page_title = 'Sign In';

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
$email = '';

// Process form submission
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validation
    if ($email === '') {
        $errors[] = 'University email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid university email address.';
    }

    if ($password === '') {
        $errors[] = 'Password is required.';
    }

    // Attempt authentication if validation passes
    if (empty($errors)) {
        if (!isset($pdo) || $pdo === null) {
            $errors[] = 'Database connection error. Please ensure MySQL is running in XAMPP.';
        } else {
            try {
                $stmt = $pdo->prepare('SELECT user_id, full_name, email, password_hash, role, account_status FROM users WHERE email = :email LIMIT 1');
                $stmt->execute([':email' => $email]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password_hash'])) {
                    if ($user['account_status'] === 'DEACTIVATED') {
                        $errors[] = 'Your account has been deactivated. Please contact an administrator.';
                    } else {
                        session_regenerate_id(true);

                        $_SESSION['user_id'] = (int)$user['user_id'];
                        $_SESSION['full_name'] = $user['full_name'];
                        $_SESSION['role'] = $user['role'];

                        set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');

                        if ($user['role'] === 'ADMIN') {
                            redirect('admin/dashboard.php');
                        } else {
                            redirect('student/dashboard.php');
                        }
                    }
                } else {
                    $errors[] = 'Invalid email or password. Please verify your credentials.';
                }
            } catch (PDOException $e) {
                $errors[] = 'A database query error occurred: ' . $e->getMessage();
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width: 480px; margin: 36px auto; padding: 0 16px;">
    <!-- Centered White Card on Dark Canvas -->
    <div class="ct-card sr revealed" style="border-radius: var(--r-card); padding: 40px 36px; box-shadow: var(--shadow-card);">
        
        <!-- Header / Greeting -->
        <div style="text-align: center; margin-bottom: 28px;">
            <div class="ct-tag" style="margin-bottom: 12px;">✦ MEMBER PORTAL</div>
            <h1 style="font-size: 2.2rem; font-weight: 800; color: var(--ink); margin-bottom: 8px;">
                Welcome Back
            </h1>
            <p style="font-size: 0.92rem; color: var(--muted-dark); margin: 0;">
                Log in to collaborate on campus tasks & track earnings.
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

        <!-- Sign In Form -->
        <form action="" method="POST">
            <!-- Email Field -->
            <div class="form-group">
                <label for="email" class="form-label">University Email Address</label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    class="form-control <?= !empty($errors) ? 'is-invalid' : '' ?>" 
                    placeholder="e.g. rafi@student.test"
                    value="<?= e($email) ?>" 
                    required 
                    autocomplete="email"
                >
            </div>

            <!-- Password Field with Animated Toggle -->
            <div class="form-group" style="margin-bottom: 26px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                    <label for="password" class="form-label" style="margin-bottom: 0;">Password</label>
                    <span style="font-size: 0.78rem; color: var(--muted-dark); font-weight: 500;">Bcrypt Secured</span>
                </div>
                
                <div class="input-group-password">
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="form-control <?= !empty($errors) ? 'is-invalid' : '' ?>" 
                        placeholder="Enter your password"
                        required 
                        autocomplete="current-password"
                        style="padding-right: 48px;"
                    >
                    <button type="button" class="password-toggle" id="togglePasswordBtn" data-target="password" aria-label="Toggle password visibility">
                        👁️
                    </button>
                </div>
            </div>

            <!-- Gold Pill Submit Button with Ripple & Submit Spinner -->
            <button type="submit" class="ct-pill ct-pill--gold ct-pill--lg" style="width: 100%; border: none;">
                Sign In to Workspace &rarr;
            </button>
        </form>

        <!-- Footer / Register Link -->
        <div style="margin-top: 24px; padding-top: 18px; border-top: 1px solid var(--line); font-size: 0.9rem; color: var(--muted-dark); text-align: center;">
            Don't have an account yet? 
            <a href="<?= BASE_URL ?>/register.php" style="font-weight: 700; color: #8A6420; margin-left: 4px;">
                Register as Student &rarr;
            </a>
        </div>
    </div>
</div>

<script>
    // Smooth Flip Animation on Password Visibility Toggle
    const toggleBtn = document.getElementById('togglePasswordBtn');
    const pwdField = document.getElementById('password');

    if (toggleBtn && pwdField) {
        toggleBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const isText = pwdField.type === 'text';
            pwdField.type = isText ? 'password' : 'text';
            this.style.transform = 'scale(0.85) rotate(15deg)';
            this.innerHTML = isText ? '👁️' : '👁️‍🗨️';
            this.setAttribute('aria-label', isText ? 'Show password' : 'Hide password');
            setTimeout(() => {
                this.style.transform = 'scale(1) rotate(0deg)';
            }, 150);
        });
    }
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>

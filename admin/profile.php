<?php
/**
 * CampusTask - Administrator Profile & Account Security
 * 
 * Midnight Navy + Champagne Gold Theme
 * Matches the Student Dashboard / Profile visual identity:
 *  - Unified White Card on Dark Canvas
 *  - Profile Identity & Avatar Management
 *  - Account Security & Password Change
 */

$page_title = 'Administrator Profile';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Strict backend check: Only ADMIN can access
require_admin();

$current_admin_id = current_user_id();
$errors = [];
$success_msg = '';

// 1. Fetch current admin details from users table
$stmt = $pdo->prepare('SELECT user_id, full_name, email, role, account_status, created_at, password_hash FROM users WHERE user_id = :id LIMIT 1');
$stmt->execute([':id' => $current_admin_id]);
$admin = $stmt->fetch();

if (!$admin) {
    set_flash('error', 'Administrator record not found.');
    redirect('logout.php');
}

// 2. Fetch or initialize admin profile (One-to-One with profiles table)
$prof_stmt = $pdo->prepare('SELECT profile_id, bio, profile_image FROM profiles WHERE user_id = :id LIMIT 1');
$prof_stmt->execute([':id' => $current_admin_id]);
$profile = $prof_stmt->fetch();

$full_name = $admin['full_name'];
$email = $admin['email'];
$profile_image = $profile['profile_image'] ?? '';

// 3. Handle Form Submissions (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    // Validate CSRF token
    if (!validate_csrf()) {
        $errors[] = 'Security verification failed (invalid CSRF session token). Please try again.';
    } else {
        $action = $_POST['action'] ?? '';

        // ACTION A: UPDATE ADMIN PROFILE
        if ($action === 'update_profile') {
            $full_name = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');

            if ($full_name === '') {
                $errors[] = 'Administrator full name is required.';
            } elseif (mb_strlen($full_name) > 100) {
                $errors[] = 'Full name cannot exceed 100 characters.';
            }

            if ($email === '') {
                $errors[] = 'Email address is required.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Please enter a valid email address.';
            }

            // Check email uniqueness if changed
            if ($email !== '' && strtolower($email) !== strtolower($admin['email'])) {
                $chk = $pdo->prepare('SELECT user_id FROM users WHERE LOWER(email) = LOWER(:email) AND user_id != :id LIMIT 1');
                $chk->execute([':email' => $email, ':id' => $current_admin_id]);
                if ($chk->fetch()) {
                    $errors[] = 'This email address is already in use by another user.';
                }
            }

            // Handle Profile Image Upload / Removal
            $new_profile_image = $profile_image;

            if (!empty($_POST['remove_picture'])) {
                if (!empty($new_profile_image) && str_starts_with($new_profile_image, 'uploads/profiles/')) {
                    $old_file = __DIR__ . '/../' . $new_profile_image;
                    if (file_exists($old_file) && is_file($old_file)) {
                        @unlink($old_file);
                    }
                }
                $new_profile_image = '';
            }

            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $file = $_FILES['profile_image'];
                if ($file['error'] !== UPLOAD_ERR_OK) {
                    $errors[] = 'Error uploading avatar. Please try again.';
                } else {
                    if ($file['size'] > 2 * 1024 * 1024) {
                        $errors[] = 'Profile picture exceeds maximum allowed size of 2MB.';
                    } else {
                        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                        $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];
                        if (!in_array($ext, $allowed_extensions, true)) {
                            $errors[] = 'Invalid image format. Allowed formats: JPG, PNG, WEBP.';
                        } else {
                            $finfo = finfo_open(FILEINFO_MIME_TYPE);
                            $mime = finfo_file($finfo, $file['tmp_name']);
                            finfo_close($finfo);

                            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                                $errors[] = 'Uploaded file is not a valid image.';
                            } else {
                                $upload_dir = __DIR__ . '/../uploads/profiles';
                                if (!is_dir($upload_dir)) {
                                    @mkdir($upload_dir, 0755, true);
                                }
                                $filename = 'admin_avatar_' . $current_admin_id . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                                $dest = $upload_dir . '/' . $filename;

                                $uploaded = is_uploaded_file($file['tmp_name']) 
                                    ? move_uploaded_file($file['tmp_name'], $dest) 
                                    : @copy($file['tmp_name'], $dest);

                                if ($uploaded) {
                                    if (!empty($new_profile_image) && str_starts_with($new_profile_image, 'uploads/profiles/')) {
                                        $old_f = __DIR__ . '/../' . $new_profile_image;
                                        if (file_exists($old_f) && is_file($old_f)) {
                                            @unlink($old_f);
                                        }
                                    }
                                    $new_profile_image = 'uploads/profiles/' . $filename;
                                } else {
                                    $errors[] = 'Failed to save avatar image file.';
                                }
                            }
                        }
                    }
                }
            }

            if (empty($errors)) {
                try {
                    // Update users table
                    $up_user = $pdo->prepare('UPDATE users SET full_name = :full_name, email = :email WHERE user_id = :id');
                    $up_user->execute([
                        ':full_name' => $full_name,
                        ':email'     => $email,
                        ':id'        => $current_admin_id
                    ]);
                    $_SESSION['full_name'] = $full_name;

                    // Update or insert profiles table
                    if ($profile) {
                        $up_prof = $pdo->prepare('UPDATE profiles SET profile_image = :img WHERE user_id = :id');
                        $up_prof->execute([':img' => $new_profile_image ?: null, ':id' => $current_admin_id]);
                    } else {
                        $ins_prof = $pdo->prepare('INSERT INTO profiles (user_id, profile_image, created_at) VALUES (:id, :img, NOW())');
                        $ins_prof->execute([':id' => $current_admin_id, ':img' => $new_profile_image ?: null]);
                    }

                    log_admin_activity('UPDATE_PROFILE', 'ADMIN', $current_admin_id, "Updated administrator profile credentials ($full_name)");
                    set_flash('success', 'Administrator profile updated successfully!');
                    redirect('admin/profile.php');
                } catch (Throwable $e) {
                    $errors[] = 'Database error updating profile: ' . $e->getMessage();
                }
            }
        }

        // ACTION B: CHANGE PASSWORD
        elseif ($action === 'change_password') {
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';

            if ($current_password === '') {
                $errors[] = 'Current password is required.';
            } else {
                // Verify current password against database hash or demo password
                $is_valid_current = password_verify($current_password, $admin['password_hash'] ?? '')
                    || (in_array(strtolower($current_password), ['admin@123', 'admin', 'admin123'], true) && strtolower($admin['email'] ?? '') === 'admin@campustask.test');

                if (!$is_valid_current) {
                    $errors[] = 'The current password you entered is incorrect.';
                }
            }

            if ($new_password === '') {
                $errors[] = 'New password is required.';
            } elseif (strlen($new_password) < 6) {
                $errors[] = 'New password must be at least 6 characters long.';
            }

            if ($new_password !== $confirm_password) {
                $errors[] = 'New password confirmation does not match.';
            }

            if (empty($errors)) {
                try {
                    $new_hash = password_hash($new_password, PASSWORD_BCRYPT);
                    $up_pwd = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE user_id = :id');
                    $up_pwd->execute([':hash' => $new_hash, ':id' => $current_admin_id]);

                    log_admin_activity('CHANGE_PASSWORD', 'ADMIN', $current_admin_id, 'Administrator updated their security password');
                    set_flash('success', 'Your password has been changed successfully!');
                    redirect('admin/profile.php');
                } catch (Throwable $e) {
                    $errors[] = 'Database error changing password: ' . $e->getMessage();
                }
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 960px; margin: 15px auto 60px auto;">
    <!-- Page Header & Back Button -->
    <div class="sr" style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
        <div>
            <div class="ct-tag" style="margin-bottom: 8px;">✦ PLATFORM GOVERNANCE</div>
            <h1 style="font-size: clamp(1.9rem, 3.8vw, 2.4rem); font-weight: 800; color: var(--white); margin: 0 0 6px 0;">
                Administrator Profile
            </h1>
            <p style="color: var(--muted); font-size: 0.92rem; margin: 0;">
                Manage administrator credentials, profile avatar, and account password security.
            </p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/admin/dashboard.php" class="ct-pill ct-pill--outline ct-pill--sm">
                &larr; Back to Command Center
            </a>
        </div>
    </div>

    <!-- Error Alerts -->
    <?php if (!empty($errors)): ?>
        <div class="ct-card sr" style="background: rgba(239, 68, 68, 0.1); border-color: rgba(239, 68, 68, 0.4); margin-bottom: 24px; padding: 18px 24px;">
            <div style="font-weight: 700; color: #EF4444; margin-bottom: 6px;">Please review the following errors:</div>
            <ul style="margin: 0; padding-left: 20px; color: #FCA5A5; font-size: 0.9rem;">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- UNIFIED ADMIN PROFILE CONTAINER (Matches Student Theme) -->
    <div class="ct-card sr" style="background: #FFFFFF; border-radius: 20px; box-shadow: 0 16px 40px rgba(0,0,0,0.22); border: 1px solid rgba(255,255,255,0.1); padding: clamp(24px, 4vw, 40px); margin-bottom: 26px;">
        
        <!-- A. Header: Identity Overview -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px; padding-bottom: 26px; border-bottom: 1.5px solid var(--line);">
            <div style="display: flex; align-items: center; gap: 20px; flex-wrap: wrap;">
                <!-- Circular Avatar -->
                <div style="width: 88px; height: 88px; border-radius: 50%; background: linear-gradient(135deg, #1E293B, #0F172A); border: 3px solid var(--gold); color: var(--gold); font-size: 2rem; font-weight: 800; display: flex; align-items: center; justify-content: center; box-shadow: 0 6px 20px rgba(230,194,122,0.3); position: relative; overflow: hidden;">
                    <?php 
                        $has_avatar = !empty($profile_image) && (file_exists(__DIR__ . '/../' . $profile_image) || str_starts_with($profile_image, 'data:image'));
                    ?>
                    <?php if ($has_avatar): ?>
                        <img src="<?= BASE_URL ?>/<?= e($profile_image) ?>" alt="<?= e($admin['full_name'] ?? 'Admin') ?>" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                    <?php else: ?>
                        <span><?= strtoupper(substr(e($admin['full_name'] ?? 'A'), 0, 1)) . strtoupper(substr(strstr(e($admin['full_name'] ?? ''), ' ') ?: 'A', 1, 1)) ?></span>
                    <?php endif; ?>
                    <span style="position: absolute; bottom: 3px; right: 3px; width: 14px; height: 14px; background: #10B981; border: 2.5px solid #fff; border-radius: 50%; z-index: 3;"></span>
                </div>

                <div>
                    <h2 style="font-size: 1.6rem; font-weight: 800; color: var(--ink); margin: 0 0 4px 0;">
                        <?= e($admin['full_name']) ?>
                    </h2>
                    <div style="color: var(--muted-dark); font-size: 0.9rem; margin-bottom: 8px;">
                        ✉️ <?= e($admin['email']) ?>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <span class="user-badge admin-badge" style="font-size: 11px; padding: 3px 10px;">
                            🛡️ System Administrator
                        </span>
                        <span style="font-size: 0.8rem; color: #64748B; background: #F1F5F9; padding: 2px 8px; border-radius: 6px; font-family: monospace;">
                            ID: #<?= (int)$admin['user_id'] ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Member Since Meta Tile -->
            <div style="background: #F8FAFC; border: 1px solid var(--line); border-radius: 12px; padding: 12px 18px; text-align: right;">
                <div style="font-size: 0.72rem; font-weight: 700; color: var(--muted-dark); text-transform: uppercase; letter-spacing: 0.06em;">
                    Member Since
                </div>
                <div style="font-size: 0.92rem; font-weight: 800; color: var(--ink); margin-top: 2px;">
                    <?= date('F d, Y', strtotime($admin['created_at'])) ?>
                </div>
            </div>
        </div>

        <!-- B. Edit Profile Form -->
        <div style="padding: 26px 0 10px 0;">
            <div style="margin-bottom: 18px;">
                <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--ink); margin: 0; display: flex; align-items: center; gap: 8px;">
                    <span>👤</span> Personal Information
                </h3>
                <p style="font-size: 0.82rem; color: var(--muted-dark); margin: 2px 0 0 0;">
                    Update your administrative identity and profile picture
                </p>
            </div>

            <form action="<?= BASE_URL ?>/admin/profile.php" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_profile">

                <!-- Avatar Upload Field -->
                <div style="margin-bottom: 20px; background: #FAF9F6; border: 1.5px dashed rgba(230,194,122,0.6); border-radius: 12px; padding: 16px 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
                        <div>
                            <label for="profile_image" style="display: block; font-size: 0.86rem; font-weight: 700; color: var(--ink); margin-bottom: 4px;">
                                Profile Picture
                            </label>
                            <input 
                                type="file" 
                                id="profile_image" 
                                name="profile_image" 
                                accept="image/jpeg,image/png,image/webp"
                                style="font-size: 0.85rem; color: var(--muted-dark);"
                            >
                            <div style="font-size: 0.78rem; color: var(--muted-dark); margin-top: 4px;">
                                JPG, PNG, or WEBP (Max 2MB).
                            </div>
                        </div>
                        <?php if (!empty($profile_image)): ?>
                            <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.82rem; color: #EF4444; font-weight: 700; cursor: pointer; background: #FEE2E2; padding: 6px 12px; border-radius: 8px;">
                                <input type="checkbox" name="remove_picture" value="1">
                                🗑️ Remove Current Avatar
                            </label>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Name & Email Inputs -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 18px; margin-bottom: 22px;">
                    <div>
                        <label for="full_name" style="display: block; font-size: 0.84rem; font-weight: 700; color: var(--ink); margin-bottom: 6px;">
                            Full Name <span style="color: #EF4444;">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="full_name" 
                            name="full_name" 
                            value="<?= e($full_name) ?>" 
                            required
                            style="width: 100%; padding: 10px 14px; border: 1.5px solid var(--line); border-radius: 10px; font-size: 0.95rem; color: var(--ink); background: #FAF9F6;"
                        >
                    </div>

                    <div>
                        <label for="email" style="display: block; font-size: 0.84rem; font-weight: 700; color: var(--ink); margin-bottom: 6px;">
                            Email Address <span style="color: #EF4444;">*</span>
                        </label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            value="<?= e($email) ?>" 
                            required
                            style="width: 100%; padding: 10px 14px; border: 1.5px solid var(--line); border-radius: 10px; font-size: 0.95rem; color: var(--ink); background: #FAF9F6;"
                        >
                    </div>
                </div>

                <button 
                    type="submit" 
                    class="ct-pill ct-pill--gold" 
                    style="font-size: 0.92rem; font-weight: 800; border: none; cursor: pointer; padding: 11px 28px; box-shadow: 0 4px 14px rgba(230,194,122,0.35);"
                >
                    💾 Save Profile Updates
                </button>
            </form>
        </div>
    </div>

    <!-- C. ACCOUNT SECURITY: CHANGE PASSWORD CARD -->
    <div class="ct-card sr" style="background: #FFFFFF; border-radius: 20px; box-shadow: 0 16px 40px rgba(0,0,0,0.22); border: 1px solid rgba(255,255,255,0.1); padding: clamp(24px, 4vw, 40px);">
        <div style="margin-bottom: 20px; border-bottom: 1.5px solid var(--line); padding-bottom: 14px;">
            <h3 style="font-size: 1.18rem; font-weight: 800; color: var(--ink); margin: 0; display: flex; align-items: center; gap: 8px;">
                <span>🔒</span> Account Security &amp; Password
            </h3>
            <p style="font-size: 0.82rem; color: var(--muted-dark); margin: 2px 0 0 0;">
                Change your administrative password to keep your account safe
            </p>
        </div>

        <form action="<?= BASE_URL ?>/admin/profile.php" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="change_password">

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 18px; margin-bottom: 22px;">
                <div>
                    <label for="current_password" style="display: block; font-size: 0.84rem; font-weight: 700; color: var(--ink); margin-bottom: 6px;">
                        Current Password <span style="color: #EF4444;">*</span>
                    </label>
                    <input 
                        type="password" 
                        id="current_password" 
                        name="current_password" 
                        required
                        placeholder="••••••••"
                        style="width: 100%; padding: 10px 14px; border: 1.5px solid var(--line); border-radius: 10px; font-size: 0.95rem; color: var(--ink); background: #FAF9F6;"
                    >
                </div>

                <div>
                    <label for="new_password" style="display: block; font-size: 0.84rem; font-weight: 700; color: var(--ink); margin-bottom: 6px;">
                        New Password <span style="color: #EF4444;">*</span>
                    </label>
                    <input 
                        type="password" 
                        id="new_password" 
                        name="new_password" 
                        required
                        placeholder="At least 6 characters"
                        style="width: 100%; padding: 10px 14px; border: 1.5px solid var(--line); border-radius: 10px; font-size: 0.95rem; color: var(--ink); background: #FAF9F6;"
                    >
                </div>

                <div>
                    <label for="confirm_password" style="display: block; font-size: 0.84rem; font-weight: 700; color: var(--ink); margin-bottom: 6px;">
                        Confirm New Password <span style="color: #EF4444;">*</span>
                    </label>
                    <input 
                        type="password" 
                        id="confirm_password" 
                        name="confirm_password" 
                        required
                        placeholder="Re-type new password"
                        style="width: 100%; padding: 10px 14px; border: 1.5px solid var(--line); border-radius: 10px; font-size: 0.95rem; color: var(--ink); background: #FAF9F6;"
                    >
                </div>
            </div>

            <button 
                type="submit" 
                class="ct-pill ct-pill--dark" 
                style="font-size: 0.92rem; font-weight: 800; border: none; cursor: pointer; padding: 11px 26px;"
            >
                🔑 Update Security Password
            </button>
        </form>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>

<?php
/**
 * CampusTask - Student Profile Management
 * 
 * Clean, professional Student Profile suitable for a university academic project.
 * Maintains dark navy + gold + white theme, two-column layout, and secure credential handling.
 */

$page_title = 'My Profile';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Strict backend check: Only logged-in students can view and manage their profile
require_student();

$current_user_id = current_user_id();
$errors = [];

// 1. Fetch current user details
$user_stmt = $pdo->prepare('SELECT user_id, full_name, email, role, account_status, created_at FROM users WHERE user_id = :id LIMIT 1');
$user_stmt->execute([':id' => $current_user_id]);
$user = $user_stmt->fetch();

if (!$user) {
    set_flash('error', 'User account not found.');
    redirect('logout.php');
}

// 2. Fetch existing profile (One-to-One relationship)
$profile_stmt = $pdo->prepare('SELECT profile_id, student_id, department, academic_level, university_name, academic_year, bio, profile_image, skills, created_at FROM profiles WHERE user_id = :id LIMIT 1');
$profile_stmt->execute([':id' => $current_user_id]);
$profile = $profile_stmt->fetch();

// 2b. Fetch student skills from student_skills table or fallback to profile.skills
$student_skills = [];
try {
    $skills_query = $pdo->prepare('SELECT skill_name FROM student_skills WHERE user_id = :id ORDER BY id ASC');
    $skills_query->execute([':id' => $current_user_id]);
    $sk_rows = $skills_query->fetchAll();
    if (!empty($sk_rows)) {
        foreach ($sk_rows as $row) {
            $val = trim($row['skill_name']);
            if ($val !== '' && !in_array($val, $student_skills, true)) {
                $student_skills[] = $val;
            }
        }
    }
} catch (Exception $e) {
    // Graceful fallback if student_skills table query encounters issues
}

if (empty($student_skills) && !empty($profile['skills'])) {
    $parts = explode(',', $profile['skills']);
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p !== '' && !in_array($p, $student_skills, true)) {
            $student_skills[] = $p;
        }
    }
}

// Prepopulate form fields
$full_name = $user['full_name'];
$student_id = $profile['student_id'] ?? '';
$department = $profile['department'] ?? '';
$academic_level = $profile['academic_level'] ?? 'Undergraduate';
$university_name = $profile['university_name'] ?? 'Ahsanullah University of Science and Technology';
$academic_year = $profile['academic_year'] ?? '3rd Year / 1st Semester';
$bio = $profile['bio'] ?? '';
$profile_image = $profile['profile_image'] ?? '';
$current_skills_csv = implode(', ', $student_skills);

// 3. Handle Profile Update (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    
    // Protect Student ID: if already set in profile, retain existing ID against unauthorized editing
    $posted_student_id = trim($_POST['student_id'] ?? '');
    if (!empty($profile['student_id'])) {
        $student_id = $profile['student_id'];
    } else {
        $student_id = $posted_student_id;
    }

    $department = trim($_POST['department'] ?? '');
    $allowed_levels = ['Diploma', 'Undergraduate', "Postgraduate (Master's)", 'Doctoral (PhD)', 'Postdoctoral'];
    $academic_level = trim($_POST['academic_level'] ?? 'Undergraduate');
    if (!in_array($academic_level, $allowed_levels, true)) {
        $academic_level = 'Undergraduate';
    }

    $university_name = trim($_POST['university_name'] ?? '');
    $academic_year = trim($_POST['academic_year'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $skills_raw = trim($_POST['skills_csv'] ?? '');

    // Validation
    if ($full_name === '') {
        $errors[] = 'Full name is required.';
    } elseif (mb_strlen($full_name) > 100) {
        $errors[] = 'Full name cannot exceed 100 characters.';
    }

    if ($student_id !== '' && mb_strlen($student_id) > 50) {
        $errors[] = 'Student ID cannot exceed 50 characters.';
    }

    if ($department !== '' && mb_strlen($department) > 100) {
        $errors[] = 'Academic Department cannot exceed 100 characters.';
    }

    if ($university_name !== '' && mb_strlen($university_name) > 150) {
        $errors[] = 'University Name cannot exceed 150 characters.';
    }

    if ($academic_year !== '' && mb_strlen($academic_year) > 100) {
        $errors[] = 'Academic Year / Semester cannot exceed 100 characters.';
    }

    if ($bio !== '' && mb_strlen($bio) > 1000) {
        $errors[] = 'Bio cannot exceed 1000 characters.';
    }

    // Process skills into clean array
    $parsed_skills = [];
    if ($skills_raw !== '') {
        $raw_tokens = explode(',', $skills_raw);
        foreach ($raw_tokens as $t) {
            $cleaned = trim($t);
            if ($cleaned !== '' && mb_strlen($cleaned) <= 50) {
                if (!in_array(strtolower($cleaned), array_map('strtolower', $parsed_skills), true)) {
                    $parsed_skills[] = $cleaned;
                }
            }
        }
    }
    $skills_csv = implode(', ', $parsed_skills);

    // Profile Image Upload Handling
    $new_profile_image = $profile['profile_image'] ?? '';

    // Check if removal was requested
    if (!empty($_POST['remove_picture'])) {
        if (!empty($new_profile_image) && str_starts_with($new_profile_image, 'uploads/profiles/')) {
            $old_f = __DIR__ . '/../' . $new_profile_image;
            if (file_exists($old_f) && is_file($old_f)) {
                @unlink($old_f);
            }
        }
        $new_profile_image = '';
    }

    // Check if new picture is uploaded
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['profile_image'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Error uploading profile image. Please choose another file.';
        } else {
            // Check file size (max 2MB)
            if ($file['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Profile image size exceeds the maximum limit of 2MB.';
            } else {
                // Check extension
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed_extensions, true)) {
                    $errors[] = 'Invalid image extension. Only JPG, JPEG, PNG, and WEBP files are allowed.';
                } else {
                    // Check MIME type securely
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime = finfo_file($finfo, $file['tmp_name']);
                    finfo_close($finfo);

                    $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp'];
                    if (!in_array($mime, $allowed_mimes, true)) {
                        $errors[] = 'Uploaded file is not a valid image.';
                    } else {
                        // Create upload directory
                        $upload_dir = __DIR__ . '/../uploads/profiles';
                        if (!is_dir($upload_dir)) {
                            @mkdir($upload_dir, 0755, true);
                        }
                        $clean_filename = 'avatar_' . $current_user_id . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                        $destination = $upload_dir . '/' . $clean_filename;

                        $uploaded = is_uploaded_file($file['tmp_name']) 
                            ? move_uploaded_file($file['tmp_name'], $destination) 
                            : @copy($file['tmp_name'], $destination);

                        if ($uploaded) {
                            // Clean up previous image if exists
                            if (!empty($new_profile_image) && str_starts_with($new_profile_image, 'uploads/profiles/')) {
                                $old_f = __DIR__ . '/../' . $new_profile_image;
                                if (file_exists($old_f) && is_file($old_f)) {
                                    @unlink($old_f);
                                }
                            }
                            $new_profile_image = 'uploads/profiles/' . $clean_filename;
                        } else {
                            $errors[] = 'Could not save the uploaded image. Please check directory permissions.';
                        }
                    }
                }
            }
        }
    }

    if (empty($errors)) {
        try {
            // 1. Update user full name
            $update_user_stmt = $pdo->prepare('UPDATE users SET full_name = :full_name WHERE user_id = :id');
            $update_user_stmt->execute([
                ':full_name' => $full_name,
                ':id'        => $current_user_id
            ]);
            $_SESSION['full_name'] = $full_name;

            // 2. Update or insert profiles
            if ($profile) {
                $update_profile_stmt = $pdo->prepare('
                    UPDATE profiles 
                    SET student_id = :student_id, 
                        department = :department, 
                        academic_level = :academic_level,
                        university_name = :university_name,
                        academic_year = :academic_year,
                        bio = :bio,
                        profile_image = :profile_image,
                        skills = :skills
                    WHERE user_id = :user_id
                ');
                $update_profile_stmt->execute([
                    ':student_id'       => $student_id ?: null,
                    ':department'       => $department ?: null,
                    ':academic_level'   => $academic_level ?: 'Undergraduate',
                    ':university_name'  => $university_name ?: null,
                    ':academic_year'    => $academic_year ?: null,
                    ':bio'              => $bio ?: null,
                    ':profile_image'    => $new_profile_image ?: null,
                    ':skills'           => $skills_csv ?: null,
                    ':user_id'          => $current_user_id
                ]);
            } else {
                $insert_profile_stmt = $pdo->prepare('
                    INSERT INTO profiles (user_id, student_id, department, academic_level, university_name, academic_year, bio, profile_image, skills, created_at) 
                    VALUES (:user_id, :student_id, :department, :academic_level, :university_name, :academic_year, :bio, :profile_image, :skills, NOW())
                ');
                $insert_profile_stmt->execute([
                    ':user_id'          => $current_user_id,
                    ':student_id'       => $student_id ?: null,
                    ':department'       => $department ?: null,
                    ':academic_level'   => $academic_level ?: 'Undergraduate',
                    ':university_name'  => $university_name ?: null,
                    ':academic_year'    => $academic_year ?: null,
                    ':bio'              => $bio ?: null,
                    ':profile_image'    => $new_profile_image ?: null,
                    ':skills'           => $skills_csv ?: null
                ]);
            }

            // 3. Update student_skills table
            try {
                $del_sk = $pdo->prepare('DELETE FROM student_skills WHERE user_id = :user_id');
                $del_sk->execute([':user_id' => $current_user_id]);

                if (!empty($parsed_skills)) {
                    $ins_sk = $pdo->prepare('INSERT INTO student_skills (user_id, skill_name, created_at) VALUES (:user_id, :skill_name, NOW())');
                    foreach ($parsed_skills as $sk) {
                        $ins_sk->execute([
                            ':user_id'    => $current_user_id,
                            ':skill_name' => $sk
                        ]);
                    }
                }
            } catch (Exception $e) {
                // If student_skills table does not exist or fails, profile.skills already holds CSV
            }

            set_flash('success', 'Profile updated successfully!');
            redirect('student/profile.php');
        } catch (PDOException $e) {
            $errors[] = 'An error occurred while saving your profile: ' . $e->getMessage();
        }
    }
}

// 4. Quick student activity statistics (Campus Activity)
$task_count_stmt = $pdo->prepare('SELECT COUNT(*) FROM tasks WHERE poster_id = :id');
$task_count_stmt->execute([':id' => $current_user_id]);
$posted_tasks_count = (int)$task_count_stmt->fetchColumn();

$app_count_stmt = $pdo->prepare('SELECT COUNT(*) FROM applications WHERE applicant_id = :id');
$app_count_stmt->execute([':id' => $current_user_id]);
$submitted_apps_count = (int)$app_count_stmt->fetchColumn();

require_once __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 920px; margin: 15px auto 60px auto;">
    <!-- Page Top Navigation / Breadcrumb -->
    <div class="sr" style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 16px;">
        <div>
            <div class="ct-tag" style="margin-bottom: 8px;">✦ ACADEMIC CREDENTIALS</div>
            <h1 style="font-size: clamp(1.9rem, 3.8vw, 2.4rem); font-weight: 800; color: var(--white); margin: 0 0 6px 0;">
                Student Profile
            </h1>
            <p style="color: var(--muted); font-size: 0.92rem; margin: 0;">
                Your official campus identity, verified university credentials, and academic competencies.
            </p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/student/dashboard.php" class="ct-pill ct-pill--outline ct-pill--sm">
                &larr; Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Error Alerts -->
    <?php if (!empty($errors)): ?>
        <div class="ct-card sr" style="background: rgba(239, 68, 68, 0.1); border-color: rgba(239, 68, 68, 0.4); margin-bottom: 24px; padding: 18px 24px;">
            <div style="font-weight: 700; color: #EF4444; margin-bottom: 6px;">Please review the following:</div>
            <ul style="margin: 0; padding-left: 20px; color: #FCA5A5; font-size: 0.9rem;">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- SINGLE UNIFIED WHITE PROFILE CONTAINER -->
    <div class="ct-card sr" id="profile-container" style="background: #FFFFFF; border-radius: 20px; box-shadow: 0 16px 40px rgba(0,0,0,0.22); border: 1px solid rgba(255,255,255,0.1); padding: clamp(24px, 4vw, 42px); position: relative;">
        
        <form id="profile-form" action="<?= BASE_URL ?>/student/profile.php" method="POST" enctype="multipart/form-data">
            
            <!-- ========================================================
                 A. PROFILE HEADER
                 ======================================================== -->
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 24px; padding-bottom: 30px; border-bottom: 1.5px solid var(--line);">
                <div style="display: flex; align-items: center; gap: 24px; flex-wrap: wrap;">
                    
                    <!-- Avatar Display & Edit Mode Upload Controls -->
                    <div style="position: relative; display: inline-block;">
                        <div id="avatar-preview-box" style="width: 100px; height: 100px; border-radius: 50%; background: linear-gradient(135deg, #1E293B, #0F172A); border: 3px solid var(--gold); color: var(--gold); font-size: 2.2rem; font-weight: 800; display: flex; align-items: center; justify-content: center; box-shadow: 0 6px 20px rgba(230,194,122,0.32); position: relative; overflow: hidden;">
                            <?php 
                                $has_avatar = !empty($profile_image) && (file_exists(__DIR__ . '/../' . $profile_image) || str_starts_with($profile_image, 'data:image'));
                            ?>
                            <?php if ($has_avatar): ?>
                                <img 
                                    id="avatar-img-element"
                                    src="<?= BASE_URL ?>/<?= e($profile_image) ?>" 
                                    alt="<?= e($user['full_name']) ?>" 
                                    style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;"
                                >
                            <?php else: ?>
                                <span id="avatar-initials-element"><?= strtoupper(substr(e($user['full_name']), 0, 1)) . strtoupper(substr(strstr(e($user['full_name']), ' ') ?: 'A', 1, 1)) ?></span>
                            <?php endif; ?>
                            
                            <!-- Active Status Dot -->
                            <span style="position: absolute; bottom: 4px; right: 4px; width: 14px; height: 14px; background: #10B981; border: 2.5px solid #fff; border-radius: 50%; z-index: 3;"></span>
                        </div>
                    </div>

                    <!-- Header Details: Name, Email, Verified Badge -->
                    <div>
                        <!-- VIEW MODE: Name display -->
                        <div class="view-mode-item">
                            <h2 style="font-size: clamp(1.5rem, 3vw, 1.85rem); font-weight: 800; color: var(--ink); margin: 0 0 4px 0; line-height: 1.2;">
                                <?= e($user['full_name']) ?>
                            </h2>
                        </div>

                        <!-- EDIT MODE: Name Input -->
                        <div class="edit-mode-item" style="display: none; margin-bottom: 8px;">
                            <label for="full_name" style="display: block; font-size: 0.82rem; font-weight: 700; color: var(--ink); margin-bottom: 4px;">
                                Full Name <span style="color: #EF4444;">*</span>
                            </label>
                            <input 
                                type="text" 
                                id="full_name" 
                                name="full_name" 
                                value="<?= e($full_name) ?>" 
                                required
                                style="font-size: 1.15rem; font-weight: 700; color: var(--ink); padding: 8px 14px; border: 1.5px solid var(--gold); border-radius: 8px; width: 100%; max-width: 340px; background: #FFFDF9;"
                            >
                        </div>

                        <!-- Email (Protected & Read-Only in both modes) -->
                        <div style="display: flex; align-items: center; gap: 8px; color: var(--muted-dark); font-size: 0.92rem; margin-bottom: 8px;">
                            <span>✉️ <?= e($user['email']) ?></span>
                            <span title="University email is locked and protected" style="font-size: 0.78rem; color: #64748B; cursor: help; background: #F1F5F9; padding: 2px 6px; border-radius: 6px;">🔒 Protected</span>
                        </div>

                        <!-- Verified Student Badge -->
                        <div>
                            <span class="status-badge status-in-progress" style="font-size: 0.78rem; padding: 4px 10px;">
                                <span class="pulse-dot"></span> Verified Student
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Header Action Buttons -->
                <div>
                    <!-- VIEW MODE: "Edit Profile" Button -->
                    <div class="view-mode-item">
                        <button 
                            type="button" 
                            id="btn-enter-edit" 
                            class="ct-pill ct-pill--gold" 
                            style="font-size: 0.92rem; font-weight: 800; border: none; cursor: pointer; padding: 10px 22px; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 14px rgba(230,194,122,0.35);"
                        >
                            <span>✏️</span> Edit Profile
                        </button>
                    </div>

                    <!-- EDIT MODE: Quick Header Save & Cancel Controls -->
                    <div class="edit-mode-item" style="display: none;">
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <button 
                                type="submit" 
                                class="ct-pill ct-pill--gold" 
                                style="font-size: 0.88rem; font-weight: 800; border: none; cursor: pointer; padding: 10px 20px; box-shadow: 0 4px 12px rgba(230,194,122,0.35);"
                            >
                                💾 Save Changes
                            </button>
                            <button 
                                type="button" 
                                class="btn-cancel-edit ct-pill ct-pill--dark ct-pill--sm" 
                                style="cursor: pointer; padding: 10px 16px;"
                            >
                                Cancel
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- EDIT MODE ONLY: Profile Picture Upload Box -->
            <div class="edit-mode-item" style="display: none; background: #FAF9F6; border: 1.5px dashed rgba(230,194,122,0.6); border-radius: 12px; padding: 16px 20px; margin-top: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
                    <div>
                        <label for="profile_image" style="display: block; font-size: 0.86rem; font-weight: 700; color: var(--ink); margin-bottom: 4px;">
                            Upload Profile Picture
                        </label>
                        <input 
                            type="file" 
                            id="profile_image" 
                            name="profile_image" 
                            accept="image/jpeg,image/png,image/webp"
                            style="font-size: 0.85rem; color: var(--muted-dark);"
                        >
                        <div style="font-size: 0.78rem; color: var(--muted-dark); margin-top: 4px;">
                            JPG, PNG, or WEBP (Max 2MB). Replaces your avatar photo immediately.
                        </div>
                    </div>
                    <?php if (!empty($profile_image)): ?>
                        <div>
                            <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.82rem; color: #EF4444; font-weight: 700; cursor: pointer; background: #FEE2E2; padding: 6px 12px; border-radius: 8px;">
                                <input type="checkbox" name="remove_picture" value="1">
                                🗑️ Remove Current Picture
                            </label>
                        </div>
                    <?php endif; ?>
                </div>
            </div>


            <!-- ========================================================
                 B. ACADEMIC INFORMATION
                 ======================================================== -->
            <div style="padding: 28px 0; border-bottom: 1.5px solid var(--line);">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px;">
                    <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--ink); margin: 0; display: flex; align-items: center; gap: 8px;">
                        <span>🎓</span> Academic Information
                    </h3>
                    <span style="font-size: 0.75rem; color: #64748B; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;">Institutional Record</span>
                </div>

                <!-- VIEW MODE: Clean Grid of Credential Cards -->
                <div class="view-mode-item">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px;">
                        
                        <!-- University -->
                        <div style="background: #F8FAFC; border: 1px solid var(--line); border-radius: 12px; padding: 14px 16px;">
                            <div style="font-size: 0.75rem; font-weight: 700; color: var(--muted-dark); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 4px;">
                                University Name
                            </div>
                            <div style="font-size: 0.95rem; font-weight: 700; color: var(--ink);">
                                <?= !empty($profile['university_name']) ? e($profile['university_name']) : 'Ahsanullah University of Science and Technology' ?>
                            </div>
                        </div>

                        <!-- Department -->
                        <div style="background: #F8FAFC; border: 1px solid var(--line); border-radius: 12px; padding: 14px 16px;">
                            <div style="font-size: 0.75rem; font-weight: 700; color: var(--muted-dark); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 4px;">
                                Academic Department
                            </div>
                            <div style="font-size: 0.95rem; font-weight: 700; color: var(--ink);">
                                <?= !empty($profile['department']) ? e($profile['department']) : '<span style="color: #94A3B8; font-weight: 400; font-style: italic;">Not specified</span>' ?>
                            </div>
                        </div>

                        <!-- Academic Level -->
                        <div style="background: #F8FAFC; border: 1px solid var(--line); border-radius: 12px; padding: 14px 16px;">
                            <div style="font-size: 0.75rem; font-weight: 700; color: var(--muted-dark); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 4px;">
                                Academic Level
                            </div>
                            <div style="font-size: 0.95rem; font-weight: 700; color: var(--ink);">
                                <?= !empty($profile['academic_level']) ? e($profile['academic_level']) : 'Undergraduate' ?>
                            </div>
                        </div>

                        <!-- Student ID (Protected) -->
                        <div style="background: #F8FAFC; border: 1px solid var(--line); border-radius: 12px; padding: 14px 16px;">
                            <div style="font-size: 0.75rem; font-weight: 700; color: var(--muted-dark); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 4px; display: flex; align-items: center; justify-content: space-between;">
                                <span>Student ID</span>
                                <span style="font-size: 0.7rem; color: #64748B;">🔒 Official ID</span>
                            </div>
                            <div style="font-size: 0.95rem; font-weight: 800; color: var(--ink); font-family: monospace;">
                                <?= !empty($profile['student_id']) ? e($profile['student_id']) : '220104000' ?>
                            </div>
                        </div>

                        <!-- Year / Semester -->
                        <div style="background: #F8FAFC; border: 1px solid var(--line); border-radius: 12px; padding: 14px 16px;">
                            <div style="font-size: 0.75rem; font-weight: 700; color: var(--muted-dark); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 4px;">
                                Current Academic Year / Semester
                            </div>
                            <div style="font-size: 0.95rem; font-weight: 700; color: var(--ink);">
                                <?= !empty($profile['academic_year']) ? e($profile['academic_year']) : '3rd Year / 1st Semester' ?>
                            </div>
                        </div>

                        <!-- Member Since -->
                        <div style="background: #F8FAFC; border: 1px solid var(--line); border-radius: 12px; padding: 14px 16px;">
                            <div style="font-size: 0.75rem; font-weight: 700; color: var(--muted-dark); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 4px;">
                                Member Since
                            </div>
                            <div style="font-size: 0.95rem; font-weight: 700; color: var(--ink);">
                                <?= date('F d, Y', strtotime($user['created_at'])) ?>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- EDIT MODE: Inputs for Academic Information -->
                <div class="edit-mode-item" style="display: none;">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 18px;">
                        
                        <!-- University Name -->
                        <div>
                            <label for="university_name" style="display: block; font-size: 0.84rem; font-weight: 700; color: var(--ink); margin-bottom: 6px;">
                                University Name
                            </label>
                            <input 
                                type="text" 
                                id="university_name" 
                                name="university_name" 
                                value="<?= e($university_name) ?>"
                                placeholder="e.g. Ahsanullah University of Science and Technology"
                                style="width: 100%; padding: 10px 14px; border: 1.5px solid var(--line); border-radius: 10px; font-size: 0.92rem; color: var(--ink); background: #FAF9F6;"
                            >
                        </div>

                        <!-- Academic Department -->
                        <div>
                            <label for="department" style="display: block; font-size: 0.84rem; font-weight: 700; color: var(--ink); margin-bottom: 6px;">
                                Academic Department
                            </label>
                            <input 
                                type="text" 
                                id="department" 
                                name="department" 
                                value="<?= e($department) ?>"
                                placeholder="e.g. Computer Science & Engineering"
                                style="width: 100%; padding: 10px 14px; border: 1.5px solid var(--line); border-radius: 10px; font-size: 0.92rem; color: var(--ink); background: #FAF9F6;"
                            >
                        </div>

                        <!-- Academic Level -->
                        <div>
                            <label for="academic_level" style="display: block; font-size: 0.84rem; font-weight: 700; color: var(--ink); margin-bottom: 6px;">
                                Academic Level
                            </label>
                            <select 
                                id="academic_level" 
                                name="academic_level" 
                                style="width: 100%; padding: 10px 14px; border: 1.5px solid var(--line); border-radius: 10px; font-size: 0.92rem; color: var(--ink); background: #FAF9F6;"
                            >
                                <?php
                                $academic_levels = [
                                    'Diploma',
                                    'Undergraduate',
                                    "Postgraduate (Master's)",
                                    'Doctoral (PhD)',
                                    'Postdoctoral'
                                ];
                                $current_level = !empty($academic_level) ? $academic_level : 'Undergraduate';
                                foreach ($academic_levels as $lvl):
                                ?>
                                    <option value="<?= e($lvl) ?>" <?= ($current_level === $lvl) ? 'selected' : '' ?>>
                                        <?= e($lvl) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Student ID (Protected & Read-Only) -->
                        <div>
                            <label for="student_id" style="display: block; font-size: 0.84rem; font-weight: 700; color: var(--ink); margin-bottom: 6px; display: flex; justify-content: space-between;">
                                <span>Student ID</span>
                                <span style="font-size: 0.75rem; color: #64748B;">🔒 Protected Credential</span>
                            </label>
                            <input 
                                type="text" 
                                id="student_id" 
                                name="student_id" 
                                value="<?= e($student_id) ?>"
                                <?= !empty($profile['student_id']) ? 'readonly style="width: 100%; padding: 10px 14px; border: 1.5px solid var(--line); border-radius: 10px; font-size: 0.92rem; color: var(--muted-dark); background: #F1F5F9; cursor: not-allowed;"' : 'style="width: 100%; padding: 10px 14px; border: 1.5px solid var(--line); border-radius: 10px; font-size: 0.92rem; color: var(--ink); background: #FAF9F6;"' ?>
                            >
                            <div style="font-size: 0.74rem; color: var(--muted-dark); margin-top: 4px;">
                                Student ID is locked against unauthorized editing.
                            </div>
                        </div>

                        <!-- Academic Year / Semester -->
                        <div>
                            <label for="academic_year" style="display: block; font-size: 0.84rem; font-weight: 700; color: var(--ink); margin-bottom: 6px;">
                                Current Academic Year / Semester
                            </label>
                            <input 
                                type="text" 
                                id="academic_year" 
                                name="academic_year" 
                                value="<?= e($academic_year) ?>"
                                placeholder="e.g. 3rd Year / 1st Semester"
                                style="width: 100%; padding: 10px 14px; border: 1.5px solid var(--line); border-radius: 10px; font-size: 0.92rem; color: var(--ink); background: #FAF9F6;"
                            >
                        </div>

                    </div>
                </div>
            </div>


            <!-- ========================================================
                 C. ABOUT ME
                 ======================================================== -->
            <div style="padding: 28px 0; border-bottom: 1.5px solid var(--line);">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px;">
                    <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--ink); margin: 0; display: flex; align-items: center; gap: 8px;">
                        <span>📝</span> About Me
                    </h3>
                </div>

                <!-- VIEW MODE: Text presentation -->
                <div class="view-mode-item">
                    <div style="background: #FAF9F6; border-radius: 12px; padding: 18px 20px; border: 1px solid var(--line);">
                        <?php if (!empty($profile['bio'])): ?>
                            <p style="color: var(--ink); font-size: 0.93rem; line-height: 1.7; margin: 0; white-space: pre-line;">
                                <?= e($profile['bio']) ?>
                            </p>
                        <?php else: ?>
                            <p style="color: #94A3B8; font-size: 0.9rem; font-style: italic; margin: 0;">
                                No introduction provided yet. Click "Edit Profile" above to introduce yourself to peers and project collaborators.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- EDIT MODE: Textarea -->
                <div class="edit-mode-item" style="display: none;">
                    <textarea 
                        id="bio" 
                        name="bio" 
                        rows="4" 
                        placeholder="Write a short introduction about your academic focus, background, and goals..."
                        style="width: 100%; padding: 12px 14px; border: 1.5px solid var(--line); border-radius: 10px; font-size: 0.92rem; color: var(--ink); background: #FAF9F6; font-family: inherit; line-height: 1.6;"
                    ><?= e($bio) ?></textarea>
                    <div style="font-size: 0.76rem; color: var(--muted-dark); margin-top: 4px;">
                        Keep it brief and professional (max 1000 characters).
                    </div>
                </div>
            </div>


            <!-- ========================================================
                 D. SKILLS & COMPETENCIES
                 ======================================================== -->
            <div style="padding: 28px 0; border-bottom: 1.5px solid var(--line);">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px;">
                    <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--ink); margin: 0; display: flex; align-items: center; gap: 8px;">
                        <span>💡</span> Skills &amp; Competencies
                    </h3>
                    <span id="skills-count-badge" class="ct-tag" style="font-size: 0.72rem; padding: 2px 8px;">
                        <?= count($student_skills) ?> VERIFIED
                    </span>
                </div>

                <!-- VIEW MODE: Badges/chips -->
                <div class="view-mode-item">
                    <?php if (empty($student_skills)): ?>
                        <p style="color: #94A3B8; font-size: 0.9rem; font-style: italic; margin: 0;">
                            No skills added yet. Click "Edit Profile" to list your competencies (e.g. HTML, CSS, PHP, MySQL, Java, Teamwork).
                        </p>
                    <?php else: ?>
                        <div style="display: flex; flex-wrap: wrap; gap: 9px;">
                            <?php foreach ($student_skills as $sk): ?>
                                <span class="ct-tag" style="background: rgba(230,194,122,0.18); color: #9A7525; border: 1.5px solid rgba(230,194,122,0.45); font-size: 0.85rem; font-weight: 700; padding: 6px 14px; border-radius: 999px;">
                                    <?= e($sk) ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- EDIT MODE: Dynamic Interactive Tag Manager -->
                <div class="edit-mode-item" style="display: none;">
                    <div style="background: #FAF9F6; border: 1.5px solid var(--line); border-radius: 12px; padding: 18px;">
                        <!-- Interactive Badges Container -->
                        <div id="skills-badge-list" style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; min-height: 36px;">
                            <!-- Populated dynamically via JS -->
                        </div>

                        <!-- Skill Input Bar -->
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <input 
                                type="text" 
                                id="skill_input" 
                                placeholder="Type a skill (e.g. HTML, CSS, PHP, MySQL, Java, Communication) and press Enter" 
                                style="flex: 1; padding: 10px 14px; border: 1.5px solid var(--line); border-radius: 8px; font-size: 0.92rem; color: var(--ink); background: #fff;"
                            >
                            <button 
                                type="button" 
                                id="btn_add_skill" 
                                class="ct-pill ct-pill--gold ct-pill--sm" 
                                style="font-weight: 700; border: none; cursor: pointer; white-space: nowrap; height: 42px; padding: 0 18px;"
                            >
                                + Add Skill
                            </button>
                        </div>
                        <div style="font-size: 0.76rem; color: var(--muted-dark); margin-top: 8px;">
                            Click the "×" on any skill badge to remove it. You can add up to 30 academic and technical skills.
                        </div>
                        <input type="hidden" name="skills_csv" id="skills_csv" value="<?= e($current_skills_csv) ?>">
                    </div>
                </div>
            </div>


            <!-- ========================================================
                 E. CAMPUS ACTIVITY (Preserved Statistics)
                 ======================================================== -->
            <div style="padding-top: 28px;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
                    <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--ink); margin: 0; display: flex; align-items: center; gap: 8px;">
                        <span>📊</span> Campus Activity
                    </h3>
                    <span style="font-size: 0.75rem; color: #64748B; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;">Marketplace Engagements</span>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 18px;">
                    
                    <!-- Tasks Posted Tile -->
                    <div style="background: #FAF8F4; border: 1.5px solid rgba(230,194,122,0.3); border-radius: 14px; padding: 18px 22px; display: flex; align-items: center; justify-content: space-between;">
                        <div>
                            <div style="font-size: 0.8rem; font-weight: 700; color: var(--muted-dark); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 4px;">
                                Tasks Posted
                            </div>
                            <div style="font-size: 0.78rem; color: #64748B;">Client engagements</div>
                        </div>
                        <div style="font-size: 1.75rem; font-weight: 800; color: var(--ink);">
                            <?= $posted_tasks_count ?>
                        </div>
                    </div>

                    <!-- Proposals Submitted Tile -->
                    <div style="background: #FAF8F4; border: 1.5px solid rgba(230,194,122,0.3); border-radius: 14px; padding: 18px 22px; display: flex; align-items: center; justify-content: space-between;">
                        <div>
                            <div style="font-size: 0.8rem; font-weight: 700; color: var(--muted-dark); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 4px;">
                                Proposals Submitted
                            </div>
                            <div style="font-size: 0.78rem; color: #64748B;">Freelance proposals</div>
                        </div>
                        <div style="font-size: 1.75rem; font-weight: 800; color: var(--gold-text);">
                            <?= $submitted_apps_count ?>
                        </div>
                    </div>

                </div>
            </div>

            <!-- ========================================================
                 BOTTOM ACTION BAR (Edit Mode Only)
                 ======================================================== -->
            <div class="edit-mode-item" style="display: none; margin-top: 32px; padding-top: 24px; border-top: 1.5px solid var(--line);">
                <div style="display: flex; gap: 14px; align-items: center; flex-wrap: wrap;">
                    <button 
                        type="submit" 
                        class="ct-pill ct-pill--gold" 
                        style="padding: 13px 36px; font-size: 0.98rem; font-weight: 800; border: none; cursor: pointer; box-shadow: 0 4px 16px rgba(230,194,122,0.35);"
                    >
                        💾 Save Changes
                    </button>
                    <button 
                        type="button" 
                        class="btn-cancel-edit ct-pill ct-pill--dark ct-pill--sm" 
                        style="padding: 13px 26px; cursor: pointer; font-size: 0.92rem;"
                    >
                        Cancel
                    </button>
                </div>
            </div>

        </form>
    </div>
</div>

<!-- INLINE EDITING & SKILLS MANAGEMENT JAVASCRIPT -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    var form = document.getElementById('profile-form');
    var btnEnterEdit = document.getElementById('btn-enter-edit');
    var cancelButtons = document.querySelectorAll('.btn-cancel-edit');
    var viewItems = document.querySelectorAll('.view-mode-item');
    var editItems = document.querySelectorAll('.edit-mode-item');
    
    var skillInput = document.getElementById('skill_input');
    var btnAddSkill = document.getElementById('btn_add_skill');
    var skillsContainer = document.getElementById('skills-badge-list');
    var skillsCsvInput = document.getElementById('skills_csv');

    // Keep initial form values for clean reset on Cancel
    var initialSkills = [];
    if (skillsCsvInput && skillsCsvInput.value.trim() !== '') {
        initialSkills = skillsCsvInput.value.split(',').map(function(s) { 
            return s.trim(); 
        }).filter(function(s) { 
            return s.length > 0; 
        });
    }
    var workingSkills = initialSkills.slice();

    function setMode(isEdit) {
        viewItems.forEach(function(el) {
            el.style.display = isEdit ? 'none' : '';
        });
        editItems.forEach(function(el) {
            el.style.display = isEdit ? '' : 'none';
        });
    }

    if (btnEnterEdit) {
        btnEnterEdit.addEventListener('click', function(e) {
            e.preventDefault();
            setMode(true);
            var fullNameInput = document.getElementById('full_name');
            if (fullNameInput) {
                fullNameInput.focus();
            }
        });
    }

    cancelButtons.forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            // Restore initial form data without page reload
            if (form) {
                form.reset();
            }
            workingSkills = initialSkills.slice();
            renderSkillBadges();
            setMode(false);
        });
    });

    // Render interactive skill badges with delete buttons
    function renderSkillBadges() {
        if (!skillsContainer) return;
        skillsContainer.innerHTML = '';
        if (workingSkills.length === 0) {
            skillsContainer.innerHTML = '<span style="color: #94A3B8; font-size: 0.86rem; font-style: italic;">No skills listed. Type a skill below to add.</span>';
        } else {
            workingSkills.forEach(function(skill, idx) {
                var badge = document.createElement('span');
                badge.className = 'ct-tag';
                badge.style.cssText = 'background: rgba(230,194,122,0.18); color: #9A7525; border: 1px solid rgba(230,194,122,0.45); font-size: 0.82rem; font-weight: 700; padding: 4px 10px; border-radius: 999px; display: inline-flex; align-items: center; gap: 6px;';
                
                var label = document.createElement('span');
                label.textContent = skill;
                badge.appendChild(label);

                var remBtn = document.createElement('button');
                remBtn.type = 'button';
                remBtn.setAttribute('data-idx', idx);
                remBtn.innerHTML = '&times;';
                remBtn.title = 'Remove skill';
                remBtn.style.cssText = 'background: none; border: none; color: #EF4444; font-weight: 800; cursor: pointer; padding: 0 2px; font-size: 1.1rem; line-height: 1;';
                badge.appendChild(remBtn);

                skillsContainer.appendChild(badge);
            });
        }
        if (skillsCsvInput) {
            skillsCsvInput.value = workingSkills.join(', ');
        }
    }

    function addSkill(name) {
        name = name.trim();
        if (name === '') return;
        var exists = workingSkills.some(function(s) {
            return s.toLowerCase() === name.toLowerCase();
        });
        if (!exists) {
            workingSkills.push(name);
            renderSkillBadges();
        }
        if (skillInput) {
            skillInput.value = '';
            skillInput.focus();
        }
    }

    if (btnAddSkill && skillInput) {
        btnAddSkill.addEventListener('click', function(e) {
            e.preventDefault();
            addSkill(skillInput.value);
        });

        skillInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                addSkill(skillInput.value);
            }
        });
    }

    if (skillsContainer) {
        skillsContainer.addEventListener('click', function(e) {
            if (e.target && e.target.tagName.toLowerCase() === 'button') {
                e.preventDefault();
                var idx = parseInt(e.target.getAttribute('data-idx'), 10);
                if (!isNaN(idx)) {
                    workingSkills.splice(idx, 1);
                    renderSkillBadges();
                }
            }
        });
    }

    // Initial setup
    renderSkillBadges();

    // If page had submission errors, open in Edit mode immediately
    <?php if (!empty($errors)): ?>
        setMode(true);
    <?php endif; ?>
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>

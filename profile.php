<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: /keysprint/auth/login.php");
    exit;
}

require_once dirname(__FILE__) . '/includes/db.php';

$user_id = $_SESSION['user_id'];
$success_msg = '';
$errors = [];

// CSRF token safety
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch current user details
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    if (!$user) {
        header("Location: /keysprint/auth/logout.php");
        exit;
    }
} catch (PDOException $e) {
    $errors[] = "Failed to fetch profile: " . $e->getMessage();
}

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF verification
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = "CSRF verification failed. Form submission rejected.";
    } else {
        $action = $_POST['action'] ?? '';
        
        // 1. Update Display Name / Profile Details
        if ($action === 'update_profile') {
            $new_username = trim($_POST['username'] ?? '');
            
            if (empty($new_username)) {
                $errors[] = "Username cannot be empty.";
            } elseif (strlen($new_username) < 3 || strlen($new_username) > 30) {
                $errors[] = "Username must be between 3 and 30 characters.";
            } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $new_username)) {
                $errors[] = "Username can only contain alphanumeric characters and underscores.";
            }
            
            if (empty($errors)) {
                try {
                    // Check if username is taken by another user
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
                    $stmt->execute([$new_username, $user_id]);
                    if ($stmt->rowCount() > 0) {
                        $errors[] = "Username is already taken.";
                    } else {
                        // Update
                        $stmt_upd = $pdo->prepare("UPDATE users SET username = ? WHERE id = ?");
                        $stmt_upd->execute([$new_username, $user_id]);
                        $_SESSION['username'] = $new_username;
                        $user['username'] = $new_username; // Update local array for rendering
                        $success_msg = "Username updated successfully.";
                    }
                } catch (PDOException $e) {
                    $errors[] = "Database update failed: " . $e->getMessage();
                }
            }
        }
        
        // 2. Change Password
        elseif ($action === 'change_password') {
            $old_password = $_POST['old_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_new_password = $_POST['confirm_new_password'] ?? '';
            
            if (empty($old_password) || empty($new_password) || empty($confirm_new_password)) {
                $errors[] = "All password fields are required.";
            } elseif (!password_verify($old_password, $user['password'])) {
                $errors[] = "Incorrect current password.";
            } elseif (strlen($new_password) < 6) {
                $errors[] = "New password must be at least 6 characters.";
            } elseif ($new_password !== $confirm_new_password) {
                $errors[] = "New passwords do not match.";
            }
            
            if (empty($errors)) {
                try {
                    $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt_pw = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt_pw->execute([$new_hashed, $user_id]);
                    $user['password'] = $new_hashed; // Update local array
                    $success_msg = "Password changed successfully.";
                } catch (PDOException $e) {
                    $errors[] = "Failed to update password: " . $e->getMessage();
                }
            }
        }
        
        // 3. Upload Profile Picture
        elseif ($action === 'upload_avatar') {
            if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['avatar']['tmp_name'];
                $file_name = $_FILES['avatar']['name'];
                $file_size = $_FILES['avatar']['size'];
                
                $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                
                if (!in_array($file_ext, $allowed_exts)) {
                    $errors[] = "Invalid file type. Allowed formats: JPG, JPEG, PNG, GIF, WEBP.";
                } elseif ($file_size > 2 * 1024 * 1024) { // 2MB
                    $errors[] = "File is too large. Maximum size is 2MB.";
                } else {
                    // Generate unique filename
                    $new_filename = 'assets/images/profiles/avatar_' . $user_id . '_' . time() . '.' . $file_ext;
                    $upload_dest = dirname(__FILE__) . '/' . $new_filename;
                    
                    if (move_uploaded_file($file_tmp, $upload_dest)) {
                        try {
                            // Delete old image if exists
                            if (!empty($user['profile_picture'])) {
                                $old_path = dirname(__FILE__) . '/' . $user['profile_picture'];
                                if (file_exists($old_path)) {
                                    unlink($old_path);
                                }
                            }
                            
                            // Save to database
                            $stmt_pic = $pdo->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
                            $stmt_pic->execute([$new_filename, $user_id]);
                            
                            $user['profile_picture'] = $new_filename; // Update local array
                            $success_msg = "Profile picture updated successfully.";
                        } catch (PDOException $e) {
                            $errors[] = "Failed to update avatar in database: " . $e->getMessage();
                        }
                    } else {
                        $errors[] = "Failed to move uploaded file.";
                    }
                }
            } else {
                $errors[] = "No file selected or upload error occurred.";
            }
        }
    }
}
?>

<?php require_once dirname(__FILE__) . '/includes/header.php'; ?>

<div class="row justify-content-center py-4">
    <div class="col-md-8 col-lg-6">
        <div class="card-custom">
            <h2 class="text-center mb-4 text-accent"><i class="bi bi-person-gear"></i> profile settings</h2>
            
            <?php if (!empty($success_msg)): ?>
                <div class="alert alert-success border-0 bg-transparent text-accent p-0 mb-4 text-center" role="alert">
                    <i class="bi bi-check-circle-fill me-1"></i> <?php echo htmlspecialchars($success_msg); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger border-0 bg-transparent text-error p-0 mb-4" role="alert">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?php echo htmlspecialchars($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <!-- Profile Photo Section -->
            <div class="text-center mb-5 border-bottom border-secondary border-opacity-10 pb-4">
                <div class="profile-picture-container">
                    <?php if (!empty($user['profile_picture']) && file_exists(dirname(__FILE__) . '/' . $user['profile_picture'])): ?>
                        <img src="/keysprint/<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Profile Picture">
                    <?php else: ?>
                        <i class="bi bi-person-fill"></i>
                    <?php endif; ?>
                </div>
                
                <form action="" method="POST" enctype="multipart/form-data" class="d-inline-block">
                    <input type="hidden" name="action" value="upload_avatar">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    
                    <div class="mb-3">
                        <label for="avatar" class="btn btn-custom px-3 py-2 cursor-pointer">
                            <i class="bi bi-upload me-1"></i> Choose Picture
                        </label>
                        <input type="file" id="avatar" name="avatar" class="d-none" onchange="this.form.submit()" accept="image/*">
                    </div>
                    <span class="text-sub fs-8 d-block">Max 2MB. JPG, PNG, WEBP, or GIF.</span>
                </form>
            </div>
            
            <!-- Update Username Section -->
            <div class="mb-5 border-bottom border-secondary border-opacity-10 pb-4">
                <h4 class="fs-5 mb-3 text-accent"><i class="bi bi-info-circle-fill me-1"></i> edit details</h4>
                <form action="" method="POST">
                    <input type="hidden" name="action" value="update_profile">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    
                    <div class="mb-3">
                        <label class="form-label text-sub">email (cannot be changed)</label>
                        <input type="email" class="form-control form-control-custom text-sub border-dashed" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                    </div>
                    
                    <div class="mb-3">
                        <label for="username" class="form-label text-sub">username</label>
                        <input type="text" class="form-control form-control-custom" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                    </div>
                    
                    <button type="submit" class="btn btn-custom-accent">save username</button>
                </form>
            </div>
            
            <!-- Change Password Section -->
            <div>
                <h4 class="fs-5 mb-3 text-accent"><i class="bi bi-shield-lock-fill me-1"></i> change password</h4>
                <form action="" method="POST">
                    <input type="hidden" name="action" value="change_password">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    
                    <div class="mb-3">
                        <label for="old_password" class="form-label text-sub">current password</label>
                        <input type="password" class="form-control form-control-custom" id="old_password" name="old_password" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="new_password" class="form-label text-sub">new password (min 6 chars)</label>
                        <input type="password" class="form-control form-control-custom" id="new_password" name="new_password" required>
                    </div>
                    
                    <div class="mb-4">
                        <label for="confirm_new_password" class="form-label text-sub">confirm new password</label>
                        <input type="password" class="form-control form-control-custom" id="confirm_new_password" name="confirm_new_password" required>
                    </div>
                    
                    <button type="submit" class="btn btn-custom-accent">update password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__FILE__) . '/includes/footer.php'; ?>

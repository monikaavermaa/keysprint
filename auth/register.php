<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: /keysprint/typing.php");
    exit;
}

require_once dirname(dirname(__FILE__)) . '/includes/db.php';

$errors = [];
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validations
    if (empty($username)) {
        $errors[] = "Username is required.";
    } elseif (strlen($username) < 3 || strlen($username) > 30) {
        $errors[] = "Username must be between 3 and 30 characters.";
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = "Username can only contain alphanumeric characters and underscores.";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }
    
    // Check if user exists
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->rowCount() > 0) {
                $errors[] = "Username or Email already registered.";
            }
        } catch (PDOException $e) {
            $errors[] = "Database check failed: " . $e->getMessage();
        }
    }
    
    // Register
    if (empty($errors)) {
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $stmt->execute([$username, $email, $hashed_password]);
            
            // Auto login
            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['username'] = $username;
            
            header("Location: /keysprint/typing.php");
            exit;
        } catch (PDOException $e) {
            $errors[] = "Registration failed: " . $e->getMessage();
        }
    }
}
?>

<?php require_once dirname(dirname(__FILE__)) . '/includes/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card-custom">
            <h2 class="text-center mb-4 text-accent"><i class="bi bi-person-plus-fill"></i> register</h2>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger border-0 bg-transparent text-error p-0 mb-4" role="alert">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <form action="" method="POST" autocomplete="off">
                <div class="mb-3">
                    <label for="username" class="form-label text-sub">username</label>
                    <input type="text" class="form-control form-control-custom" id="username" name="username" value="<?php echo htmlspecialchars($username); ?>" required>
                </div>
                
                <div class="mb-3">
                    <label for="email" class="form-label text-sub">email</label>
                    <input type="email" class="form-control form-control-custom" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label text-sub">password</label>
                    <input type="password" class="form-control form-control-custom" id="password" name="password" required>
                </div>
                
                <div class="mb-4">
                    <label for="confirm_password" class="form-label text-sub">confirm password</label>
                    <input type="password" class="form-control form-control-custom" id="confirm_password" name="confirm_password" required>
                </div>
                
                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-custom-accent py-2">create account</button>
                </div>
                
                <p class="text-center text-sub fs-7 mb-0">
                    already have an account? <a href="/keysprint/auth/login.php" class="text-accent">login</a>
                </p>
            </form>
        </div>
    </div>
</div>

<?php require_once dirname(dirname(__FILE__)) . '/includes/footer.php'; ?>

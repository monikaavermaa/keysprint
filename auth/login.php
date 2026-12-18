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
$login_input = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_input = trim($_POST['login_input'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($login_input)) {
        $errors[] = "Username or Email is required.";
    }
    if (empty($password)) {
        $errors[] = "Password is required.";
    }
    
    if (empty($errors)) {
        try {
            // Find user by username OR email
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$login_input, $login_input]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                
                header("Location: /keysprint/typing.php");
                exit;
            } else {
                $errors[] = "Invalid username/email or password.";
            }
        } catch (PDOException $e) {
            $errors[] = "Login query failed: " . $e->getMessage();
        }
    }
}
?>

<?php require_once dirname(dirname(__FILE__)) . '/includes/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card-custom">
            <h2 class="text-center mb-4 text-accent"><i class="bi bi-box-arrow-in-right"></i> login</h2>
            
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
                    <label for="login_input" class="form-label text-sub">username or email</label>
                    <input type="text" class="form-control form-control-custom" id="login_input" name="login_input" value="<?php echo htmlspecialchars($login_input); ?>" required>
                </div>
                
                <div class="mb-4">
                    <label for="password" class="form-label text-sub">password</label>
                    <input type="password" class="form-control form-control-custom" id="password" name="password" required>
                </div>
                
                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-custom-accent py-2">sign in</button>
                </div>
                
                <p class="text-center text-sub fs-7 mb-0">
                    don't have an account yet? <a href="/keysprint/auth/register.php" class="text-accent">register</a>
                </p>
            </form>
        </div>
    </div>
</div>

<?php require_once dirname(dirname(__FILE__)) . '/includes/footer.php'; ?>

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
$message = '';
$error = '';

// Generate CSRF token if not present
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle Record Deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    // Validate CSRF token
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = "CSRF verification failed. Please try again.";
    } else {
        $result_id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if ($result_id > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM typing_results WHERE id = ? AND user_id = ?");
                $stmt->execute([$result_id, $user_id]);
                if ($stmt->rowCount() > 0) {
                    $message = "Record deleted successfully.";
                } else {
                    $error = "Record not found or access denied.";
                }
            } catch (PDOException $e) {
                $error = "Failed to delete record: " . $e->getMessage();
            }
        }
    }
}

// Fetch user results
$results = [];
$avg_wpm = 0;
$avg_acc = 0;
$high_wpm = 0;
$total_tests = 0;

try {
    // Detailed list
    $stmt = $pdo->prepare("SELECT * FROM typing_results WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $results = $stmt->fetchAll();
    $total_tests = count($results);
    
    // Aggregates
    if ($total_tests > 0) {
        $stmt_agg = $pdo->prepare("
            SELECT 
                AVG(wpm) as avg_wpm, 
                AVG(accuracy) as avg_acc, 
                MAX(wpm) as high_wpm 
            FROM typing_results 
            WHERE user_id = ?
        ");
        $stmt_agg->execute([$user_id]);
        $aggs = $stmt_agg->fetch();
        
        $avg_wpm = round($aggs['avg_wpm']);
        $avg_acc = round($aggs['avg_acc'], 1);
        $high_wpm = $aggs['high_wpm'];
    }
} catch (PDOException $e) {
    $error = "Failed to load history: " . $e->getMessage();
}
?>

<?php require_once dirname(__FILE__) . '/includes/header.php'; ?>

<div class="row justify-content-center py-4">
    <div class="col-lg-10">
        <div class="card-custom">
            <h2 class="text-center mb-5 text-accent">typing history</h2>
            
            <?php if (!empty($message)): ?>
                <div class="alert alert-success border-0 bg-transparent text-accent p-0 mb-4 text-center" role="alert">
                    <i class="bi bi-check-circle-fill me-1"></i> <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger border-0 bg-transparent text-error p-0 mb-4 text-center" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Aggregates Dashboard -->
            <?php if ($total_tests > 0): ?>
                <div class="row g-3 justify-content-center mb-5 text-center">
                    <div class="col-6 col-sm-3">
                        <div class="border border-1 border-secondary border-opacity-10 rounded p-3">
                            <span class="text-sub fs-7 d-block mb-1">tests completed</span>
                            <span class="fw-bold fs-4 text-accent"><?php echo $total_tests; ?></span>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="border border-1 border-secondary border-opacity-10 rounded p-3">
                            <span class="text-sub fs-7 d-block mb-1">average speed</span>
                            <span class="fw-bold fs-4 text-accent"><?php echo $avg_wpm; ?> <span class="fs-7 text-sub fw-normal">WPM</span></span>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="border border-1 border-secondary border-opacity-10 rounded p-3">
                            <span class="text-sub fs-7 d-block mb-1">average accuracy</span>
                            <span class="fw-bold fs-4 text-accent"><?php echo $avg_acc; ?>%</span>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="border border-1 border-secondary border-opacity-10 rounded p-3">
                            <span class="text-sub fs-7 d-block mb-1">all-time high</span>
                            <span class="fw-bold fs-4 text-accent"><?php echo $high_wpm; ?> <span class="fs-7 text-sub fw-normal">WPM</span></span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- History Table -->
            <?php if ($total_tests === 0): ?>
                <div class="text-center py-5">
                    <i class="bi bi-keyboard text-sub fs-1 mb-3 d-block"></i>
                    <p class="text-sub fs-5 mb-4">No typing records found. Complete a typing test to see your history!</p>
                    <a href="/keysprint/typing.php" class="btn btn-custom-accent">
                        <i class="bi bi-keyboard-fill me-1"></i> Start Typing
                    </a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-custom">
                        <thead>
                            <tr>
                                <th scope="col">date</th>
                                <th scope="col" class="text-center">wpm</th>
                                <th scope="col" class="text-center">accuracy</th>
                                <th scope="col" class="text-center">duration</th>
                                <th scope="col" class="text-center">mode</th>
                                <th scope="col" class="text-end">action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $row): ?>
                                <tr>
                                    <td>
                                        <a href="/keysprint/results.php?id=<?php echo $row['id']; ?>" class="text-decoration-none text-accent" title="View details">
                                            <?php echo date('M d, Y - H:i', strtotime($row['created_at'])); ?>
                                        </a>
                                    </td>
                                    <td class="text-center fw-bold text-accent"><?php echo $row['wpm']; ?></td>
                                    <td class="text-center"><?php echo $row['accuracy']; ?>%</td>
                                    <td class="text-center"><?php echo $row['duration']; ?>s</td>
                                    <td class="text-center text-sub text-capitalize"><?php echo str_replace('_', ' ', $row['mode']); ?></td>
                                    <td class="text-end">
                                        <form action="" method="POST" onsubmit="return confirm('Are you sure you want to delete this result?');" class="d-inline">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                            <button type="submit" class="btn btn-link text-sub hover-text-error p-0 border-0" title="Delete record">
                                                <i class="bi bi-trash3-fill"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once dirname(__FILE__) . '/includes/footer.php'; ?>

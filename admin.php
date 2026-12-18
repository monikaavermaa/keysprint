<?php
require_once dirname(__FILE__) . '/includes/header.php';

// Redirect if not logged in or not admin
if (!$is_logged_in || !isset($current_user['is_admin']) || intval($current_user['is_admin']) !== 1) {
    header("Location: /keysprint/typing.php");
    exit;
}

// CSRF token generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$message_type = 'success';

// Handle POST actions (Add/Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF validation failed.");
    }

    $action = isset($_POST['action']) ? trim($_POST['action']) : '';

    if ($action === 'add_quote') {
        $text = isset($_POST['text']) ? trim($_POST['text']) : '';
        $length_type = isset($_POST['length_type']) ? trim($_POST['length_type']) : 'medium';
        $source = isset($_POST['source']) ? trim($_POST['source']) : 'Unknown';

        if (empty($text)) {
            $message = 'Quote text cannot be empty.';
            $message_type = 'danger';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO quotes (text, length_type, source) VALUES (?, ?, ?)");
                $stmt->execute([$text, $length_type, $source]);
                $message = 'Quote added successfully!';
                $message_type = 'success';
            } catch (PDOException $e) {
                $message = 'Database error: ' . $e->getMessage();
                $message_type = 'danger';
            }
        }
    } elseif ($action === 'add_snippet') {
        $language = isset($_POST['language']) ? trim($_POST['language']) : 'javascript';
        $code = isset($_POST['code']) ? trim($_POST['code']) : '';
        $difficulty = isset($_POST['difficulty']) ? trim($_POST['difficulty']) : 'medium';

        if (empty($code)) {
            $message = 'Coding snippet cannot be empty.';
            $message_type = 'danger';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO coding_snippets (language, code, difficulty) VALUES (?, ?, ?)");
                $stmt->execute([$language, $code, $difficulty]);
                $message = 'Coding snippet added successfully!';
                $message_type = 'success';
            } catch (PDOException $e) {
                $message = 'Database error: ' . $e->getMessage();
                $message_type = 'danger';
            }
        }
    } elseif ($action === 'delete_quote') {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        try {
            $stmt = $pdo->prepare("DELETE FROM quotes WHERE id = ?");
            $stmt->execute([$id]);
            $message = 'Quote deleted successfully.';
            $message_type = 'success';
        } catch (PDOException $e) {
            $message = 'Failed to delete quote.';
            $message_type = 'danger';
        }
    } elseif ($action === 'delete_snippet') {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        try {
            $stmt = $pdo->prepare("DELETE FROM coding_snippets WHERE id = ?");
            $stmt->execute([$id]);
            $message = 'Coding snippet deleted successfully.';
            $message_type = 'success';
        } catch (PDOException $e) {
            $message = 'Failed to delete snippet.';
            $message_type = 'danger';
        }
    }
}

// Fetch lists of quotes and snippets
$quotes_list = [];
$snippets_list = [];
try {
    $quotes_list = $pdo->query("SELECT * FROM quotes ORDER BY id DESC LIMIT 50")->fetchAll();
    $snippets_list = $pdo->query("SELECT * FROM coding_snippets ORDER BY id DESC LIMIT 50")->fetchAll();
} catch (PDOException $e) {
    // Quiet fail
}
?>

<div class="container py-4">
    <!-- Header -->
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">keysprint admin console</h1>
        <p class="text-sub mb-0">manage the typing catalog databases, quotes, and coding snippets.</p>
    </div>

    <!-- Feedback Message -->
    <?php if (!empty($message)): ?>
        <div class="alert alert-<?= $message_type ?> alert-dismissible fade show fs-7" role="alert">
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Quote Management Form -->
        <div class="col-md-6">
            <div class="card-custom p-4 h-100">
                <h5 class="fs-6 fw-bold mb-3"><i class="bi bi-quote text-accent me-1"></i> Add Custom Quote</h5>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="action" value="add_quote">
                    
                    <div class="mb-3">
                        <label class="form-label text-sub fs-8 d-block mb-1">Quote Text</label>
                        <textarea class="form-control form-control-custom fs-7" name="text" rows="3" required placeholder="Type the quote here..."></textarea>
                    </div>

                    <div class="row mb-3 g-2">
                        <div class="col-6">
                            <label class="form-label text-sub fs-8 d-block mb-1">Length Category</label>
                            <select class="form-select form-control-custom py-1 fs-7" name="length_type">
                                <option value="short">Short</option>
                                <option value="medium" selected>Medium</option>
                                <option value="long">Long</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label text-sub fs-8 d-block mb-1">Source / Author</label>
                            <input type="text" class="form-control form-control-custom py-1 fs-7" name="source" value="Unknown">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-custom-accent w-100 py-2 fs-7">Save Quote</button>
                </form>
            </div>
        </div>

        <!-- Snippet Management Form -->
        <div class="col-md-6">
            <div class="card-custom p-4 h-100">
                <h5 class="fs-6 fw-bold mb-3"><i class="bi bi-code-slash text-accent me-1"></i> Add Coding Snippet</h5>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="action" value="add_snippet">
                    
                    <div class="mb-3">
                        <label class="form-label text-sub fs-8 d-block mb-1">Code Content</label>
                        <textarea class="form-control form-control-custom font-monospace fs-8" name="code" rows="3" required placeholder="const test = () => { console.log('Sprint'); };"></textarea>
                    </div>

                    <div class="row mb-3 g-2">
                        <div class="col-6">
                            <label class="form-label text-sub fs-8 d-block mb-1">Language</label>
                            <select class="form-select form-control-custom py-1 fs-7" name="language">
                                <option value="javascript">JavaScript</option>
                                <option value="python">Python</option>
                                <option value="php">PHP</option>
                                <option value="cpp">C++</option>
                                <option value="sql">SQL</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label text-sub fs-8 d-block mb-1">Difficulty</label>
                            <select class="form-select form-control-custom py-1 fs-7" name="difficulty">
                                <option value="easy">Easy</option>
                                <option value="medium" selected>Medium</option>
                                <option value="hard">Hard</option>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-custom-accent w-100 py-2 fs-7">Save Coding Snippet</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Quotes List Table -->
    <div class="card-custom p-4 mt-5">
        <h5 class="fs-6 fw-bold mb-3">Quotes Catalog (Showing Last 50)</h5>
        <div class="table-responsive">
            <table class="table table-custom align-middle">
                <thead>
                    <tr>
                        <th>Quote Text</th>
                        <th style="width: 100px;">Length</th>
                        <th style="width: 120px;">Source</th>
                        <th style="width: 80px;" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($quotes_list)): ?>
                        <tr>
                            <td colspan="4" class="text-center text-sub fs-7 py-3">No quotes available. Add some above!</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($quotes_list as $q): ?>
                            <tr>
                                <td class="fs-8 text-truncate" style="max-width: 400px;"><?= htmlspecialchars($q['text']) ?></td>
                                <td class="fs-8 text-uppercase"><span class="badge border border-secondary border-opacity-30 text-sub py-1"><?= htmlspecialchars($q['length_type']) ?></span></td>
                                <td class="fs-8"><?= htmlspecialchars($q['source']) ?></td>
                                <td class="text-center">
                                    <form method="POST" action="" onsubmit="return confirm('Are you sure you want to delete this quote?');">
                                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                        <input type="hidden" name="action" value="delete_quote">
                                        <input type="hidden" name="id" value="<?= $q['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 fs-9"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Snippets List Table -->
    <div class="card-custom p-4 mt-5">
        <h5 class="fs-6 fw-bold mb-3">Coding Snippets Catalog (Showing Last 50)</h5>
        <div class="table-responsive">
            <table class="table table-custom align-middle">
                <thead>
                    <tr>
                        <th>Code Snippet</th>
                        <th style="width: 120px;">Language</th>
                        <th style="width: 100px;">Difficulty</th>
                        <th style="width: 80px;" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($snippets_list)): ?>
                        <tr>
                            <td colspan="4" class="text-center text-sub fs-7 py-3">No snippets available. Add some above!</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($snippets_list as $s): ?>
                            <tr>
                                <td class="font-monospace fs-8 text-truncate" style="max-width: 400px;"><?= htmlspecialchars($s['code']) ?></td>
                                <td class="fs-8 text-uppercase"><span class="badge border border-secondary border-opacity-30 text-sub py-1"><?= htmlspecialchars($s['language']) ?></span></td>
                                <td class="fs-8 text-capitalize"><?= htmlspecialchars($s['difficulty']) ?></td>
                                <td class="text-center">
                                    <form method="POST" action="" onsubmit="return confirm('Are you sure you want to delete this snippet?');">
                                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                        <input type="hidden" name="action" value="delete_snippet">
                                        <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 fs-9"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
/* Custom table styling aligned with keysprint design system */
.table-custom {
    color: var(--text-color);
}
.table-custom th {
    border-bottom: 2px solid var(--border-color);
    color: var(--sub-color);
    font-size: 0.75rem;
    text-transform: lowercase;
    font-weight: 500;
    padding: 0.75rem 0.5rem;
}
.table-custom td {
    border-bottom: 1px solid var(--border-color);
    padding: 0.75rem 0.5rem;
    background-color: transparent;
    color: var(--text-color);
}
.table-custom tbody tr:hover td {
    background-color: rgba(0, 0, 0, 0.03);
}
</style>

<?php require_once dirname(__FILE__) . '/includes/footer.php'; ?>

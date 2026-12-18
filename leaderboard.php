<?php
require_once dirname(__FILE__) . '/includes/header.php';

$board = isset($_GET['board']) ? trim($_GET['board']) : 'global';

// 1. Fetch Global High Scores
$global_scores = [];
try {
    $stmt_global = $pdo->query("
        SELECT u.username, u.profile_picture, MAX(r.wpm) AS max_wpm, MAX(r.accuracy) AS max_accuracy, COUNT(r.id) AS tests_completed 
        FROM users u 
        JOIN typing_results r ON u.id = r.user_id 
        GROUP BY u.id 
        ORDER BY max_wpm DESC, max_accuracy DESC 
        LIMIT 50
    ");
    $global_scores = $stmt_global->fetchAll();
} catch (PDOException $e) {
    // Ignore or show empty
}

// 2. Fetch Today's Daily Challenge Leaderboard
$challenge_scores = [];
try {
    $today = date('Y-m-d');
    $stmt_challenge = $pdo->prepare("
        SELECT u.username, u.profile_picture, cs.wpm, cs.accuracy, cs.completed_at 
        FROM challenge_scores cs 
        JOIN users u ON cs.user_id = u.id 
        JOIN daily_challenges dc ON cs.challenge_id = dc.id 
        WHERE dc.challenge_date = ? 
        ORDER BY cs.wpm DESC, cs.accuracy DESC 
        LIMIT 50
    ");
    $stmt_challenge->execute([$today]);
    $challenge_scores = $stmt_challenge->fetchAll();
} catch (PDOException $e) {
    // Ignore or show empty
}
?>

<div class="container py-4">
    <!-- Header -->
    <div class="text-center mb-5">
        <h1 class="h3 fw-bold mb-2">leaderboards</h1>
        <p class="text-sub fs-7 mb-0">compare your speed against the keysprint typing community</p>
    </div>

    <!-- Toggle Selector -->
    <div class="d-flex justify-content-center mb-4">
        <div class="settings-bar">
            <div class="settings-group">
                <a href="?board=global" class="settings-option text-decoration-none <?= $board === 'global' ? 'active' : '' ?>">Global High Scores</a>
                <a href="?board=challenge" class="settings-option text-decoration-none <?= $board === 'challenge' ? 'active' : '' ?>">Today's Challenge</a>
            </div>
        </div>
    </div>

    <!-- Leaderboard Table Card -->
    <div class="card-custom p-4 max-width-800 mx-auto">
        <h5 class="fs-6 fw-bold mb-3">
            <?= $board === 'global' ? 'all-time global champions' : "today's challenge leaderboard (" . date('M d, Y') . ")" ?>
        </h5>

        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th style="width: 80px;">rank</th>
                        <th>user</th>
                        <th class="text-end">wpm</th>
                        <th class="text-end">accuracy</th>
                        <th class="text-end"><?= $board === 'global' ? 'tests completed' : 'completed at' ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $scores = $board === 'global' ? $global_scores : $challenge_scores;
                    if (empty($scores)): 
                    ?>
                        <tr>
                            <td colspan="5" class="text-center text-sub py-4">
                                <i class="bi bi-inbox fs-4 d-block mb-2"></i>
                                No scores logged on this board yet. Be the first!
                            </td>
                        </tr>
                    <?php 
                    else: 
                        foreach ($scores as $index => $score): 
                            $rank = $index + 1;
                            $is_top_3 = $rank <= 3;
                            $medal_class = '';
                            if ($rank === 1) $medal_class = 'text-warning'; // Gold
                            elseif ($rank === 2) $medal_class = 'text-secondary'; // Silver
                            elseif ($rank === 3) $medal_class = 'text-accent'; // Bronze
                    ?>
                        <tr>
                            <td>
                                <?php if ($is_top_3): ?>
                                    <i class="bi bi-trophy-fill <?= $medal_class ?> fs-7"></i> <strong class="fs-8"><?= $rank ?></strong>
                                <?php else: ?>
                                    <span class="text-sub fs-8 ms-1"><?= $rank ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <?php if (!empty($score['profile_picture']) && file_exists(dirname(dirname(__FILE__)) . '/' . $score['profile_picture'])): ?>
                                        <img src="/keysprint/<?= htmlspecialchars($score['profile_picture']) ?>" alt="" class="nav-profile-pic" style="width: 22px; height: 22px;">
                                    <?php else: ?>
                                        <i class="bi bi-person-circle text-sub fs-8"></i>
                                    <?php endif; ?>
                                    <span class="<?= $is_top_3 ? 'fw-bold text-accent' : '' ?> fs-7">
                                        <?= htmlspecialchars($score['username']) ?>
                                    </span>
                                </div>
                            </td>
                            <td class="text-end fw-bold text-accent font-monospace fs-7">
                                <?= $board === 'global' ? intval($score['max_wpm']) : intval($score['wpm']) ?>
                            </td>
                            <td class="text-end text-sub font-monospace fs-7">
                                <?= number_format($board === 'global' ? floatval($score['max_accuracy']) : floatval($score['accuracy']), 1) ?>%
                            </td>
                            <td class="text-end text-sub fs-8">
                                <?php 
                                if ($board === 'global') {
                                    echo intval($score['tests_completed']);
                                } else {
                                    echo date('h:i A', strtotime($score['completed_at']));
                                }
                                ?>
                            </td>
                        </tr>
                    <?php 
                        endforeach; 
                    endif; 
                    ?>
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
    padding: 0.85rem 0.5rem;
    vertical-align: middle;
    background-color: transparent;
    color: var(--text-color);
}
.table-custom tbody tr:hover td {
    background-color: rgba(0, 0, 0, 0.03);
}
.max-width-800 {
    max-width: 800px;
}
</style>

<?php require_once dirname(__FILE__) . '/includes/footer.php'; ?>

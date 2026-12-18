<?php
require_once dirname(__FILE__) . '/includes/header.php';

// Redirect if not logged in
if (!$is_logged_in) {
    header("Location: auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// 1. Fetch user general stats
$stmt_user = $pdo->prepare("
    SELECT username, current_streak, max_streak, total_chars_typed, total_words_typed, total_practice_time, last_test_date 
    FROM users WHERE id = ?
");
$stmt_user->execute([$user_id]);
$user_info = $stmt_user->fetch();

// 2. Fetch aggregate typing metrics
$stmt_agg = $pdo->prepare("
    SELECT COUNT(*) AS total_tests, MAX(wpm) AS best_wpm, AVG(wpm) AS avg_wpm, MAX(accuracy) AS best_accuracy 
    FROM typing_results WHERE user_id = ?
");
$stmt_agg->execute([$user_id]);
$agg_stats = $stmt_agg->fetch();

$total_tests = isset($agg_stats['total_tests']) ? intval($agg_stats['total_tests']) : 0;
$best_wpm = isset($agg_stats['best_wpm']) ? intval($agg_stats['best_wpm']) : 0;
$avg_wpm = isset($agg_stats['avg_wpm']) ? Math_round($agg_stats['avg_wpm']) : 0;
$best_accuracy = isset($agg_stats['best_accuracy']) ? floatval($agg_stats['best_accuracy']) : 0.0;

function Math_round($val) {
    return round(floatval($val));
}

// 3. Fetch WPM progression (last 25 tests)
$stmt_prog = $pdo->prepare("
    SELECT wpm, accuracy, completed_at 
    FROM typing_results WHERE user_id = ? ORDER BY completed_at ASC LIMIT 25
");
$stmt_prog->execute([$user_id]);
$progression = $stmt_prog->fetchAll();

$prog_labels = [];
$prog_wpm = [];
$prog_acc = [];
foreach ($progression as $idx => $test) {
    $prog_labels[] = $idx + 1; // test numbers
    $prog_wpm[] = $test['wpm'];
    $prog_acc[] = $test['accuracy'];
}

// 4. Fetch Heatmap activity (last 365 days / past year)
$stmt_heat = $pdo->prepare("
    SELECT DATE(completed_at) AS date_only, COUNT(*) AS count 
    FROM typing_results 
    WHERE user_id = ? AND completed_at >= DATE_SUB(CURDATE(), INTERVAL 365 DAY) 
    GROUP BY DATE(completed_at)
");
$stmt_heat->execute([$user_id]);
$heatmap_results = $stmt_heat->fetchAll(PDO::FETCH_KEY_PAIR);

// Construct last 365 days map
$heatmap_data = [];
for ($i = 364; $i >= 0; $i--) {
    $date_str = date('Y-m-d', strtotime("-$i days"));
    $count = isset($heatmap_results[$date_str]) ? intval($heatmap_results[$date_str]) : 0;
    $heatmap_data[$date_str] = $count;
}

// 5. Fetch achievements
$stmt_ach = $pdo->prepare("
    SELECT badge_name, description, unlocked_at 
    FROM achievements WHERE user_id = ? ORDER BY unlocked_at DESC
");
$stmt_ach->execute([$user_id]);
$unlocked_achievements = $stmt_ach->fetchAll();

// 6. Compare Performance
try {
    // Today vs Yesterday
    $stmt_today = $pdo->prepare("SELECT AVG(wpm) FROM typing_results WHERE user_id = ? AND DATE(completed_at) = CURDATE()");
    $stmt_today->execute([$user_id]);
    $today_wpm = round($stmt_today->fetchColumn());

    $stmt_yesterday = $pdo->prepare("SELECT AVG(wpm) FROM typing_results WHERE user_id = ? AND DATE(completed_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)");
    $stmt_yesterday->execute([$user_id]);
    $yesterday_wpm = round($stmt_yesterday->fetchColumn());

    // This Week vs Last Week
    $stmt_this_week = $pdo->prepare("SELECT AVG(wpm) FROM typing_results WHERE user_id = ? AND completed_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
    $stmt_this_week->execute([$user_id]);
    $this_week_wpm = round($stmt_this_week->fetchColumn());

    $stmt_last_week = $pdo->prepare("SELECT AVG(wpm) FROM typing_results WHERE user_id = ? AND completed_at >= DATE_SUB(CURDATE(), INTERVAL 14 DAY) AND completed_at < DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
    $stmt_last_week->execute([$user_id]);
    $last_week_wpm = round($stmt_last_week->fetchColumn());

    // This Month vs Last Month
    $stmt_this_month = $pdo->prepare("SELECT AVG(wpm) FROM typing_results WHERE user_id = ? AND completed_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
    $stmt_this_month->execute([$user_id]);
    $this_month_wpm = round($stmt_this_month->fetchColumn());

    $stmt_last_month = $pdo->prepare("SELECT AVG(wpm) FROM typing_results WHERE user_id = ? AND completed_at >= DATE_SUB(CURDATE(), INTERVAL 60 DAY) AND completed_at < DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
    $stmt_last_month->execute([$user_id]);
    $last_month_wpm = round($stmt_last_month->fetchColumn());
} catch (PDOException $e) {
    $today_wpm = $yesterday_wpm = $this_week_wpm = $last_week_wpm = $this_month_wpm = $last_month_wpm = 0;
}

// 7. Smart Recommendations
$rec_mode = "Accuracy Practice";
$rec_explanation = "Maintain high accuracy. Try a 50-word test focusing entirely on zero mistakes.";
try {
    $latest_test_stmt = $pdo->prepare("SELECT accuracy, mode, mistake_analytics FROM typing_results WHERE user_id = ? ORDER BY completed_at DESC LIMIT 1");
    $latest_test_stmt->execute([$user_id]);
    $latest_test = $latest_test_stmt->fetch();
    
    if ($latest_test) {
        $lat_acc = floatval($latest_test['accuracy']);
        $lat_mode = $latest_test['mode'];
        $lat_mistakes = json_decode($latest_test['mistake_analytics'], true);
        
        $punc_errors = 0;
        if ($lat_mistakes && isset($lat_mistakes['mistyped_letters'])) {
            $punctuation = ['!', '@', '#', '$', '%', '^', '&', '*', '(', ')', '_', '+', '=', '-', '{', '}', '[', ']', ';', ':', "'", '"', ',', '.', '/', '?', '\\', '|'];
            foreach ($lat_mistakes['mistyped_letters'] as $char => $count) {
                if (in_array($char, $punctuation)) {
                    $punc_errors += intval($count);
                }
            }
        }
        
        if ($lat_acc < 92) {
            $rec_mode = "Accuracy Practice";
            $rec_explanation = "Your latest accuracy was " . $lat_acc . "%. Focus on steady, slower strokes to eliminate typos.";
        } else if ($punc_errors >= 3) {
            $rec_mode = "Coding Mode";
            $rec_explanation = "Punctuation errors detected. Practice programming snippets to lock in symbol memory.";
        } else if (strpos($lat_mode, 'time_15') !== false || strpos($lat_mode, 'time_30') !== false) {
            $rec_mode = "Endurance Mode (Time 60s/120s)";
            $rec_explanation = "Build typing stamina. Try a longer time duration to practice focus over extended periods.";
        } else {
            $rec_mode = "Quotes Mode (Medium/Long)";
            $rec_explanation = "Stabilize your typing pace with natural language quotes.";
        }
    }
} catch (PDOException $e) {}

// 8. Fetch Keyboard Stats
$kb_stats = [];
try {
    $stmt_kb = $pdo->prepare("SELECT key_char, total_uses, total_errors FROM user_keyboard_stats WHERE user_id = ?");
    $stmt_kb->execute([$user_id]);
    while ($row = $stmt_kb->fetch()) {
        $kb_stats[$row['key_char']] = [
            'used' => intval($row['total_uses']),
            'errors' => intval($row['total_errors'])
        ];
    }
} catch (PDOException $e) {}

// 9. Calculate inactivity days for welcome comeback toast
$days_since_last_test = 0;
if ($user_id > 0 && !empty($user_info['last_test_date'])) {
    try {
        $last_date = new DateTime($user_info['last_test_date']);
        $today_date = new DateTime(date('Y-m-d'));
        $interval = $today_date->diff($last_date);
        $days_since_last_test = intval($interval->format('%a'));
    } catch (Exception $e) {}
}
?>

<div class="container py-4">
    <!-- Dashboard Header -->
    <div class="row mb-4 align-items-center">
        <div class="col-md-8">
            <h1 class="h3 fw-bold mb-1">dashboard</h1>
            <p class="text-sub mb-0">welcome back, <span class="text-accent fw-medium"><?= htmlspecialchars($user_info['username']) ?></span>. track your progression and achievements.</p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0 d-flex flex-wrap gap-2 justify-content-md-end align-items-center">
            <a href="/keysprint/export.php?type=csv" class="btn btn-custom px-3 py-2 fs-7" title="Export CSV History">
                <i class="bi bi-file-earmark-spreadsheet-fill"></i> export csv
            </a>
            <a href="/keysprint/export.php?type=pdf" class="btn btn-custom px-3 py-2 fs-7" target="_blank" title="Print/PDF Summary Report">
                <i class="bi bi-file-earmark-pdf-fill"></i> print report
            </a>
            <a href="/keysprint/typing.php" class="btn btn-custom-accent px-3 py-2 fs-7">
                <i class="bi bi-keyboard-fill me-1"></i> start test
            </a>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="row g-3 mb-4">
        <!-- Streak -->
        <div class="col-6 col-md-3 col-lg-2">
            <div class="card-custom text-center p-3 h-100">
                <div class="text-sub fs-8 mb-1">streak</div>
                <div class="fs-2 fw-bold text-accent"><?= intval($user_info['current_streak']) ?> <span class="fs-6 text-sub">days</span></div>
                <div class="fs-9 text-sub mt-2">max streak: <?= intval($user_info['max_streak']) ?></div>
            </div>
        </div>
        <!-- Best WPM -->
        <div class="col-6 col-md-3 col-lg-2">
            <div class="card-custom text-center p-3 h-100">
                <div class="text-sub fs-8 mb-1">best wpm</div>
                <div class="fs-2 fw-bold text-accent"><?= $best_wpm ?></div>
                <div class="fs-9 text-sub mt-2">average: <?= $avg_wpm ?></div>
            </div>
        </div>
        <!-- Best Accuracy -->
        <div class="col-6 col-md-3 col-lg-2">
            <div class="card-custom text-center p-3 h-100">
                <div class="text-sub fs-8 mb-1">best acc</div>
                <div class="fs-2 fw-bold text-accent"><?= number_format($best_accuracy, 0) ?><span class="fs-6 text-sub">%</span></div>
                <div class="fs-9 text-sub mt-2">tests: <?= $total_tests ?></div>
            </div>
        </div>
        <!-- Practice Time -->
        <div class="col-6 col-md-3 col-lg-3">
            <div class="card-custom text-center p-3 h-100">
                <div class="text-sub fs-8 mb-1">total practice time</div>
                <?php
                $minutes_total = round(intval($user_info['total_practice_time']) / 60);
                if ($minutes_total < 60) {
                    $practice_str = $minutes_total . " <span class='fs-6 text-sub'>mins</span>";
                } else {
                    $hours = floor($minutes_total / 60);
                    $mins = $minutes_total % 60;
                    $practice_str = $hours . "h " . $mins . "m";
                }
                ?>
                <div class="fs-2 fw-bold text-accent"><?= $practice_str ?></div>
                <div class="fs-9 text-sub mt-2">active duration</div>
            </div>
        </div>
        <!-- Chars Typed -->
        <div class="col-12 col-md-6 col-lg-3">
            <div class="card-custom text-center p-3 h-100">
                <div class="text-sub fs-8 mb-1">total characters typed</div>
                <div class="fs-2 fw-bold text-accent"><?= number_format(intval($user_info['total_chars_typed'])) ?></div>
                <div class="fs-9 text-sub mt-2">words equivalent: <?= number_format(intval($user_info['total_words_typed'])) ?></div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Progression Chart -->
        <div class="col-lg-8">
            <div class="card-custom p-4 h-100">
                <h5 class="fs-6 fw-bold mb-3">typing speed progression</h5>
                <?php if (empty($progression)): ?>
                    <div class="text-center text-sub py-5">
                        <i class="bi bi-graph-up fs-2 d-block mb-2"></i>
                        Complete tests to populate the progression graph.
                    </div>
                <?php else: ?>
                    <div style="position: relative; height: 300px; width: 100%;">
                        <canvas id="progressionChart"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Coach & Compare Panel -->
        <div class="col-lg-4">
            <div class="card-custom p-4 h-100 d-flex flex-column gap-3">
                <!-- Smart Recommendations -->
                <div>
                    <h6 class="fs-7 fw-bold mb-2 text-accent"><i class="bi bi-compass"></i> smart recommendation</h6>
                    <div class="p-3 rounded border border-accent border-opacity-15 bg-accent bg-opacity-5">
                        <div class="fw-bold fs-8 text-accent mb-1"><?= htmlspecialchars($rec_mode) ?></div>
                        <div class="fs-9 text-sub mb-0"><?= htmlspecialchars($rec_explanation) ?></div>
                    </div>
                </div>
                
                <!-- Compare Performance -->
                <div class="border-top border-secondary border-opacity-10 pt-3 flex-grow-1">
                    <h6 class="fs-7 fw-bold mb-3 text-accent"><i class="bi bi-arrow-left-right"></i> compare performance</h6>
                    <div class="space-y-3" style="font-size: 0.75rem;">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-sub">Today vs Yesterday:</span>
                            <span class="fw-bold text-accent"><?= $today_wpm ?> / <?= $yesterday_wpm ?> <span class="text-sub fw-normal">WPM</span></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-sub">This Week vs Last Week:</span>
                            <span class="fw-bold text-accent"><?= $this_week_wpm ?> / <?= $last_week_wpm ?> <span class="text-sub fw-normal">WPM</span></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-sub">This Month vs Last Month:</span>
                            <span class="fw-bold text-accent"><?= $this_month_wpm ?> / <?= $last_month_wpm ?> <span class="text-sub fw-normal">WPM</span></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-sub">Current vs Personal Best:</span>
                            <span class="fw-bold text-accent"><?= ($latest_test ? intval($latest_test['wpm']) : 0) ?> / <?= $best_wpm ?> <span class="text-sub fw-normal">WPM</span></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 365 Days Heatmap and Keyboard Heatmap -->
    <div class="row g-4 mb-4">
        <!-- 365 Days Heatmap Tracker -->
        <div class="col-12">
            <div class="card-custom p-4">
                <h5 class="fs-6 fw-bold mb-1">practice calendar</h5>
                <p class="text-sub fs-8 mb-3">visualizing your typing activity over the past 365 days</p>
                
                <div class="d-flex flex-column align-items-center">
                    <div class="w-100 overflow-auto pb-2">
                        <div class="github-heatmap-grid" style="display: grid; grid-template-rows: repeat(7, 1fr); grid-auto-flow: column; gap: 3px; min-width: 750px;">
                            <?php foreach ($heatmap_data as $date => $count): 
                                $level = 0;
                                if ($count > 0 && $count <= 2) $level = 1;
                                elseif ($count > 2 && $count <= 5) $level = 2;
                                elseif ($count > 5) $level = 3;
                            ?>
                                <div class="heatmap-square heat-level-<?= $level ?>" 
                                     title="<?= $date ?>: <?= $count ?> tests completed"
                                     style="aspect-ratio: 1; width: 11px; height: 11px; border-radius: 2px;"></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="d-flex align-items-center gap-2 mt-3 fs-9 text-sub justify-content-end w-100">
                        <span>Less</span>
                        <div class="heatmap-square heat-level-0" style="width: 10px; height: 10px; border-radius: 1px;"></div>
                        <div class="heatmap-square heat-level-1" style="width: 10px; height: 10px; border-radius: 1px;"></div>
                        <div class="heatmap-square heat-level-2" style="width: 10px; height: 10px; border-radius: 1px;"></div>
                        <div class="heatmap-square heat-level-3" style="width: 10px; height: 10px; border-radius: 1px;"></div>
                        <span>More</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Long-Term Keyboard Heatmap -->
        <div class="col-12">
            <div class="card-custom p-4">
                <h5 class="fs-6 fw-bold mb-1"><i class="bi bi-keyboard-fill"></i> long-term keyboard accuracy</h5>
                <p class="text-sub fs-8 mb-4">visualized accuracy footprint across all typed keys. darker keys indicate higher error rates.</p>
                
                <div class="d-flex justify-content-center">
                    <div class="w-100" style="max-width: 600px;" id="dashboard-heatmap-kb">
                        <!-- Rendered by JS -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Achievements -->
    <div class="card-custom p-4 mb-4">
        <h5 class="fs-6 fw-bold mb-3"><i class="bi bi-award me-1"></i> unlocked achievements</h5>
        <?php if (empty($unlocked_achievements)): ?>
            <div class="text-center text-sub py-4">
                <i class="bi bi-star-half fs-3 d-block mb-2"></i>
                No achievements unlocked yet. Keep practicing to unlock custom badges!
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($unlocked_achievements as $ach): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="d-flex align-items-start gap-3 p-3" style="background-color: rgba(0,0,0,0.1); border: 1px solid var(--border-color); border-radius: 8px;">
                            <div class="fs-3 text-accent"><i class="bi bi-award-fill"></i></div>
                            <div>
                                <div class="fw-bold fs-7"><?= htmlspecialchars($ach['badge_name']) ?></div>
                                <div class="text-sub fs-8 my-1"><?= htmlspecialchars($ach['description']) ?></div>
                                <div class="fs-9 text-sub opacity-75">Unlocked <?= date('M d, Y', strtotime($ach['unlocked_at'])) ?></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Chart JS -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // 1. Heatmap Tooltips Initialization
    // Heatmap hover styling is handled by browser native title attribute.
    
    // 2. Progression Chart JS Configuration
    const ctx = document.getElementById('progressionChart');
    if (!ctx) return;

    // Get CSS Variable Colors dynamically
    const style = getComputedStyle(document.documentElement);
    const accentColor = style.getPropertyValue('--accent-color').trim() || '#334e46';
    const subColor = style.getPropertyValue('--sub-color').trim() || '#756048';
    const textColor = style.getPropertyValue('--text-color').trim() || '#2b1717';
    const errorColor = style.getPropertyValue('--error-color').trim() || '#962828';
    const cardBg = style.getPropertyValue('--card-bg').trim() || '#c7b59e';

    const progLabels = <?= json_encode($prog_labels) ?>;
    const progWpmData = <?= json_encode($prog_wpm) ?>;
    const progAccData = <?= json_encode($prog_acc) ?>;

    const chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: progLabels,
            datasets: [
                {
                    label: 'WPM',
                    data: progWpmData,
                    borderColor: accentColor,
                    backgroundColor: accentColor + '10',
                    borderWidth: 2,
                    tension: 0.25,
                    yAxisID: 'y'
                },
                {
                    label: 'Accuracy %',
                    data: progAccData,
                    borderColor: subColor,
                    borderDash: [5, 5],
                    borderWidth: 1.5,
                    pointStyle: 'circle',
                    pointRadius: 3,
                    yAxisID: 'y_acc'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: {
                        color: textColor,
                        font: { family: 'JetBrains Mono', size: 10 }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        color: subColor,
                        font: { family: 'JetBrains Mono', size: 9 }
                    }
                },
                y: {
                    title: { display: true, text: 'Words Per Minute', color: subColor, font: { family: 'JetBrains Mono', size: 10 } },
                    ticks: {
                        color: subColor,
                        font: { family: 'JetBrains Mono', size: 9 }
                    },
                    grid: { color: cardBg }
                },
                y_acc: {
                    position: 'right',
                    title: { display: true, text: 'Accuracy %', color: subColor, font: { family: 'JetBrains Mono', size: 10 } },
                    min: 50,
                    max: 100,
                    ticks: {
                        color: subColor,
                        font: { family: 'JetBrains Mono', size: 9 }
                    },
                    grid: { drawOnChartArea: false }
                }
            }
        }
    });

    // 3. Render Keyboard Heatmap
    const kbStatsObj = <?= json_encode($kb_stats) ?>;
    const kbContainer = document.getElementById('dashboard-heatmap-kb');
    if (kbContainer) {
        kbContainer.innerHTML = '';
        
        const rows = [
            ['q', 'w', 'e', 'r', 't', 'y', 'u', 'i', 'o', 'p'],
            ['a', 's', 'd', 'f', 'g', 'h', 'j', 'k', 'l', ';'],
            ['z', 'x', 'c', 'v', 'b', 'n', 'm', ',', '.', '/']
        ];
        
        const kbDiv = document.createElement('div');
        kbDiv.className = 'kb-heatmap';
        
        rows.forEach((row) => {
            const rowDiv = document.createElement('div');
            rowDiv.className = 'kb-heatmap-row';
            
            row.forEach(char => {
                const keyDiv = document.createElement('div');
                keyDiv.className = 'kb-heatmap-key';
                
                const stats = kbStatsObj[char] || { used: 0, errors: 0 };
                const accuracy = stats.used > 0 ? ((stats.used - stats.errors) / stats.used) * 100 : 100;
                
                let heatColor = 'var(--card-bg)';
                let opacity = '0.3';
                let txtColor = 'var(--sub-color)';
                
                if (stats.used > 0) {
                    opacity = '1';
                    txtColor = 'var(--text-color)';
                    if (accuracy >= 95) {
                        heatColor = 'rgba(51, 78, 70, 0.4)';
                    } else if (accuracy >= 80) {
                        heatColor = 'rgba(199, 181, 158, 0.7)';
                    } else {
                        heatColor = 'rgba(150, 40, 40, 0.6)';
                    }
                }
                
                keyDiv.style.backgroundColor = heatColor;
                keyDiv.style.opacity = opacity;
                keyDiv.style.color = txtColor;
                
                keyDiv.innerHTML = `
                    <span class="key-lbl">${char.toUpperCase()}</span>
                    <span class="key-tooltip">Used: ${stats.used}<br>Acc: ${Math.round(accuracy)}%</span>
                `;
                rowDiv.appendChild(keyDiv);
            });
            kbDiv.appendChild(rowDiv);
        });
        kbContainer.appendChild(kbDiv);
    }

    // Trigger dashboard Smart Alerts
    if (window.SmartAlerts) {
        const daysSinceLastTest = <?php echo $days_since_last_test; ?>;
        const currentStreak = <?php echo intval($user_info['current_streak']); ?>;
        
        if (daysSinceLastTest >= 3) {
            window.SmartAlerts.show('comeback', 'info');
        } else if (currentStreak > 0 && Math.random() > 0.4) {
            // Randomly cheer them on about their daily streak
            window.SmartAlerts.show('streak', 'success', `Streak Active: ${currentStreak} Days`);
        } else {
            // Just a friendly greeting/tip
            window.SmartAlerts.show('random', 'info', 'Keyboard Tip');
        }
    }

    // Re-draw chart on theme change
    window.addEventListener('themeChanged', () => {
        const newStyle = getComputedStyle(document.documentElement);
        const newAccent = newStyle.getPropertyValue('--accent-color').trim();
        const newSub = newStyle.getPropertyValue('--sub-color').trim();
        const newText = newStyle.getPropertyValue('--text-color').trim();
        const newCardBg = newStyle.getPropertyValue('--card-bg').trim();

        if (chart) {
            chart.data.datasets[0].borderColor = newAccent;
            chart.data.datasets[0].backgroundColor = newAccent + '10';
            chart.data.datasets[1].borderColor = newSub;
            
            if (chart.options.plugins.legend && chart.options.plugins.legend.labels) {
                chart.options.plugins.legend.labels.color = newText;
            }
            
            if (chart.options.scales.x) {
                chart.options.scales.x.ticks.color = newSub;
            }
            if (chart.options.scales.y) {
                chart.options.scales.y.ticks.color = newSub;
                chart.options.scales.y.grid.color = newCardBg;
                chart.options.scales.y.title.color = newSub;
            }
            if (chart.options.scales.y_acc) {
                chart.options.scales.y_acc.ticks.color = newSub;
                chart.options.scales.y_acc.title.color = newSub;
            }
            
            chart.update();
        }
    });
});
</script>

<style>
/* Heatmap Square Color Styles based on intensity levels */
.heatmap-square.heat-level-0 {
    background-color: var(--card-bg);
    opacity: 0.4;
}
.heatmap-square.heat-level-1 {
    background-color: var(--accent-color);
    opacity: 0.4;
}
.heatmap-square.heat-level-2 {
    background-color: var(--accent-color);
    opacity: 0.75;
}
.heatmap-square.heat-level-3 {
    background-color: var(--accent-color);
    opacity: 1;
}
</style>

<?php require_once dirname(__FILE__) . '/includes/footer.php'; ?>

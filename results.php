<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__FILE__) . '/includes/db.php';

$wpm = 0;
$accuracy = 0;
$correct_chars = 0;
$incorrect_chars = 0;
$duration = 0;
$mode = '';
$chart_data_str = 'null';
$focus_score = 0;
$mistake_analytics_str = 'null';
$is_guest = isset($_GET['guest']) && $_GET['guest'] == 1;
$result_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$is_guest && $result_id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM typing_results WHERE id = ?");
        $stmt->execute([$result_id]);
        $result = $stmt->fetch();
        
        if ($result) {
            // Check ownership if registered
            if ($result['user_id'] !== null && (!isset($_SESSION['user_id']) || $_SESSION['user_id'] != $result['user_id'])) {
                header("Location: typing.php");
                exit;
            }
            
            $wpm = $result['wpm'];
            $accuracy = $result['accuracy'];
            $correct_chars = $result['correct_chars'];
            $incorrect_chars = $result['incorrect_chars'];
            $duration = $result['duration'];
            $mode = $result['mode'];
            // Stored JSON is re-encoded before it is printed into the page's <script>,
            // so text typed in a custom test (e.g. "</script>") can't break out of it.
            $inline_json = function ($raw) {
                if (empty($raw)) return 'null';
                $decoded = json_decode($raw);
                if ($decoded === null) return 'null';
                return json_encode($decoded, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            };
            $chart_data_str = $inline_json($result['chart_data']);
            $focus_score = isset($result['focus_score']) ? intval($result['focus_score']) : 0;
            $mistake_analytics_str = $inline_json($result['mistake_analytics']);
        } else {
            header("Location: typing.php");
            exit;
        }
    } catch (PDOException $e) {
        $is_guest = true;
    }
}
?>

<?php require_once dirname(__FILE__) . '/includes/header.php'; ?>

<!-- Chart.js Library from CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<!-- Coach: turns this test's keystroke data into "what to fix, and how" -->
<script src="<?= $base_path ?>/assets/js/coach.js?v=<?= time() ?>"></script>

<div class="row justify-content-center py-4">
    <div class="col-lg-11">
        <div class="card-custom">
            
            <!-- Dashboard Grid: stats on left, chart on right -->
            <div class="results-dashboard">
                
                <!-- Left stats panel -->
                <div class="results-stats-panel">
                    <div class="large-stat-group">
                        <div class="stat-val" id="res-wpm"><?php echo htmlspecialchars($wpm); ?></div>
                        <div class="stat-lbl">wpm</div>
                    </div>
                    
                    <div class="large-stat-group">
                        <div class="stat-val" id="res-acc"><?php echo htmlspecialchars($accuracy); ?>%</div>
                        <div class="stat-lbl">accuracy</div>
                    </div>
                    
                    <!-- Small config tags -->
                    <div class="mt-2">
                        <div class="text-sub fs-8 mb-1">test type</div>
                        <span class="badge border border-secondary border-opacity-20 text-sub py-2 px-3 text-capitalize" id="res-mode-badge">
                            <?php echo htmlspecialchars(str_replace('_', ' ', $mode)); ?>
                        </span>
                    </div>
                </div>
                
                <!-- Right chart panel -->
                <div class="results-chart-panel">
                    <canvas id="resultsChart"></canvas>
                </div>
            </div>
            
            <!-- Bottom detailed parameters list -->
            <div class="row g-3 justify-content-center mb-5 text-center">
                <div class="col-6 col-sm-4 col-md-2">
                    <div class="border border-1 border-secondary border-opacity-10 rounded p-2">
                        <span class="text-sub fs-8 d-block mb-1">raw wpm</span>
                        <span class="fw-bold text-accent fs-6" id="res-raw">0</span>
                    </div>
                </div>
                <div class="col-6 col-sm-4 col-md-3">
                    <div class="border border-1 border-secondary border-opacity-10 rounded p-2">
                        <span class="text-sub fs-8 d-block mb-1">characters (c/i/e/m)</span>
                        <span class="fw-bold fs-6 text-accent" id="res-chars">
                            <?php echo $correct_chars; ?>/<?php echo $incorrect_chars; ?>/0/0
                        </span>
                    </div>
                </div>
                <div class="col-6 col-sm-4 col-md-2">
                    <div class="border border-1 border-secondary border-opacity-10 rounded p-2">
                        <span class="text-sub fs-8 d-block mb-1">consistency</span>
                        <span class="fw-bold fs-6 text-accent" id="res-consistency">100%</span>
                    </div>
                </div>
                <div class="col-6 col-sm-4 col-md-2">
                    <div class="border border-1 border-secondary border-opacity-10 rounded p-2">
                        <span class="text-sub fs-8 d-block mb-1">time taken</span>
                        <span class="fw-bold fs-6 text-accent" id="res-duration"><?php echo htmlspecialchars($duration); ?>s</span>
                    </div>
                </div>
            </div>
            
            <!-- Performance Summary text -->
            <div class="text-center mb-5">
                <h4 class="fw-bold fs-6 mb-2">Performance Evaluation</h4>
                <p class="text-sub fs-7 mb-0" id="res-summary">
                    <?php
                    if (!$is_guest) {
                        if ($wpm < 30) {
                            echo "Keep practicing! You will get faster.";
                        } elseif ($wpm >= 30 && $wpm < 50) {
                            echo "Good job! You're finding your rhythm.";
                        } elseif ($wpm >= 50 && $wpm < 80) {
                            echo "Great speed! You're typing like a pro.";
                        } else {
                            echo "Outstanding! You're flying on that keyboard!";
                        }
                    }
                    ?>
                </p>
            </div>

            <!-- Diagnostic Review Panel -->
            <div id="diagnostic-panel" class="border-top border-secondary border-opacity-10 pt-4 mb-5 d-none">
                <div class="row g-4 text-start justify-content-center">
                    
                    <!-- Left: Rank and Suggestion -->
                    <div class="col-md-5">
                        <div class="card-custom p-3 h-100" style="background-color: rgba(0,0,0,0.1); border: 1px solid var(--border-color);">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="fs-2 text-accent" id="rank-badge-icon"><i class="bi bi-award"></i></div>
                                <div>
                                    <div class="text-sub fs-8">keyboard rank</div>
                                    <div class="fw-bold fs-6 text-uppercase" id="rank-badge-name">intermediate</div>
                                </div>
                            </div>
                            
                            <div class="text-sub fs-8 mb-1">training suggestion</div>
                            <div class="fs-7 text-sub" id="practice-suggestion">
                                Try practicing more Quote blocks to build finger rhythm and accuracy.
                            </div>
                        </div>
                    </div>

                    <!-- Right: Mistyped words & missed characters -->
                    <div class="col-md-7">
                        <div class="card-custom p-3 h-100" style="background-color: rgba(0,0,0,0.1); border: 1px solid var(--border-color);">
                            <h6 class="fs-7 fw-bold mb-3"><i class="bi bi-exclamation-circle text-error me-1"></i> typing mistakes review</h6>
                            
                            <div class="mb-3">
                                <div class="text-sub fs-8 mb-2">mistyped words</div>
                                <div id="mistyped-words-list" class="d-flex flex-wrap gap-2">
                                    <!-- Dynamic word tags -->
                                </div>
                            </div>

                            <div>
                                <div class="text-sub fs-8 mb-2">missed letters</div>
                                <div id="missed-letters-list" class="d-flex flex-wrap gap-2">
                                    <!-- Dynamic letter error counts -->
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
            
            <!-- Advanced Performance Analytics Panel -->
            <div id="advanced-analytics-panel" class="border-top border-secondary border-opacity-10 pt-4 mb-5">
                <div class="row g-4 text-start">
                    
                    <!-- 1. Skill Breakdown & Focus Score -->
                    <div class="col-md-6">
                        <div class="card-custom p-4 h-100" style="background-color: rgba(0,0,0,0.15); border: 1px solid var(--border-color);">
                            <h5 class="fs-6 fw-bold mb-3 text-accent"><i class="bi bi-bar-chart-fill me-1"></i> skill breakdown & focus</h5>
                            
                            <!-- Focus Score Radial/Large display -->
                            <div class="d-flex align-items-center gap-4 mb-4 pb-3 border-bottom border-secondary border-opacity-15">
                                <div class="text-center p-3 rounded bg-accent bg-opacity-10 border border-accent border-opacity-25" style="min-width: 110px;">
                                    <div class="text-sub fs-9">focus score</div>
                                    <div class="fs-2 fw-bold text-accent" id="res-focus-score">0</div>
                                </div>
                                <div>
                                    <div class="fw-bold fs-7 mb-1">Focus Evaluation</div>
                                    <div class="text-sub fs-8" id="res-focus-explanation">Calculating focus parameters...</div>
                                </div>
                            </div>
                            
                            <!-- Skill Breakdown bars -->
                            <div class="space-y-3">
                                <div>
                                    <div class="d-flex justify-content-between fs-8 text-sub mb-1">
                                        <span>speed (wpm)</span>
                                        <span id="skill-speed-val">0%</span>
                                    </div>
                                    <div class="progress progress-custom" style="height: 6px;">
                                        <div class="progress-bar bg-accent" id="skill-speed-bar" role="progressbar" style="width: 0%"></div>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <div class="d-flex justify-content-between fs-8 text-sub mb-1">
                                        <span>accuracy</span>
                                        <span id="skill-accuracy-val">0%</span>
                                    </div>
                                    <div class="progress progress-custom" style="height: 6px;">
                                        <div class="progress-bar bg-accent" id="skill-accuracy-bar" role="progressbar" style="width: 0%"></div>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <div class="d-flex justify-content-between fs-8 text-sub mb-1">
                                        <span>consistency</span>
                                        <span id="skill-consistency-val">0%</span>
                                    </div>
                                    <div class="progress progress-custom" style="height: 6px;">
                                        <div class="progress-bar bg-accent" id="skill-consistency-bar" role="progressbar" style="width: 0%"></div>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <div class="d-flex justify-content-between fs-8 text-sub mb-1">
                                        <span>precision (error rate)</span>
                                        <span id="skill-precision-val">0%</span>
                                    </div>
                                    <div class="progress progress-custom" style="height: 6px;">
                                        <div class="progress-bar bg-accent" id="skill-precision-bar" role="progressbar" style="width: 0%"></div>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <div class="d-flex justify-content-between fs-8 text-sub mb-1">
                                        <span>endurance (duration pace)</span>
                                        <span id="skill-endurance-val">0%</span>
                                    </div>
                                    <div class="progress progress-custom" style="height: 6px;">
                                        <div class="progress-bar bg-accent" id="skill-endurance-bar" role="progressbar" style="width: 0%"></div>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <div class="d-flex justify-content-between fs-8 text-sub mb-1">
                                        <span>rhythm (smooth key transitions)</span>
                                        <span id="skill-rhythm-val">0%</span>
                                    </div>
                                    <div class="progress progress-custom" style="height: 6px;">
                                        <div class="progress-bar bg-accent" id="skill-rhythm-bar" role="progressbar" style="width: 0%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- 2. Coach summary: verdict, next target, what to run next -->
                    <div class="col-md-6">
                        <div class="card-custom p-4 h-100 d-flex flex-column gap-3" style="background-color: rgba(0,0,0,0.15); border: 1px solid var(--border-color);">
                            <h5 class="fs-6 fw-bold mb-0 text-accent"><i class="bi bi-robot me-1"></i> smart coach</h5>

                            <div>
                                <div class="text-sub fs-8 mb-1">your typing right now</div>
                                <div class="fw-bold fs-6 mb-1" id="coach-profile">Analysing...</div>
                                <div class="coach-verdict" id="coach-verdict"></div>
                            </div>

                            <div class="coach-goal">
                                <span class="coach-goal-lbl">next target</span>
                                <span class="coach-goal-val" id="coach-goal"></span>
                            </div>

                            <div class="mt-auto">
                                <div class="text-sub fs-8 mb-2">what to run next</div>
                                <div class="coach-cta">
                                    <a href="<?= $base_path ?>/typing.php" class="btn btn-custom-accent px-3 py-2 fs-7" id="coach-next-btn">
                                        <i class="bi bi-play-fill me-1"></i> <span id="coach-next-label">try again</span>
                                    </a>
                                    <button type="button" class="btn btn-custom px-3 py-2 fs-7 d-none" id="coach-drill-btn">
                                        <i class="bi bi-bullseye me-1"></i> practise my weak spots
                                    </button>
                                </div>
                                <div class="fs-8 text-sub mt-2" id="coach-next-why"></div>
                            </div>
                        </div>
                    </div>

                    <!-- 2b. Coach plan: every finding, with the reason and the fix -->
                    <div class="col-12 mt-4">
                        <div class="card-custom p-4" style="background-color: rgba(0,0,0,0.15); border: 1px solid var(--border-color);">
                            <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-3">
                                <h5 class="fs-6 fw-bold mb-0 text-accent"><i class="bi bi-clipboard2-pulse me-1"></i> what to fix, and how</h5>
                                <span class="coach-source">worked out from this test: per-second speed, per-key errors, word timings, pauses</span>
                            </div>
                            <div class="coach-keys mb-3 d-none" id="coach-weak-keys"></div>
                            <div class="coach-plan" id="coach-plan">
                                <!-- Filled in by the coach -->
                            </div>
                        </div>
                    </div>
                    
                    <!-- 3. Word Speed Breakdown -->
                    <div class="col-12 mt-4">
                        <div class="card-custom p-4" style="background-color: rgba(0,0,0,0.15); border: 1px solid var(--border-color);">
                            <h5 class="fs-6 fw-bold mb-4 text-accent"><i class="bi bi-speedometer me-1"></i> detailed word speeds</h5>
                            <div class="row g-4">
                                <div class="col-md-6 border-end border-secondary border-opacity-15">
                                    <h6 class="fs-8 fw-bold text-success mb-2"><i class="bi bi-lightning-charge"></i> fastest words (top 5)</h6>
                                    <div class="table-responsive">
                                        <table class="table table-custom table-sm text-sub align-middle mb-0" style="font-size: 0.75rem;">
                                            <thead>
                                                <tr>
                                                    <th>word</th>
                                                    <th class="text-end">speed (wpm)</th>
                                                    <th class="text-end">accuracy</th>
                                                </tr>
                                            </thead>
                                            <tbody id="fastest-words-body">
                                                <!-- Dynamic trs -->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="fs-8 fw-bold text-danger mb-2"><i class="bi bi-tortoise"></i> slowest words (top 5)</h6>
                                    <div class="table-responsive">
                                        <table class="table table-custom table-sm text-sub align-middle mb-0" style="font-size: 0.75rem;">
                                            <thead>
                                                <tr>
                                                    <th>word</th>
                                                    <th class="text-end">time (ms)</th>
                                                    <th class="text-end">accuracy</th>
                                                </tr>
                                            </thead>
                                            <tbody id="slowest-words-body">
                                                <!-- Dynamic trs -->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Keyboard Heatmap for Current Test -->
                    <div class="col-12 mt-4">
                        <div class="card-custom p-4" style="background-color: rgba(0,0,0,0.15); border: 1px solid var(--border-color);">
                            <h5 class="fs-6 fw-bold mb-2 text-accent"><i class="bi bi-keyboard-fill me-1"></i> keyboard heatmap (<span id="heatmap-scope">this test</span>)</h5>
                            <p class="text-sub fs-9 mb-4">visualizing keys pressed during the session. darker keys indicate higher error rates.</p>
                            
                            <div class="d-flex justify-content-center">
                                <div class="w-100" style="max-width: 600px;" id="current-test-heatmap-kb">
                                    <!-- A virtual keyboard displaying heatmap colors dynamically -->
                                </div>
                            </div>
                        </div>
                    </div>
                    
                </div>
            </div>
            
            <!-- Controls -->
            <div class="d-flex justify-content-center gap-3">
                <a href="<?= $base_path ?>/typing.php" class="btn btn-custom-accent px-4 py-2">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> try again
                </a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="<?= $base_path ?>/history.php" class="btn btn-custom px-4 py-2">
                        <i class="bi bi-clock-history me-1"></i> view history
                    </a>
                <?php else: ?>
                    <a href="<?= $base_path ?>/auth/register.php" class="btn btn-custom px-4 py-2">
                        save results (register)
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Dynamic smart alert toasts generated via smart_alerts.js -->

<script>
document.addEventListener('DOMContentLoaded', () => {
    const isGuest = <?php echo $is_guest ? 'true' : 'false'; ?>;
    let chartData = null;
    let overallWpm = <?php echo $wpm; ?>;
    let overallAcc = <?php echo $accuracy; ?>;
    let testDuration = <?php echo $duration; ?>;
    let testMode = "<?php echo htmlspecialchars($mode); ?>";
    let focusScore = <?php echo $focus_score; ?>;
    let mistakeAnalytics = <?php echo $mistake_analytics_str; ?>;
    let keyStats = {};

    if (isGuest) {
        const storedResult = sessionStorage.getItem('last_result');
        if (storedResult) {
            const data = JSON.parse(storedResult);
            overallWpm = data.wpm;
            overallAcc = data.accuracy;
            testDuration = data.duration;
            testMode = data.mode;
            if (data.focus_score) focusScore = data.focus_score;
            if (data.mistake_analytics) {
                mistakeAnalytics = typeof data.mistake_analytics === 'string' ? JSON.parse(data.mistake_analytics) : data.mistake_analytics;
            }
            if (data.key_stats) {
                keyStats = typeof data.key_stats === 'string' ? JSON.parse(data.key_stats) : data.key_stats;
            }
            
            if (data.chart_data) {
                chartData = typeof data.chart_data === 'string' ? JSON.parse(data.chart_data) : data.chart_data;
            }
            
            // Populate guest display details
            document.getElementById('res-wpm').textContent = overallWpm;
            document.getElementById('res-acc').textContent = overallAcc + '%';
            document.getElementById('res-duration').textContent = testDuration + 's';
            
            const badge = document.getElementById('res-mode-badge');
            if (badge) {
                badge.textContent = testMode.replace('_', ' ');
            }
        }
    } else {
        const serverData = <?php echo $chart_data_str; ?>;
        if (serverData) {
            chartData = serverData;
        }
        // Recover key_stats from chartData or other fields if available
        <?php
        // We can fetch the user's overall keyboard stats or the last test key stats
        // Let's decode key_stats if available inside the database
        $user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
        $db_key_stats = [];
        if ($user_id > 0) {
            try {
                $stmt_kb = $pdo->prepare("SELECT key_char, total_uses, total_errors FROM user_keyboard_stats WHERE user_id = ?");
                $stmt_kb->execute([$user_id]);
                while ($row = $stmt_kb->fetch()) {
                    $db_key_stats[$row['key_char']] = [
                        'used' => intval($row['total_uses']),
                        'errors' => intval($row['total_errors'])
                    ];
                }
            } catch (PDOException $e) {}
        }
        ?>
        keyStats = <?php echo json_encode($db_key_stats); ?>;
    }

    // New results carry their own per-key stats; older ones fall back to the account's all-time stats
    if (chartData && chartData.key_stats && Object.keys(chartData.key_stats).length > 0) {
        keyStats = chartData.key_stats;
    } else if (!isGuest) {
        const scope = document.getElementById('heatmap-scope');
        if (scope) scope.textContent = 'all time';
    }

    // Default Fallback Chart Data if history was not recorded
    if (!chartData) {
        chartData = {
            wpm_history: [0, overallWpm],
            error_history: [0, <?php echo $incorrect_chars; ?>],
            labels: [1, testDuration || 30],
            raw_wpm: overallWpm,
            consistency: 100,
            correct: <?php echo $correct_chars; ?>,
            incorrect: <?php echo $incorrect_chars; ?>,
            extra: 0,
            missed: 0
        };
    }

    // Update bottom stats details
    document.getElementById('res-raw').textContent = chartData.raw_wpm || overallWpm;
    document.getElementById('res-chars').textContent = `${chartData.correct}/${chartData.incorrect}/${chartData.extra}/${chartData.missed}`;
    document.getElementById('res-consistency').textContent = `${chartData.consistency}%`;
    document.getElementById('res-duration').textContent = `${testDuration}s`;

    // Populate performance evaluations text
    let summaryText = '';
    if (overallWpm < 30) {
        summaryText = "Keep practicing! You will get faster.";
    } else if (overallWpm >= 30 && overallWpm < 50) {
        summaryText = "Good job! You're finding your rhythm.";
    } else if (overallWpm >= 50 && overallWpm < 80) {
        summaryText = "Great speed! You're typing like a pro.";
    } else {
        summaryText = "Outstanding! You're flying on that keyboard!";
    }
    document.getElementById('res-summary').textContent = summaryText;

    // Populate Diagnostic Review Panel
    const diagnosticPanel = document.getElementById('diagnostic-panel');
    if (diagnosticPanel) {
        diagnosticPanel.classList.remove('d-none');

        const rankIcon = document.getElementById('rank-badge-icon');
        const rankName = document.getElementById('rank-badge-name');
        const suggestionEl = document.getElementById('practice-suggestion');

        let rank = 'Beginner';
        let icon = '<i class="bi bi-award"></i>';
        let suggestion = '';

        if (overallWpm < 30) {
            rank = 'Beginner';
            icon = '<i class="bi bi-award text-sub"></i>';
            suggestion = 'Your typing speed is below 30 WPM. Focus on typing slowly and cleanly in **words** mode or **short quotes** to build muscle memory without looking at the keys.';
        } else if (overallWpm < 50) {
            rank = 'Intermediate';
            icon = '<i class="bi bi-award-fill text-accent"></i>';
            suggestion = 'Good progress! Your accuracy is key at this stage. Keep practicing with **medium quotes** to expand your vocabulary and finger spacing familiarity.';
        } else if (overallWpm < 80) {
            rank = 'Advanced';
            icon = '<i class="bi bi-star-fill text-accent"></i>';
            suggestion = 'Excellent typing speed! To build speed consistency, try practicing with **programming snippets** (Javascript/Python) or the **Daily Challenge** to learn how to transition between keys and punctuation faster.';
        } else {
            rank = 'Master';
            icon = '<i class="bi bi-shield-fill-check text-accent"></i>';
            suggestion = 'Incredible speed! You are typing at a professional standard. Challenge yourself with **SQL or C++ code snippets** or try to maintain a perfect streak to stay sharp!';
        }

        if (overallAcc < 90) {
            suggestion += ' <br><strong>Accuracy note:</strong> Your accuracy was a bit low (under 90%). We highly recommend slowing down on your next test until you can maintain a consistent accuracy above 95%.';
        }

        if (rankIcon) rankIcon.innerHTML = icon;
        if (rankName) rankName.textContent = rank;
        // The suggestion strings mark mode names with **double asterisks**; show those as bold
        if (suggestionEl) suggestionEl.innerHTML = suggestion.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');

        // Populate mistyped words
        const mistypedList = document.getElementById('mistyped-words-list');
        if (mistypedList) {
            mistypedList.innerHTML = '';
            const words = chartData.mistyped_words || [];
            if (words.length === 0) {
                mistypedList.innerHTML = '<span class="text-accent fs-8"><i class="bi bi-check-circle me-1"></i> Perfect typing! No mistyped words.</span>';
            } else {
                words.forEach(w => {
                    const pill = document.createElement('span');
                    pill.className = 'badge bg-opacity-10 bg-danger text-danger border border-danger border-opacity-20 py-1 px-2 fs-8';
                    pill.textContent = w;
                    mistypedList.appendChild(pill);
                });
            }
        }

        // Populate missed characters
        const missedList = document.getElementById('missed-letters-list');
        if (missedList) {
            missedList.innerHTML = '';
            const chars = chartData.missed_characters || {};
            const sortedChars = Object.entries(chars).sort((a, b) => b[1] - a[1]);
            
            if (sortedChars.length === 0) {
                missedList.innerHTML = '<span class="text-accent fs-8"><i class="bi bi-check-circle me-1"></i> Perfect accuracy! No missed characters.</span>';
            } else {
                sortedChars.forEach(([char, count]) => {
                    const card = document.createElement('span');
                    card.className = 'badge border border-secondary border-opacity-20 text-sub py-1 px-2 fs-8';
                    const charEl = document.createElement('span');
                    charEl.className = 'text-accent font-monospace';
                    charEl.textContent = char;
                    card.appendChild(charEl);
                    card.appendChild(document.createTextNode(`: ${count}\u00d7`));
                    missedList.appendChild(card);
                });
            }
        }
    }

    // Render Focus Score & Explanation
    if (!focusScore) {
        let pauses = 0;
        let rhythm = 100;
        if (mistakeAnalytics && mistakeAnalytics.pauses_count) {
            pauses = mistakeAnalytics.pauses_count;
        }
        if (mistakeAnalytics && mistakeAnalytics.rhythm_score) {
            rhythm = mistakeAnalytics.rhythm_score;
        }
        const consistency = chartData.consistency || 100;
        focusScore = Math.round((overallAcc * 0.4) + (consistency * 0.3) + (rhythm * 0.2) + (Math.max(0, 100 - (pauses * 15)) * 0.1));
        focusScore = Math.min(100, Math.max(0, focusScore));
    }
    
    document.getElementById('res-focus-score').textContent = focusScore;
    
    let focusExpl = "Great focus! Your typing is smooth and error-free.";
    if (focusScore < 60) {
        focusExpl = "High pause count and low consistency. Focus on typing with a slower, steady flow.";
    } else if (focusScore < 80) {
        focusExpl = "Rhythm needs work. Try matching a metronome or typing longer quotes to keep consistency high.";
    } else if (focusScore < 95) {
        focusExpl = "Very solid typing! Try keeping keypress intervals constant to reach 95+ focus.";
    }
    document.getElementById('res-focus-explanation').textContent = focusExpl;

    // Render Skill Breakdown progress bars
    const skillSpeed = Math.min(100, Math.round((overallWpm / 120) * 100));
    const skillAcc = Math.round(overallAcc);
    const skillConsistency = chartData.consistency || 100;
    const skillPrecision = Math.max(0, Math.round(100 - (chartData.incorrect / (chartData.correct || 1)) * 100));
    const skillEndurance = testDuration >= 60 ? 100 : (testDuration >= 30 ? 80 : 60);
    const skillRhythm = mistakeAnalytics?.rhythm_score || Math.round((chartData.consistency || 100) * 0.95);

    document.getElementById('skill-speed-val').textContent = `${skillSpeed}%`;
    document.getElementById('skill-speed-bar').style.width = `${skillSpeed}%`;

    document.getElementById('skill-accuracy-val').textContent = `${skillAcc}%`;
    document.getElementById('skill-accuracy-bar').style.width = `${skillAcc}%`;

    document.getElementById('skill-consistency-val').textContent = `${skillConsistency}%`;
    document.getElementById('skill-consistency-bar').style.width = `${skillConsistency}%`;

    document.getElementById('skill-precision-val').textContent = `${skillPrecision}%`;
    document.getElementById('skill-precision-bar').style.width = `${skillPrecision}%`;

    document.getElementById('skill-endurance-val').textContent = `${skillEndurance}%`;
    document.getElementById('skill-endurance-bar').style.width = `${skillEndurance}%`;

    document.getElementById('skill-rhythm-val').textContent = `${skillRhythm}%`;
    document.getElementById('skill-rhythm-bar').style.width = `${skillRhythm}%`;

    // Coach report
    if (window.KeySprintCoach) {
        const report = window.KeySprintCoach.analyse({
            wpm: Number(overallWpm),
            acc: Number(overallAcc),
            duration: Number(testDuration),
            mode: testMode,
            chartData: chartData,
            mistakeAnalytics: mistakeAnalytics,
            keyStats: (chartData.key_stats || isGuest) ? keyStats : null
        });

        document.getElementById('coach-profile').textContent = report.profile;
        document.getElementById('coach-verdict').textContent = report.verdict;
        document.getElementById('coach-goal').textContent = report.goal;

        const nextBtn = document.getElementById('coach-next-btn');
        nextBtn.setAttribute('href', report.next.url);
        document.getElementById('coach-next-label').textContent = report.next.label;
        document.getElementById('coach-next-why').textContent = report.next.why;

        // Weak-spot drill: opens the typing page in custom mode with a text built from this test's misses
        const drillBtn = document.getElementById('coach-drill-btn');
        if (report.drillText) {
            drillBtn.classList.remove('d-none');
            drillBtn.addEventListener('click', () => {
                try { sessionStorage.setItem('keysprint_drill', report.drillText); } catch (e) {}
                window.location.href = 'typing.php?drill=1';
            });
        }

        const weakKeysEl = document.getElementById('coach-weak-keys');
        if (report.weakKeys.length) {
            weakKeysEl.classList.remove('d-none');
            report.weakKeys.forEach(k => {
                const chip = document.createElement('span');
                chip.className = 'coach-key';
                const keyName = document.createElement('b');
                keyName.textContent = k.key;
                chip.appendChild(keyName);
                const detail = k.uses ? ` ${k.errors}/${k.uses} wrong` : ` ${k.errors} misses`;
                chip.appendChild(document.createTextNode(detail + (k.finger ? ` \u00b7 ${k.finger}` : '')));
                weakKeysEl.appendChild(chip);
            });
        }

        const planEl = document.getElementById('coach-plan');
        planEl.innerHTML = '';
        report.insights.forEach(item => {
            const card = document.createElement('div');
            card.className = 'coach-item' + (item.top ? ' is-top' : '') + (item.good ? ' is-good' : '');

            const head = document.createElement('div');
            head.className = 'coach-item-head';
            const title = document.createElement('div');
            title.className = 'coach-item-title';
            title.textContent = item.title;
            head.appendChild(title);
            if (item.top || item.good) {
                const tag = document.createElement('span');
                tag.className = 'coach-item-tag' + (item.good ? ' tag-good' : '');
                tag.textContent = item.good ? 'strength' : 'biggest win';
                head.appendChild(tag);
            }
            card.appendChild(head);

            const why = document.createElement('p');
            why.className = 'coach-item-why';
            why.textContent = item.why;
            card.appendChild(why);

            const fix = document.createElement('p');
            fix.className = 'coach-item-fix';
            fix.textContent = item.fix;
            card.appendChild(fix);

            planEl.appendChild(card);
        });
    }

    // Word Speed Breakdown
    const slowestBody = document.getElementById('slowest-words-body');
    const fastestBody = document.getElementById('fastest-words-body');
    
    if (mistakeAnalytics && mistakeAnalytics.word_details && mistakeAnalytics.word_details.length > 0) {
        const details = mistakeAnalytics.word_details;
        const sortedBySlow = [...details].sort((a, b) => b.duration_ms - a.duration_ms).slice(0, 5);
        const sortedByFast = [...details].sort((a, b) => b.wpm - a.wpm).slice(0, 5);
        
        slowestBody.innerHTML = '';
        sortedBySlow.forEach(t => {
            slowestBody.appendChild(wordRow(t.word, `${t.duration_ms}ms`, `${Math.round(t.accuracy)}%`));
        });
        
        fastestBody.innerHTML = '';
        sortedByFast.forEach(t => {
            fastestBody.appendChild(wordRow(t.word, t.wpm, `${Math.round(t.accuracy)}%`));
        });
    } else {
        slowestBody.innerHTML = '<tr><td colspan="3" class="text-center text-sub fs-9 py-2">No detailed word data logged for this session.</td></tr>';
        fastestBody.innerHTML = '<tr><td colspan="3" class="text-center text-sub fs-9 py-2">No detailed word data logged for this session.</td></tr>';
    }

    // Keyboard Heatmap
    renderHeatmapKeyboard('current-test-heatmap-kb', keyStats);

    // Trigger Smart Toast notification
    if (window.SmartAlerts) {
        // Track test completions in sessionStorage for long practice session trigger
        let sessionTestsCount = parseInt(sessionStorage.getItem('keysprint_session_tests') || '0') + 1;
        sessionStorage.setItem('keysprint_session_tests', sessionTestsCount);

        // Determine category based on current result
        if (overallWpm === 0) {
            window.SmartAlerts.show('idle', 'warning');
        } else if (overallAcc < 85) {
            window.SmartAlerts.show('low_accuracy', 'warning');
        } else if ((chartData.incorrect || 0) > 15) {
            window.SmartAlerts.show('high_errors', 'error');
        } else if (sessionTestsCount >= 5 && sessionTestsCount % 5 === 0) {
            window.SmartAlerts.show('long_session', 'info');
        } else if (overallWpm >= 65 && overallAcc >= 97) {
            window.SmartAlerts.show('excellent', 'success');
        } else if (overallWpm >= 40 && overallAcc >= 95) {
            window.SmartAlerts.show('good', 'success');
        } else {
            // Pick a random funny message
            window.SmartAlerts.show('random', 'info');
        }
        
        // Secondary trigger for daily streaks
        <?php
        $user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
        $streak_val = 0;
        if ($user_id > 0) {
            try {
                $stmt_st = $pdo->prepare("SELECT current_streak FROM users WHERE id = ?");
                $stmt_st->execute([$user_id]);
                $streak_val = intval($stmt_st->fetchColumn());
            } catch (PDOException $e) {}
        }
        ?>
        const streakVal = <?php echo $streak_val; ?>;
        if (streakVal > 0 && Math.random() > 0.5) {
            setTimeout(() => {
                window.SmartAlerts.show('streak', 'success', `Daily Streak: ${streakVal} Days`);
            }, 3500);
        }
    }

    // Render Chart.js
    renderResultsChart(chartData);

    // Refresh page to redraw chart with new colors when theme is changed via command palette
    window.addEventListener('themeChanged', () => {
        window.location.reload();
    });
});

// One row of the fastest / slowest word tables
function wordRow(word, middle, accuracy) {
    const tr = document.createElement('tr');
    [[word, 'font-monospace'], [middle, 'text-end font-monospace'], [accuracy, 'text-end']].forEach(([text, cls]) => {
        const td = document.createElement('td');
        td.className = cls;
        td.textContent = text;
        tr.appendChild(td);
    });
    return tr;
}

function renderHeatmapKeyboard(containerId, keyStatsObj) {
    const container = document.getElementById(containerId);
    if (!container) return;
    
    container.innerHTML = '';
    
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
            
            const stats = keyStatsObj[char] || { used: 0, errors: 0 };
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
    container.appendChild(kbDiv);
}

// Old sarcastic toast system removed - replaced by windows.SmartAlerts library

// Chart.js render logic
function renderResultsChart(chartData) {
    const ctx = document.getElementById('resultsChart').getContext('2d');
    
    // Pull colors dynamically from CSS variables
    const style = getComputedStyle(document.documentElement);
    const accentColor = style.getPropertyValue('--accent-color').trim() || '#74C69D';
    const errorColor = style.getPropertyValue('--error-color').trim() || '#E76F51';
    const subColor = style.getPropertyValue('--sub-color').trim() || '#9CB8A5';
    const gridColor = style.getPropertyValue('--border-color').trim() || '#355142';
    const cardBg = style.getPropertyValue('--card-bg').trim() || '#24372C';

    const myChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: chartData.labels,
            datasets: [
                {
                    label: 'wpm',
                    data: chartData.wpm_history,
                    borderColor: accentColor,
                    backgroundColor: accentColor + '15', // ~8% opacity
                    borderWidth: 3,
                    tension: 0.35,
                    fill: true,
                    yAxisID: 'yWpm',
                    pointRadius: 2,
                    pointHoverRadius: 4
                },
                {
                    label: 'errors',
                    data: chartData.error_history,
                    borderColor: errorColor,
                    backgroundColor: 'transparent',
                    borderWidth: 1.5,
                    borderDash: [3, 3],
                    pointBackgroundColor: errorColor,
                    pointRadius: 3,
                    pointHoverRadius: 5,
                    tension: 0.15,
                    yAxisID: 'yErrors'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: cardBg,
                    titleColor: accentColor,
                    bodyColor: subColor,
                    borderColor: gridColor,
                    borderWidth: 1,
                    titleFont: { family: 'JetBrains Mono' },
                    bodyFont: { family: 'JetBrains Mono' }
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        color: subColor,
                        font: { family: 'JetBrains Mono', size: 10 }
                    }
                },
                yWpm: {
                    position: 'left',
                    grid: {
                        color: gridColor
                    },
                    title: {
                        display: true,
                        text: 'wpm',
                        color: subColor,
                        font: { family: 'JetBrains Mono', size: 11 }
                    },
                    ticks: {
                        color: subColor,
                        font: { family: 'JetBrains Mono', size: 10 }
                    }
                },
                yErrors: {
                    position: 'right',
                    grid: {
                        drawOnChartArea: false
                    },
                    title: {
                        display: true,
                        text: 'errors',
                        color: errorColor,
                        font: { family: 'JetBrains Mono', size: 11 }
                    },
                    ticks: {
                        color: errorColor,
                        font: { family: 'JetBrains Mono', size: 10 },
                        stepSize: 1
                    }
                }
            }
        }
    });

    // Listen to theme changes to dynamically update Chart colors
    window.addEventListener('themeChanged', () => {
        const newStyle = getComputedStyle(document.documentElement);
        const newAccent = newStyle.getPropertyValue('--accent-color').trim();
        const newError = newStyle.getPropertyValue('--error-color').trim();
        const newSub = newStyle.getPropertyValue('--sub-color').trim();
        const newGrid = newStyle.getPropertyValue('--border-color').trim();
        const newCardBg = newStyle.getPropertyValue('--card-bg').trim();
        
        myChart.data.datasets[0].borderColor = newAccent;
        myChart.data.datasets[0].backgroundColor = newAccent + '15'; 
        myChart.data.datasets[1].borderColor = newError;
        myChart.data.datasets[1].pointBackgroundColor = newError;
        
        myChart.options.plugins.tooltip.backgroundColor = newCardBg;
        myChart.options.plugins.tooltip.titleColor = newAccent;
        myChart.options.plugins.tooltip.bodyColor = newSub;
        myChart.options.plugins.tooltip.borderColor = newGrid;

        if (myChart.options.scales.x) {
            myChart.options.scales.x.ticks.color = newSub;
        }
        if (myChart.options.scales.yWpm) {
            myChart.options.scales.yWpm.ticks.color = newSub;
            myChart.options.scales.yWpm.grid.color = newGrid;
            myChart.options.scales.yWpm.title.color = newSub;
        }
        if (myChart.options.scales.yErrors) {
            myChart.options.scales.yErrors.ticks.color = newError;
            myChart.options.scales.yErrors.title.color = newError;
        }
        
        myChart.update();
    });
}
</script>

<?php require_once dirname(__FILE__) . '/includes/footer.php'; ?>

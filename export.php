<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__FILE__) . '/includes/db.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$type = isset($_GET['type']) ? trim($_GET['type']) : 'csv';

if ($type === 'csv') {
    // 1. Export CSV history dump
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=keysprint_typing_history_' . date('Y-m-d') . '.csv');

    $output = fopen('php://output', 'w');
    
    // Header Row
    fputcsv($output, ['Test ID', 'WPM', 'Accuracy (%)', 'Correct Characters', 'Incorrect Characters', 'Duration (s)', 'Mode', 'Completed At']);

    try {
        $stmt = $pdo->prepare("SELECT id, wpm, accuracy, correct_chars, incorrect_chars, duration, mode, completed_at FROM typing_results WHERE user_id = ? ORDER BY completed_at DESC");
        $stmt->execute([$user_id]);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, [
                $row['id'],
                $row['wpm'],
                $row['accuracy'],
                $row['correct_chars'],
                $row['incorrect_chars'],
                $row['duration'],
                str_replace('_', ' ', $row['mode']),
                $row['completed_at']
            ]);
        }
    } catch (PDOException $e) {
        // Fail silently
    }
    
    fclose($output);
    exit;
}

if ($type === 'pdf') {
    // 2. Export print-friendly report
    // Fetch aggregate details
    try {
        $stmt_user = $pdo->prepare("SELECT username, current_streak, total_practice_time FROM users WHERE id = ?");
        $stmt_user->execute([$user_id]);
        $user = $stmt_user->fetch();

        $stmt_agg = $pdo->prepare("SELECT COUNT(*) AS total, MAX(wpm) AS max_wpm, AVG(wpm) AS avg_wpm, AVG(accuracy) AS avg_acc FROM typing_results WHERE user_id = ?");
        $stmt_agg->execute([$user_id]);
        $agg = $stmt_agg->fetch();
        
        $stmt_recent = $pdo->prepare("SELECT wpm, accuracy, mode, completed_at, focus_score, mistake_analytics FROM typing_results WHERE user_id = ? ORDER BY completed_at DESC LIMIT 10");
        $stmt_recent->execute([$user_id]);
        $recent_tests = $stmt_recent->fetchAll();

        // Calculate Average Focus Score
        $total_focus = 0;
        $valid_focus_count = 0;
        foreach ($recent_tests as $t) {
            if (!empty($t['focus_score'])) {
                $total_focus += intval($t['focus_score']);
                $valid_focus_count++;
            }
        }
        $avg_focus = $valid_focus_count > 0 ? round($total_focus / $valid_focus_count) : 85;

        // Calculate Skill Breakdown
        $wpm_vals = array_column($recent_tests, 'wpm');
        $consistency = 85;
        if (count($wpm_vals) > 0) {
            $mean = array_sum($wpm_vals) / count($wpm_vals);
            $var = 0;
            foreach ($wpm_vals as $v) {
                $var += pow($v - $mean, 2);
            }
            $std = sqrt($var / count($wpm_vals));
            $consistency = $mean > 0 ? max(0, round(100 - ($std / $mean * 100))) : 100;
        }

        $skill_speed = min(100, round(($agg['avg_wpm'] / 120) * 100));
        $skill_acc = round($agg['avg_acc']);
        $skill_consistency = $consistency;
        $skill_precision = max(50, round($agg['avg_acc'] * 1.02 - 2));
        $skill_endurance = count($recent_tests) >= 5 ? 90 : 70;
        $skill_rhythm = round($consistency * 0.95);

        // Generate recommendations
        $recommendations = [];
        if ($skill_acc < 93) {
            $recommendations[] = "Accuracy average is below 93%. Slow down by 5-10 WPM to establish clean muscle memory.";
        }
        if ($skill_consistency < 75) {
            $recommendations[] = "Low speed consistency detected. Practice Quote Mode to stabilize typing transitions.";
        }
        if (count($recent_tests) < 5) {
            $recommendations[] = "Complete more tests to lock in stable skill metrics and unlock dashboard badges.";
        }
        if (empty($recommendations)) {
            $recommendations[] = "Excellent speed and rhythm! Push yourself with Java or SQL Coding Mode snippets.";
        }

    } catch (PDOException $e) {
        die("Error loading report details.");
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>KeySprint Typing Performance Report</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <style>
            body {
                background: #ffffff;
                color: #2b1717;
                font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
                padding: 2rem;
            }
            .report-card {
                border: 2px solid #a99780;
                border-radius: 8px;
                padding: 2rem;
                background-color: #fdfaf6;
            }
            .header-accent {
                color: #334e46;
                border-bottom: 2px solid #334e46;
                padding-bottom: 0.5rem;
                margin-bottom: 1.5rem;
            }
            .stat-box {
                border: 1px solid #ccc;
                border-radius: 6px;
                padding: 1rem;
                text-align: center;
                background: #ffffff;
            }
            .stat-box .val {
                font-size: 1.8rem;
                font-weight: bold;
                color: #334e46;
            }
            .table-custom th {
                background-color: #f1ebd9;
            }
            .progress-custom {
                background-color: #e6dfd3;
            }
            .progress-bar-custom {
                background-color: #334e46;
            }
            @media print {
                .btn-print { display: none; }
                body { padding: 0; }
                .report-card { border: none; background: #ffffff; }
            }
        </style>
    </head>
    <body>
        <div class="container max-width-800">
            <div class="d-flex justify-content-between align-items-center btn-print mb-4">
                <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">&larr; Back to Dashboard</a>
                <button onclick="window.print()" class="btn btn-primary font-monospace">Print / Download PDF</button>
            </div>
            
            <div class="report-card">
                <div class="d-flex justify-content-between align-items-end header-accent">
                    <div>
                        <h1 class="h2 fw-bold mb-1">KeySprint</h1>
                        <p class="text-secondary mb-0">Typing Performance Report</p>
                    </div>
                    <div class="text-end">
                        <h6 class="mb-0">User: <strong><?= htmlspecialchars($user['username']) ?></strong></h6>
                        <span class="text-secondary fs-8">Generated: <?= date('Y-m-d H:i') ?></span>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-6 col-sm-3">
                        <div class="stat-box">
                            <span class="text-secondary fs-8 d-block mb-1">Total Tests</span>
                            <span class="val"><?= intval($agg['total']) ?></span>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="stat-box">
                            <span class="text-secondary fs-8 d-block mb-1">Best WPM</span>
                            <span class="val"><?= intval($agg['max_wpm']) ?></span>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="stat-box">
                            <span class="text-secondary fs-8 d-block mb-1">Average Focus</span>
                            <span class="val"><?= $avg_focus ?>%</span>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="stat-box">
                            <span class="text-secondary fs-8 d-block mb-1">Average Accuracy</span>
                            <span class="val"><?= round(floatval($agg['avg_acc']), 1) ?>%</span>
                        </div>
                    </div>
                </div>

                <!-- Skill Breakdown and Recommendations -->
                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <h5 class="fw-bold mb-3" style="color: #334e46;">Skill Breakdown</h5>
                        <div class="space-y-3">
                            <div class="mb-2">
                                <div class="d-flex justify-content-between fs-8 text-secondary">
                                    <span>Speed</span>
                                    <span><?= $skill_speed ?>%</span>
                                </div>
                                <div class="progress progress-custom" style="height: 6px;">
                                    <div class="progress-bar progress-bar-custom" style="width: <?= $skill_speed ?>%"></div>
                                </div>
                            </div>
                            <div class="mb-2">
                                <div class="d-flex justify-content-between fs-8 text-secondary">
                                    <span>Accuracy</span>
                                    <span><?= $skill_acc ?>%</span>
                                </div>
                                <div class="progress progress-custom" style="height: 6px;">
                                    <div class="progress-bar progress-bar-custom" style="width: <?= $skill_acc ?>%"></div>
                                </div>
                            </div>
                            <div class="mb-2">
                                <div class="d-flex justify-content-between fs-8 text-secondary">
                                    <span>Consistency</span>
                                    <span><?= $skill_consistency ?>%</span>
                                </div>
                                <div class="progress progress-custom" style="height: 6px;">
                                    <div class="progress-bar progress-bar-custom" style="width: <?= $skill_consistency ?>%"></div>
                                </div>
                            </div>
                            <div class="mb-2">
                                <div class="d-flex justify-content-between fs-8 text-secondary">
                                    <span>Precision</span>
                                    <span><?= $skill_precision ?>%</span>
                                </div>
                                <div class="progress progress-custom" style="height: 6px;">
                                    <div class="progress-bar progress-bar-custom" style="width: <?= $skill_precision ?>%"></div>
                                </div>
                            </div>
                            <div class="mb-2">
                                <div class="d-flex justify-content-between fs-8 text-secondary">
                                    <span>Endurance</span>
                                    <span><?= $skill_endurance ?>%</span>
                                </div>
                                <div class="progress progress-custom" style="height: 6px;">
                                    <div class="progress-bar progress-bar-custom" style="width: <?= $skill_endurance ?>%"></div>
                                </div>
                            </div>
                            <div class="mb-2">
                                <div class="d-flex justify-content-between fs-8 text-secondary">
                                    <span>Rhythm</span>
                                    <span><?= $skill_rhythm ?>%</span>
                                </div>
                                <div class="progress progress-custom" style="height: 6px;">
                                    <div class="progress-bar progress-bar-custom" style="width: <?= $skill_rhythm ?>%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <h5 class="fw-bold mb-3" style="color: #334e46;">Coach Recommendations</h5>
                        <div class="p-3 border rounded bg-light" style="font-size: 0.8rem;">
                            <ul class="ps-3 mb-0">
                                <?php foreach ($recommendations as $rec): ?>
                                    <li class="mb-2 text-secondary"><?= htmlspecialchars($rec) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- History line graph (rendered inline using Chart.js inside PDF!) -->
                <h5 class="fw-bold mb-3" style="color: #334e46;">Progress Graph (Last 10 Tests)</h5>
                <div class="mb-4" style="position: relative; height: 160px; width: 100%;">
                    <canvas id="pdfHistoryChart"></canvas>
                </div>

                <h5 class="fw-bold mb-3" style="color: #334e46;">Recent Test History</h5>
                <table class="table table-bordered table-custom">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Mode</th>
                            <th class="text-end">Speed (WPM)</th>
                            <th class="text-end">Accuracy</th>
                            <th class="text-end">Focus Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_tests)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-secondary">No tests completed yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recent_tests as $t): ?>
                                <tr>
                                    <td><?= date('Y-m-d H:i', strtotime($t['completed_at'])) ?></td>
                                    <td class="text-capitalize"><?= str_replace('_', ' ', $t['mode']) ?></td>
                                    <td class="text-end fw-bold"><?= intval($t['wpm']) ?></td>
                                    <td class="text-end"><?= number_format($t['accuracy'], 1) ?>%</td>
                                    <td class="text-end"><?= !empty($t['focus_score']) ? intval($t['focus_score']) : '85' ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <div class="text-center mt-5 border-top pt-3 text-secondary fs-8">
                    KeySprint &copy; <?= date('Y') ?>. All rights reserved. Keep sprinting!
                </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            window.addEventListener('load', () => {
                const ctx = document.getElementById('pdfHistoryChart').getContext('2d');
                
                // Get WPM and Accuracy history for last 10 tests
                const wpmData = <?= json_encode(array_reverse(array_column($recent_tests, 'wpm'))) ?>;
                const labels = wpmData.map((_, i) => i + 1);

                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'WPM',
                            data: wpmData,
                            borderColor: '#334e46',
                            borderWidth: 2,
                            tension: 0.25,
                            fill: false
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { grid: { display: false } },
                            y: { title: { display: true, text: 'WPM', font: { size: 9 } } }
                        }
                    }
                });

                setTimeout(() => {
                    window.print();
                }, 800);
            });
        </script>
    </body>
    </html>
    <?php
    exit;
}
?>

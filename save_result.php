<?php
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

require_once dirname(__FILE__) . '/includes/db.php';

// Get JSON payload
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'No data provided.']);
    exit;
}

$wpm = isset($data['wpm']) ? intval($data['wpm']) : 0;
$accuracy = isset($data['accuracy']) ? floatval($data['accuracy']) : 0.0;
$correct_chars = isset($data['correct_chars']) ? intval($data['correct_chars']) : 0;
$incorrect_chars = isset($data['incorrect_chars']) ? intval($data['incorrect_chars']) : 0;
$duration = isset($data['duration']) ? intval($data['duration']) : 0;
$mode = isset($data['mode']) ? trim($data['mode']) : '';
$chart_data = isset($data['chart_data']) ? trim($data['chart_data']) : null;
$challenge_id = isset($data['challenge_id']) ? intval($data['challenge_id']) : null;
$focus_score = isset($data['focus_score']) ? intval($data['focus_score']) : null;
$mistake_analytics = isset($data['mistake_analytics']) ? trim($data['mistake_analytics']) : null;
$key_stats_raw = isset($data['key_stats']) ? trim($data['key_stats']) : '';

// Validation check
if ($wpm < 0 || $accuracy < 0 || $accuracy > 100 || $correct_chars < 0 || $incorrect_chars < 0 || $duration <= 0 || empty($mode)) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
    exit;
}

$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : null;

if ($user_id !== null) {
    try {
        $pdo->beginTransaction();

        // 1. Insert into typing_results
        $stmt = $pdo->prepare("
            INSERT INTO typing_results (user_id, wpm, accuracy, correct_chars, incorrect_chars, duration, mode, chart_data, focus_score, mistake_analytics) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $wpm, $accuracy, $correct_chars, $incorrect_chars, $duration, $mode, $chart_data, $focus_score, $mistake_analytics]);
        $result_id = $pdo->lastInsertId();
        
        // 1b. Update keyboard heatmap statistics
        if (!empty($key_stats_raw)) {
            $key_stats = json_decode($key_stats_raw, true);
            if (is_array($key_stats)) {
                $stmt_kb = $pdo->prepare("
                    INSERT INTO user_keyboard_stats (user_id, key_char, total_uses, total_errors) 
                    VALUES (?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE 
                        total_uses = total_uses + VALUES(total_uses), 
                        total_errors = total_errors + VALUES(total_errors)
                ");
                foreach ($key_stats as $key_char => $stats) {
                    if (isset($stats['used']) && isset($stats['errors'])) {
                        $stmt_kb->execute([$user_id, $key_char, intval($stats['used']), intval($stats['errors'])]);
                    }
                }
            }
        }
        
        // 2. Update Daily Challenge Score if challenge mode
        if ($mode === 'challenge' && $challenge_id) {
            $stmt_challenge = $pdo->prepare("
                INSERT INTO challenge_scores (challenge_id, user_id, wpm, accuracy) 
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                    wpm = GREATEST(wpm, VALUES(wpm)), 
                    accuracy = GREATEST(accuracy, VALUES(accuracy))
            ");
            $stmt_challenge->execute([$challenge_id, $user_id, $wpm, $accuracy]);
        }

        // 3. Update User Total Stats & Streak calculations
        $stmt_user = $pdo->prepare("SELECT current_streak, max_streak, last_test_date, total_chars_typed, total_words_typed, total_practice_time FROM users WHERE id = ? FOR UPDATE");
        $stmt_user->execute([$user_id]);
        $user_stats = $stmt_user->fetch();

        if ($user_stats) {
            $today = date('Y-m-d');
            $yesterday = date('Y-m-d', strtotime('-1 day'));
            
            $current_streak = intval($user_stats['current_streak']);
            $max_streak = intval($user_stats['max_streak']);
            $last_test_date = $user_stats['last_test_date'];
            
            if ($last_test_date === $today) {
                // Already did a test today, streak remains same
            } else if ($last_test_date === $yesterday) {
                $current_streak += 1;
            } else {
                // Streak broken, or first test
                $current_streak = 1;
            }
            
            if ($current_streak > $max_streak) {
                $max_streak = $current_streak;
            }

            $new_chars = intval($user_stats['total_chars_typed']) + $correct_chars + $incorrect_chars;
            $new_words = intval($user_stats['total_words_typed']) + round($correct_chars / 5);
            $new_practice_time = intval($user_stats['total_practice_time']) + $duration;

            $stmt_update_user = $pdo->prepare("
                UPDATE users 
                SET current_streak = ?, max_streak = ?, last_test_date = ?, total_chars_typed = ?, total_words_typed = ?, total_practice_time = ? 
                WHERE id = ?
            ");
            $stmt_update_user->execute([$current_streak, $max_streak, $today, $new_chars, $new_words, $new_practice_time, $user_id]);
        }

        // 4. Achievement Unlock Logic
        $achievements_to_check = [];

        // Badge: First Flight (First finished test)
        $achievements_to_check[] = [
            'name' => 'First Flight',
            'desc' => 'Completed your very first typing test on KeySprint!',
            'condition' => true
        ];
        
        // Badge: Speed Demon (WPM >= 80)
        if ($wpm >= 80) {
            $achievements_to_check[] = [
                'name' => 'Speed Demon',
                'desc' => 'Achieved a speed of 80 WPM or higher!',
                'condition' => true
            ];
        }

        // Badge: Typing Guru (WPM >= 100)
        if ($wpm >= 100) {
            $achievements_to_check[] = [
                'name' => 'Typing Guru',
                'desc' => 'Broke the 100 WPM barrier! Incredible speed!',
                'condition' => true
            ];
        }

        // Badge: Perfectionist (100% Accuracy, WPM >= 40)
        if ($accuracy == 100.0 && $wpm >= 40) {
            $achievements_to_check[] = [
                'name' => 'Perfectionist',
                'desc' => 'Typed with 100% accuracy at over 40 WPM!',
                'condition' => true
            ];
        }

        // Badge: Night Owl (Practice between 12:00 AM and 4:00 AM)
        $current_hour = intval(date('G'));
        if ($current_hour >= 0 && $current_hour < 4) {
            $achievements_to_check[] = [
                'name' => 'Night Owl',
                'desc' => 'Dedicated typing practice late at night.',
                'condition' => true
            ];
        }

        // Badge: Streak Builder (Current streak >= 3 days)
        if (isset($current_streak) && $current_streak >= 3) {
            $achievements_to_check[] = [
                'name' => 'Streak Builder',
                'desc' => 'Maintained a daily streak of 3 days or more.',
                'condition' => true
            ];
        }

        // Save achievements
        $stmt_achievement = $pdo->prepare("
            INSERT IGNORE INTO achievements (user_id, badge_name, description) 
            VALUES (?, ?, ?)
        ");
        foreach ($achievements_to_check as $ach) {
            if ($ach['condition']) {
                $stmt_achievement->execute([$user_id, $ach['name'], $ach['desc']]);
            }
        }

        $pdo->commit();

        echo json_encode([
            'success' => true,
            'id' => $result_id
        ]);
        exit;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode([
            'success' => false,
            'message' => 'Database error while saving: ' . $e->getMessage()
        ]);
        exit;
    }
} else {
    // Guest user - inform front-end to save to sessionStorage
    echo json_encode([
        'success' => false,
        'guest' => true,
        'message' => 'Guest user. Result not saved.'
    ]);
    exit;
}
?>

<?php
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__FILE__) . '/includes/db.php';

$mode = isset($_GET['mode']) ? trim($_GET['mode']) : 'words';
$length_type = isset($_GET['length']) ? trim($_GET['length']) : 'medium';
$language = isset($_GET['language']) ? trim($_GET['language']) : 'javascript';

if ($mode === 'quote') {
    try {
        $stmt = $pdo->prepare("SELECT text, source FROM quotes WHERE length_type = ? ORDER BY RAND() LIMIT 1");
        $stmt->execute([$length_type]);
        $quote = $stmt->fetch();
        if ($quote) {
            echo json_encode([
                'success' => true,
                'text' => $quote['text'],
                'source' => $quote['source']
            ]);
        } else {
            // Fallback quote if table is empty
            echo json_encode([
                'success' => true,
                'text' => 'The quick brown fox jumps over the lazy dog.',
                'source' => 'Traditional Pangram'
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

if ($mode === 'code') {
    try {
        $stmt = $pdo->prepare("SELECT code FROM coding_snippets WHERE LOWER(language) = ? ORDER BY RAND() LIMIT 1");
        $stmt->execute([strtolower($language)]);
        $snippet = $stmt->fetch();
        if ($snippet) {
            // Replace newlines with spaces or keep formatting depending on typing.js
            // In a typing test, replacing double newlines with single space/newline keeps it simple.
            // Let's return raw code snippet
            echo json_encode([
                'success' => true,
                'text' => $snippet['code']
            ]);
        } else {
            echo json_encode([
                'success' => true,
                'text' => 'const greet = () => "Hello World";'
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

if ($mode === 'challenge') {
    $today = date('Y-m-d');
    $pool = require dirname(__FILE__) . '/includes/challenges.php';

    // Same text for everyone on a given day, a different one tomorrow
    $day_number = intdiv(strtotime($today . ' 00:00:00 UTC'), 86400);
    $todays_pick = $pool[$day_number % count($pool)];

    // Title lookup for whatever text ends up being served
    $title_for = function ($text) use ($pool) {
        foreach ($pool as $entry) {
            if ($entry['text'] === $text) {
                return $entry['title'];
            }
        }
        return "today's text";
    };

    try {
        $stmt = $pdo->prepare("SELECT id, text_content FROM daily_challenges WHERE challenge_date = ?");
        $stmt->execute([$today]);
        $challenge = $stmt->fetch();

        if (!$challenge) {
            $stmt_insert = $pdo->prepare("INSERT INTO daily_challenges (challenge_date, text_content) VALUES (?, ?)");
            $stmt_insert->execute([$today, $todays_pick['text']]);

            $challenge_id = $pdo->lastInsertId();
            $challenge_text = $todays_pick['text'];
        } else {
            $challenge_id = $challenge['id'];
            $challenge_text = $challenge['text_content'];

            // Older versions filled today's slot with a random two-line code snippet.
            // If that is what's stored and nobody has a score on it yet, swap in the real challenge.
            if ($title_for($challenge_text) === "today's text") {
                $stmt_scores = $pdo->prepare("SELECT COUNT(*) FROM challenge_scores WHERE challenge_id = ?");
                $stmt_scores->execute([$challenge_id]);
                $has_scores = intval($stmt_scores->fetchColumn()) > 0;

                $stmt_auto = $pdo->prepare("SELECT COUNT(*) FROM coding_snippets WHERE code = ?");
                $stmt_auto->execute([$challenge_text]);
                $was_auto_snippet = intval($stmt_auto->fetchColumn()) > 0
                    || strpos($challenge_text, 'KeySprint Daily Challenge') !== false;

                if (!$has_scores && $was_auto_snippet) {
                    $stmt_update = $pdo->prepare("UPDATE daily_challenges SET text_content = ? WHERE id = ?");
                    $stmt_update->execute([$todays_pick['text'], $challenge_id]);
                    $challenge_text = $todays_pick['text'];
                }
            }
        }

        echo json_encode([
            'success' => true,
            'challenge_id' => intval($challenge_id),
            'title' => $title_for($challenge_text),
            'text' => $challenge_text
        ]);
    } catch (PDOException $e) {
        // Database trouble should not take the challenge down with it:
        // serve today's text anyway, it just won't count on the leaderboard.
        echo json_encode([
            'success' => true,
            'challenge_id' => null,
            'title' => $todays_pick['title'],
            'text' => $todays_pick['text']
        ]);
    }
    exit;
}

// Fallback / default
echo json_encode(['success' => false, 'message' => 'Invalid mode or parameters.']);
?>

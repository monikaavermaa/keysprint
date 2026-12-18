<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(__FILE__) . '/includes/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$theme = isset($data['theme']) ? trim($data['theme']) : '';

$allowed_themes = ['forest-terminal', 'moss-cream', 'midnight-indigo', 'coffee-house', 'arctic-mist', 'sakura', 'sunset-clay', 'cosmic-lavender'];

if (!in_array($theme, $allowed_themes)) {
    echo json_encode(['success' => false, 'message' => 'Invalid theme']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE users SET theme = ? WHERE id = ?");
    $stmt->execute([$theme, $_SESSION['user_id']]);
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

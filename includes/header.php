<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(__FILE__) . '/db.php';

$base_path = (strpos($_SERVER['REQUEST_URI'], '/keysprint') === 0) ? '/keysprint' : '';

$is_logged_in = isset($_SESSION['user_id']);
$current_user = null;

if ($is_logged_in) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $current_user = $stmt->fetch();
        // If user was deleted in database, destroy session
        if (!$current_user) {
            session_destroy();
            $is_logged_in = false;
        }
    } catch (PDOException $e) {
        // Log or handle silently
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KeySprint - Minimal Typing Speed Test</title>
    <!-- Inline Theme Loader to prevent FOUC -->
    <script>
    (function() {
        let savedTheme = <?= json_encode($is_logged_in && !empty($current_user['theme']) ? $current_user['theme'] : null) ?>;
        if (!savedTheme) {
            savedTheme = localStorage.getItem('keysprint-theme') || 'forest-terminal';
        }
        const themes = {
            'forest-terminal': {
                '--bg-color': '#1B2A22',
                '--card-bg': '#24372C',
                '--text-color': '#E6F2E8',
                '--sub-color': '#9CB8A5',
                '--accent-color': '#74C69D',
                '--secondary-accent': '#F4D35E',
                '--border-color': '#355142',
                '--success-color': '#74C69D',
                '--warning-color': '#F4D35E',
                '--error-color': '#E76F51'
            },
            'moss-cream': {
                '--bg-color': '#F4F1E8',
                '--card-bg': '#E8E3D8',
                '--text-color': '#2F3E34',
                '--sub-color': '#6F786F',
                '--accent-color': '#6A8D73',
                '--secondary-accent': '#D7B26D',
                '--border-color': '#D2CCC0',
                '--success-color': '#6A8D73',
                '--warning-color': '#D7B26D',
                '--error-color': '#B65A5A'
            },
            'midnight-indigo': {
                '--bg-color': '#1A1D29',
                '--card-bg': '#252A3A',
                '--text-color': '#E5E7EB',
                '--sub-color': '#9CA3AF',
                '--accent-color': '#8B5CF6',
                '--secondary-accent': '#3DD9B4',
                '--border-color': '#343A4E',
                '--success-color': '#3DD9B4',
                '--warning-color': '#FACC15',
                '--error-color': '#F87171'
            },
            'coffee-house': {
                '--bg-color': '#F2ECE4',
                '--card-bg': '#E4D8C8',
                '--text-color': '#4A3626',
                '--sub-color': '#8C7460',
                '--accent-color': '#A97155',
                '--secondary-accent': '#E5B769',
                '--border-color': '#D8C7B5',
                '--success-color': '#7D9D6C',
                '--warning-color': '#E5B769',
                '--error-color': '#C15C5C'
            },
            'arctic-mist': {
                '--bg-color': '#F5F7FA',
                '--card-bg': '#FFFFFF',
                '--text-color': '#1F2937',
                '--sub-color': '#6B7280',
                '--accent-color': '#4F8EF7',
                '--secondary-accent': '#6DD3CE',
                '--border-color': '#D9E2EC',
                '--success-color': '#6DD3CE',
                '--warning-color': '#F4B942',
                '--error-color': '#E0565B'
            },
            'sakura': {
                '--bg-color': '#FAF7F6',
                '--card-bg': '#F1ECEB',
                '--text-color': '#4B4453',
                '--sub-color': '#8A7D8D',
                '--accent-color': '#E58DA7',
                '--secondary-accent': '#B784F7',
                '--border-color': '#DDD4D4',
                '--success-color': '#8BC34A',
                '--warning-color': '#FBC02D',
                '--error-color': '#D65A73'
            },
            'sunset-clay': {
                '--bg-color': '#F6EFE7',
                '--card-bg': '#E8D9C8',
                '--text-color': '#47352D',
                '--sub-color': '#8C7566',
                '--accent-color': '#D97757',
                '--secondary-accent': '#F0B45D',
                '--border-color': '#DCC8B5',
                '--success-color': '#6A994E',
                '--warning-color': '#F0B45D',
                '--error-color': '#C85555'
            },
            'cosmic-lavender': {
                '--bg-color': '#17151F',
                '--card-bg': '#22202C',
                '--text-color': '#F3F4F6',
                '--sub-color': '#A5A3B8',
                '--accent-color': '#B388FF',
                '--secondary-accent': '#7EE8C7',
                '--border-color': '#343047',
                '--success-color': '#7EE8C7',
                '--warning-color': '#FFD166',
                '--error-color': '#FF7B7B'
            }
        };
        if (!themes[savedTheme]) {
            savedTheme = 'forest-terminal';
        }
        localStorage.setItem('keysprint-theme', savedTheme);

        const theme = themes[savedTheme];
        if (theme) {
            for (const [key, val] of Object.entries(theme)) {
                document.documentElement.style.setProperty(key, val);
            }
        }
    })();
    </script>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom Style -->
    <link href="<?= $base_path ?>/assets/css/style.css?v=<?= time() ?>" rel="stylesheet">
    <!-- Smart Alerts Notification System -->
    <script src="<?= $base_path ?>/assets/js/smart_alerts.js?v=<?= time() ?>"></script>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-custom">
        <div class="container">
            <a class="navbar-brand navbar-brand-custom" href="<?= $base_path ?>/index.php">
                <i class="bi bi-keyboard text-accent"></i> Key<span>Sprint</span>
            </a>
            
            <button class="navbar-toggler btn-custom border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent" aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
                <i class="bi bi-list fs-3 text-accent"></i>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4">
                    <li class="nav-item">
                        <a class="nav-link px-3" href="<?= $base_path ?>/typing.php">
                            test
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3" href="<?= $base_path ?>/leaderboard.php">
                            leaderboards
                        </a>
                    </li>
                    <?php if ($is_logged_in): ?>
                        <li class="nav-item">
                            <a class="nav-link px-3" href="<?= $base_path ?>/dashboard.php">
                                dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link px-3" href="<?= $base_path ?>/history.php">
                                history
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link px-3" href="#" onclick="event.preventDefault(); if(typeof openPalette === 'function') openPalette();" title="Choose Color Theme">
                            theme
                        </a>
                    </li>
                </ul>
                
                <div class="d-flex align-items-center gap-3">
                    <?php if ($is_logged_in): ?>
                        <?php if (isset($current_user['is_admin']) && intval($current_user['is_admin']) === 1): ?>
                            <a href="<?= $base_path ?>/admin.php" class="btn btn-custom px-3 py-1 fs-8 text-accent border border-secondary border-opacity-20">
                                <i class="bi bi-shield-lock-fill me-1"></i> admin
                            </a>
                        <?php endif; ?>
                        <a href="<?= $base_path ?>/profile.php" class="d-flex align-items-center gap-2 text-decoration-none text-sub">
                            <?php if (!empty($current_user['profile_picture']) && file_exists(dirname(dirname(__FILE__)) . '/' . $current_user['profile_picture'])): ?>
                                <img src="<?= $base_path ?>/<?php echo htmlspecialchars($current_user['profile_picture']); ?>" alt="Profile" class="nav-profile-pic">
                            <?php else: ?>
                                <i class="bi bi-person-circle fs-5"></i>
                            <?php endif; ?>
                            <span><?php echo htmlspecialchars($current_user['username']); ?></span>
                        </a>
                        <a href="<?= $base_path ?>/auth/logout.php" class="btn btn-custom px-3">
                            <i class="bi bi-box-arrow-right me-1"></i> logout
                        </a>
                    <?php else: ?>
                        <a href="<?= $base_path ?>/auth/login.php" class="text-decoration-none text-sub px-2">login</a>
                        <a href="<?= $base_path ?>/auth/register.php" class="btn btn-custom-accent px-3">register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <main class="container my-auto py-5">

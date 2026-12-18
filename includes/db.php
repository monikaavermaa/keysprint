<?php
$host = 'localhost';
$db   = 'keysprint';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // If the database keysprint does not exist yet, attempt to create it and load the schema.
    try {
        $pdo_init = new PDO("mysql:host=$host;charset=$charset", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        $pdo_init->exec("CREATE DATABASE IF NOT EXISTS `$db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        
        // Connect to the newly created database
        $pdo = new PDO($dsn, $user, $pass, $options);
        
        // Import database/schema.sql
        $schema_path = dirname(__DIR__) . '/database/schema.sql';
        if (file_exists($schema_path)) {
            $sql = file_get_contents($schema_path);
            // Split by semicolon and run sequentially, or run directly if single statements
            // Note: Since schema has multiple CREATE TABLE, executing it directly is fine
            $pdo->exec($sql);
        }
    } catch (\PDOException $ex) {
        // Fallback or exit if SQL server is not running or credentials differ
        die("Database connection failed. Please ensure MySQL is running on localhost with username 'root' and no password.<br>Error: " . $ex->getMessage());
    }
}

// Auto-migration for existing databases
if (isset($pdo)) {
    // 1. Check & Alter typing_results table
    try {
        $pdo->query("SELECT chart_data FROM typing_results LIMIT 1");
    } catch (\PDOException $e) {
        try {
            $pdo->exec("ALTER TABLE typing_results ADD COLUMN chart_data TEXT DEFAULT NULL");
        } catch (\PDOException $ex) {}
    }

    // 2. Check & Alter users table
    $user_cols = [
        'is_admin' => "TINYINT(1) DEFAULT 0",
        'current_streak' => "INT DEFAULT 0",
        'max_streak' => "INT DEFAULT 0",
        'last_test_date' => "DATE DEFAULT NULL",
        'total_chars_typed' => "BIGINT DEFAULT 0",
        'total_words_typed' => "BIGINT DEFAULT 0",
        'total_practice_time' => "BIGINT DEFAULT 0"
    ];
    foreach ($user_cols as $col => $definition) {
        try {
            $pdo->query("SELECT `$col` FROM users LIMIT 1");
        } catch (\PDOException $e) {
            try {
                $pdo->exec("ALTER TABLE users ADD COLUMN `$col` $definition");
            } catch (\PDOException $ex) {}
        }
    }

    // 3. Import new tables if they are missing
    $new_tables = [
        'custom_texts' => "
            CREATE TABLE IF NOT EXISTS `custom_texts` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `user_id` INT NOT NULL,
              `title` VARCHAR(100) NOT NULL,
              `content` TEXT NOT NULL,
              `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
              CONSTRAINT `fk_custom_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ",
        'quotes' => "
            CREATE TABLE IF NOT EXISTS `quotes` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `text` TEXT NOT NULL,
              `length_type` ENUM('short', 'medium', 'long') NOT NULL,
              `source` VARCHAR(100) DEFAULT 'Unknown',
              `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ",
        'coding_snippets' => "
            CREATE TABLE IF NOT EXISTS `coding_snippets` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `language` VARCHAR(20) NOT NULL,
              `code` TEXT NOT NULL,
              `difficulty` ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
              `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ",
        'achievements' => "
            CREATE TABLE IF NOT EXISTS `achievements` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `user_id` INT NOT NULL,
              `badge_name` VARCHAR(50) NOT NULL,
              `description` VARCHAR(255) NOT NULL,
              `unlocked_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
              UNIQUE KEY `user_badge` (`user_id`, `badge_name`),
              CONSTRAINT `fk_badge_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ",
        'daily_challenges' => "
            CREATE TABLE IF NOT EXISTS `daily_challenges` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `challenge_date` DATE NOT NULL UNIQUE,
              `text_content` TEXT NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ",
        'challenge_scores' => "
            CREATE TABLE IF NOT EXISTS `challenge_scores` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `challenge_id` INT NOT NULL,
              `user_id` INT NOT NULL,
              `wpm` INT NOT NULL,
              `accuracy` DECIMAL(5,2) NOT NULL,
              `completed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
              UNIQUE KEY `user_challenge` (`user_id`, `challenge_id`),
              CONSTRAINT `fk_score_challenge` FOREIGN KEY (`challenge_id`) REFERENCES `daily_challenges` (`id`) ON DELETE CASCADE,
              CONSTRAINT `fk_score_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ",
        'app_meta' => "
            CREATE TABLE IF NOT EXISTS `app_meta` (
              `meta_key` VARCHAR(50) NOT NULL PRIMARY KEY,
              `meta_value` VARCHAR(255) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ",
        'user_keyboard_stats' => "
            CREATE TABLE IF NOT EXISTS `user_keyboard_stats` (
              `user_id` INT NOT NULL,
              `key_char` VARCHAR(10) NOT NULL,
              `total_uses` INT DEFAULT 0,
              `total_errors` INT DEFAULT 0,
              PRIMARY KEY (`user_id`, `key_char`),
              CONSTRAINT `fk_kb_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        "
    ];

    foreach ($new_tables as $table => $sql) {
        try {
            $pdo->query("SELECT 1 FROM `$table` LIMIT 1");
        } catch (\PDOException $e) {
            try {
                $pdo->exec($sql);
            } catch (\PDOException $ex) {}
        }
    }

    // Add new columns to typing_results for Focus Score & Detailed Mistake Analysis
    try {
        $pdo->exec("ALTER TABLE `typing_results` ADD COLUMN `focus_score` INT DEFAULT NULL");
    } catch (\PDOException $ex) {}
    try {
        $pdo->exec("ALTER TABLE `typing_results` ADD COLUMN `mistake_analytics` TEXT DEFAULT NULL");
    } catch (\PDOException $ex) {}
    try {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `theme` VARCHAR(50) DEFAULT 'forest-terminal'");
    } catch (\PDOException $ex) {}

    // 4. Seed default quotes if empty
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM `quotes`");
        if ($stmt->fetchColumn() == 0) {
            $default_quotes = [
                ['text' => 'The only way to do great work is to love what you do.', 'length_type' => 'short', 'source' => 'Steve Jobs'],
                ['text' => 'Life is what happens when you are busy making other plans.', 'length_type' => 'short', 'source' => 'John Lennon'],
                ['text' => 'Success is not final, failure is not fatal: it is the courage to continue that counts.', 'length_type' => 'medium', 'source' => 'Winston Churchill'],
                ['text' => 'To be yourself in a world that is constantly trying to make you something else is the greatest accomplishment.', 'length_type' => 'medium', 'source' => 'Ralph Waldo Emerson'],
                ['text' => 'The future belongs to those who believe in the beauty of their dreams. It takes courage to pursue them, but the reward is a life lived on your own terms, with purpose and joy.', 'length_type' => 'long', 'source' => 'Eleanor Roosevelt']
            ];
            $insert_quote = $pdo->prepare("INSERT INTO `quotes` (text, length_type, source) VALUES (?, ?, ?)");
            foreach ($default_quotes as $q) {
                $insert_quote->execute([$q['text'], $q['length_type'], $q['source']]);
            }
        }
    } catch (\PDOException $ex) {}

    // 5. Seed the code-mode snippets
    try {
        // Snippet packs are versioned: each pack is added once, so snippets an
        // admin deletes later stay deleted. Bump the number when adding a pack.
        $snippet_pack_version = 2;
        $stmt = $pdo->prepare("SELECT meta_value FROM `app_meta` WHERE meta_key = 'snippet_pack'");
        $stmt->execute();
        $installed_pack = intval($stmt->fetchColumn());

        if ($installed_pack < $snippet_pack_version) {
            // One-time cleanup: early versions seeded snippets with a literal backslash-n
            // instead of a line break. (This used to run on every request, which also
            // wiped any snippet an admin added that legitimately contained a backslash-n.)
            if ($installed_pack < 2) {
                $pdo->exec("DELETE FROM coding_snippets WHERE code LIKE '%\\\\n%'");
            }

            $default_snippets = require dirname(__FILE__) . '/code_snippets.php';
            $find_snippet = $pdo->prepare("SELECT COUNT(*) FROM `coding_snippets` WHERE language = ? AND code = ?");
            $insert_snippet = $pdo->prepare("INSERT INTO `coding_snippets` (language, code, difficulty) VALUES (?, ?, ?)");
            foreach ($default_snippets as $s) {
                $find_snippet->execute([$s['language'], $s['code']]);
                if ($find_snippet->fetchColumn() == 0) {
                    $insert_snippet->execute([$s['language'], $s['code'], $s['difficulty']]);
                }
            }
            $save_pack = $pdo->prepare("REPLACE INTO `app_meta` (meta_key, meta_value) VALUES ('snippet_pack', ?)");
            $save_pack->execute([$snippet_pack_version]);
        }
    } catch (\PDOException $ex) {}
}
?>

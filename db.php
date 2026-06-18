<?php
declare(strict_types=1);

$dbHost = "127.0.0.1";
$dbName = "lpu_sports";
$dbUser = "root";
$dbPass = "";

try {
    $bootstrapPdo = new PDO(
        "mysql:host={$dbHost};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    $bootstrapPdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $pdo = new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS students (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            first_name VARCHAR(100) NOT NULL,
            last_name VARCHAR(100) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            reg_no VARCHAR(50) NOT NULL UNIQUE,
            sport VARCHAR(100) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS coaches (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            first_name VARCHAR(100) NOT NULL,
            last_name VARCHAR(100) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            reg_no VARCHAR(50) NOT NULL UNIQUE,
            sport VARCHAR(100) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS events (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(190) NOT NULL,
            sport VARCHAR(100) NOT NULL,
            event_date DATE NOT NULL,
            venue VARCHAR(190) NOT NULL,
            description TEXT NULL,
            created_by_coach_id INT UNSIGNED NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS contact_messages (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(190) NOT NULL,
            subject VARCHAR(190) NOT NULL,
            message TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    // Backward-compatible migration for existing events table.
    $eventColumnMigrations = [
        "ALTER TABLE events ADD COLUMN title VARCHAR(190) NOT NULL AFTER id",
        "ALTER TABLE events ADD COLUMN sport VARCHAR(100) NOT NULL AFTER title",
        "ALTER TABLE events ADD COLUMN event_date DATE NOT NULL AFTER sport",
        "ALTER TABLE events ADD COLUMN venue VARCHAR(190) NOT NULL AFTER event_date",
        "ALTER TABLE events ADD COLUMN description TEXT NULL AFTER venue",
        "ALTER TABLE events ADD COLUMN created_by_coach_id INT UNSIGNED NULL AFTER description",
        "ALTER TABLE events ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER created_by_coach_id",
    ];
    foreach ($eventColumnMigrations as $migrationSql) {
        try {
            $pdo->exec($migrationSql);
        } catch (PDOException $ignored) {
        }
    }

    try {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS student_event_registrations (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                student_id INT UNSIGNED NOT NULL,
                event_id INT UNSIGNED NOT NULL,
                registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_student_event (student_id, event_id),
                KEY idx_ser_student_id (student_id),
                KEY idx_ser_event_id (event_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    } catch (PDOException $innerEx) {
        // Last-resort fallback for inconsistent old schema states.
        $pdo->exec("DROP TABLE IF EXISTS student_event_registrations");
        $pdo->exec(
            "CREATE TABLE student_event_registrations (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                student_id INT UNSIGNED NOT NULL,
                event_id INT UNSIGNED NOT NULL,
                registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_student_event (student_id, event_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    // Backward-compatible migration for registration table.
    $registrationColumnMigrations = [
        "ALTER TABLE student_event_registrations ADD COLUMN student_id INT UNSIGNED NOT NULL AFTER id",
        "ALTER TABLE student_event_registrations ADD COLUMN event_id INT UNSIGNED NOT NULL AFTER student_id",
        "ALTER TABLE student_event_registrations ADD COLUMN registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER event_id",
    ];
    foreach ($registrationColumnMigrations as $migrationSql) {
        try {
            $pdo->exec($migrationSql);
        } catch (PDOException $ignored) {
        }
    }
    try {
        $pdo->exec("ALTER TABLE student_event_registrations ADD UNIQUE KEY uniq_student_event (student_id, event_id)");
    } catch (PDOException $ignored) {
    }

    // Seed basic events once for dashboard visibility.
    $eventCount = (int) $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
    if ($eventCount === 0) {
        $pdo->exec(
            "INSERT INTO events (title, sport, event_date, venue, description) VALUES
            ('Inter-Department Football Cup', 'Football', DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'Main Ground', 'Knockout tournament among all departments.'),
            ('Campus Athletics Meet', 'Athletics', DATE_ADD(CURDATE(), INTERVAL 12 DAY), 'Athletics Track', 'Track and field events for all years.'),
            ('Basketball 3v3 Clash', 'Basketball', DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'Indoor Court', 'Fast-paced 3v3 basketball challenge.')"
        );
    }
} catch (PDOException $e) {
    http_response_code(500);
    die("Database initialization failed: " . $e->getMessage());
}

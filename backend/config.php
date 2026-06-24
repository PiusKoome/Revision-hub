<?php

$host = "localhost";
$user = "root";
$password = "";
$db = "revision_hub";
$default_admin_name = "System Administrator";
$default_admin_email = "admin@revisionhub.local";
$default_admin_password = "Admin123!";

// Disable mysqli exceptions so we can handle failures gracefully
mysqli_report(MYSQLI_REPORT_OFF);

// Attempt connection (no DB selected yet so we can create it if missing)
$conn = @mysqli_connect($host, $user, $password);
if (!$conn) {
    $err = mysqli_connect_error();
    die("Database connection failed: " . $err . "\nPlease start MySQL/MariaDB (e.g. use XAMPP Control Panel) and verify credentials in backend/config.php.");
}
mysqli_set_charset($conn, "utf8mb4");

$db_esc = mysqli_real_escape_string($conn, $db);
if (!mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS `{$db_esc}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci")) {
    die("Database creation failed: " . mysqli_error($conn));
}

if (!mysqli_select_db($conn, $db)) {
    die("Database selection failed: " . mysqli_error($conn));
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function table_exists(mysqli $conn, string $table): bool {
    $table_esc = mysqli_real_escape_string($conn, $table);
    $sql = "SHOW TABLES LIKE '{$table_esc}'";
    $result = mysqli_query($conn, $sql);
    return $result && $result->num_rows > 0;
}

function column_exists(mysqli $conn, string $table, string $column): bool {
    $table_esc = mysqli_real_escape_string($conn, $table);
    $column_esc = mysqli_real_escape_string($conn, $column);
    $sql = "SHOW COLUMNS FROM `{$table_esc}` LIKE '{$column_esc}'";
    $result = mysqli_query($conn, $sql);
    return $result && $result->num_rows > 0;
}

function has_unique_index_on_column(mysqli $conn, string $table, string $column): bool {
    $table_esc = mysqli_real_escape_string($conn, $table);
    $column_esc = mysqli_real_escape_string($conn, $column);
    $sql = "SHOW INDEX FROM `{$table_esc}` WHERE Column_name = '{$column_esc}' AND Non_unique = 0";
    $result = mysqli_query($conn, $sql);
    return $result && $result->num_rows > 0;
}

function ensure_tables(mysqli $conn): void {
    if (!table_exists($conn, "users")) {
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(120) NOT NULL,
            email VARCHAR(160) NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin','teacher','student','parent') NOT NULL DEFAULT 'student',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    }

    if (!table_exists($conn, "materials")) {
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS materials (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(160) NOT NULL,
            grade VARCHAR(40) NOT NULL,
            subject VARCHAR(120) NOT NULL,
            topic VARCHAR(160) DEFAULT NULL,
            description TEXT,
            material_type ENUM('Notes','PastPapers') NOT NULL DEFAULT 'Notes',
            file_name VARCHAR(255) NOT NULL,
            file_path VARCHAR(255) NOT NULL,
            uploaded_by INT NOT NULL,
            uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    }

    if (!table_exists($conn, "password_resets")) {
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS password_resets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            code_hash VARCHAR(255) NOT NULL,
            expires_at DATETIME NOT NULL,
            used_at DATETIME DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (user_id),
            CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )");
    }

    if (!table_exists($conn, "subjects")) {
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS subjects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL UNIQUE,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    }

    if (!table_exists($conn, "subject_grades")) {
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS subject_grades (
            subject_id INT NOT NULL,
            grade VARCHAR(40) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (subject_id, grade),
            CONSTRAINT fk_subject_grades_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
        )");
    }
}

function ensure_schema(mysqli $conn, string $db): void {
    ensure_tables($conn);

    if (!column_exists($conn, "users", "email")) {
        mysqli_query($conn, "ALTER TABLE users ADD COLUMN email VARCHAR(160) NULL");
        mysqli_query($conn, "UPDATE users SET email = CONCAT('user', id, '@local.test') WHERE email IS NULL OR email = ''");
        mysqli_query($conn, "ALTER TABLE users MODIFY email VARCHAR(160) NOT NULL");
    }

    if (!has_unique_index_on_column($conn, "users", "email")) {
        mysqli_query($conn, "ALTER TABLE users ADD UNIQUE (email)");
    }

    if (!column_exists($conn, "users", "full_name")) {
        mysqli_query($conn, "ALTER TABLE users ADD COLUMN full_name VARCHAR(120) NULL");
        mysqli_query($conn, "UPDATE users SET full_name = CONCAT('User ', id) WHERE full_name IS NULL OR full_name = ''");
        mysqli_query($conn, "ALTER TABLE users MODIFY full_name VARCHAR(120) NOT NULL");
    }

    if (!column_exists($conn, "users", "role")) {
        mysqli_query($conn, "ALTER TABLE users ADD COLUMN role ENUM('admin','teacher','student','parent') NOT NULL DEFAULT 'student'");
    }

    if (!column_exists($conn, "users", "created_at")) {
        mysqli_query($conn, "ALTER TABLE users ADD COLUMN created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP");
    }

    if (!column_exists($conn, "materials", "grade")) {
        mysqli_query($conn, "ALTER TABLE materials ADD COLUMN grade VARCHAR(40) NOT NULL DEFAULT 'Grade 1'");
    }

    if (!column_exists($conn, "materials", "subject")) {
        mysqli_query($conn, "ALTER TABLE materials ADD COLUMN subject VARCHAR(120) NULL");
        mysqli_query($conn, "UPDATE materials SET subject = 'Mathematics' WHERE subject IS NULL OR subject = ''");
        mysqli_query($conn, "ALTER TABLE materials MODIFY subject VARCHAR(120) NOT NULL");
    } else {
        $column = mysqli_query($conn, "SHOW COLUMNS FROM materials LIKE 'subject'");
        $info = $column ? $column->fetch_assoc() : null;
        $type = strtolower($info["Type"] ?? "");
        if (strpos($type, "enum(") === 0) {
            mysqli_query($conn, "ALTER TABLE materials MODIFY subject VARCHAR(120) NOT NULL");
        }
    }

    if (!column_exists($conn, "materials", "topic")) {
        mysqli_query($conn, "ALTER TABLE materials ADD COLUMN topic VARCHAR(160) NULL");
    }

    if (!column_exists($conn, "materials", "title")) {
        mysqli_query($conn, "ALTER TABLE materials ADD COLUMN title VARCHAR(160) NULL");
        mysqli_query($conn, "UPDATE materials SET title = CONCAT('Material ', id) WHERE title IS NULL OR title = ''");
        mysqli_query($conn, "ALTER TABLE materials MODIFY title VARCHAR(160) NOT NULL");
    }

    if (!column_exists($conn, "materials", "description")) {
        mysqli_query($conn, "ALTER TABLE materials ADD COLUMN description TEXT NULL");
    }

    if (!column_exists($conn, "materials", "material_type")) {
        mysqli_query($conn, "ALTER TABLE materials ADD COLUMN material_type ENUM('Notes','PastPapers') NOT NULL DEFAULT 'Notes'");
    } else {
        mysqli_query($conn, "UPDATE materials SET material_type = 'PastPapers' WHERE material_type = 'Quiz'");
        mysqli_query($conn, "ALTER TABLE materials MODIFY material_type ENUM('Notes','PastPapers') NOT NULL DEFAULT 'Notes'");
    }

    if (!column_exists($conn, "materials", "file_name")) {
        mysqli_query($conn, "ALTER TABLE materials ADD COLUMN file_name VARCHAR(255) NULL");
        mysqli_query($conn, "UPDATE materials SET file_name = CONCAT('file_', id) WHERE file_name IS NULL OR file_name = ''");
        mysqli_query($conn, "ALTER TABLE materials MODIFY file_name VARCHAR(255) NOT NULL");
    }

    if (!column_exists($conn, "materials", "file_path")) {
        mysqli_query($conn, "ALTER TABLE materials ADD COLUMN file_path VARCHAR(255) NULL");
        mysqli_query($conn, "UPDATE materials SET file_path = CONCAT('uploads/file_', id) WHERE file_path IS NULL OR file_path = ''");
        mysqli_query($conn, "ALTER TABLE materials MODIFY file_path VARCHAR(255) NOT NULL");
    }

    if (!column_exists($conn, "materials", "uploaded_by")) {
        mysqli_query($conn, "ALTER TABLE materials ADD COLUMN uploaded_by INT NULL");
    }

    if (!column_exists($conn, "materials", "uploaded_at")) {
        mysqli_query($conn, "ALTER TABLE materials ADD COLUMN uploaded_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP");
    }

    if (column_exists($conn, "subjects", "name") && !column_exists($conn, "subjects", "is_active")) {
        mysqli_query($conn, "ALTER TABLE subjects ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1");
    }

    $seed = $conn->query("SELECT COUNT(*) AS total FROM subjects");
    $has_subjects = $seed ? (int)($seed->fetch_assoc()["total"] ?? 0) : 0;
    if ($has_subjects === 0) {
        $defaults = ["Mathematics", "English", "Kiswahili", "Science", "Agriculture", "Music"];
        $stmt = $conn->prepare("INSERT IGNORE INTO subjects (name) VALUES (?)");
        foreach ($defaults as $name) {
            $stmt->bind_param("s", $name);
            $stmt->execute();
        }
        $stmt->close();
    }

    $grade_seed = $conn->query("SELECT COUNT(*) AS total FROM subject_grades");
    $has_grades = $grade_seed ? (int)($grade_seed->fetch_assoc()["total"] ?? 0) : 0;
    if ($has_grades === 0) {
        $subjects = $conn->query("SELECT id FROM subjects");
        if ($subjects) {
            $grades = get_allowed_grades();
            $stmt = $conn->prepare("INSERT IGNORE INTO subject_grades (subject_id, grade) VALUES (?, ?)");
            while ($subject = $subjects->fetch_assoc()) {
                $subject_id = (int)$subject["id"];
                foreach ($grades as $grade) {
                    $stmt->bind_param("is", $subject_id, $grade);
                    $stmt->execute();
                }
            }
            $stmt->close();
        }
    }
}

ensure_schema($conn, $db);

function ensure_admin_account(mysqli $conn, string $name, string $email, string $password): void {
    $stmt = $conn->prepare("SELECT id, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $hash = password_hash($password, PASSWORD_DEFAULT);

    if ($existing) {
        $user_id = (int)$existing["id"];
        $stmt = $conn->prepare("UPDATE users SET full_name = ?, role = 'admin', password = ? WHERE id = ?");
        $stmt->bind_param("ssi", $name, $hash, $user_id);
        $stmt->execute();
        $stmt->close();
        return;
    }

    $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'admin')");
    $stmt->bind_param("sss", $name, $email, $hash);
    $stmt->execute();
    $stmt->close();
}

ensure_admin_account($conn, $default_admin_name, $default_admin_email, $default_admin_password);

function frontend_base_url(): string {
    $script = str_replace("\\", "/", $_SERVER["SCRIPT_NAME"] ?? "");
    $dir = rtrim(str_replace("\\", "/", dirname($script)), "/");
    if ($dir === "") {
        $dir = "/";
    }

    if (substr($dir, -9) === "/frontend") {
        return $dir;
    }

    if (substr($dir, -8) === "/backend") {
        return substr($dir, 0, -8) . "/frontend";
    }

    return rtrim($dir, "/") . "/frontend";
}

function frontend_url(string $path = ""): string {
    $base = frontend_base_url();
    $path = ltrim($path, "/");
    return $path === "" ? $base . "/" : $base . "/" . $path;
}

function require_login(): void {
    if (!isset($_SESSION["user_id"])) {
        header("Location: " . frontend_url("index.php"));
        exit;
    }
}

function require_roles(array $roles): void {
    require_login();
    if (!in_array($_SESSION["role"] ?? "", $roles, true)) {
        header("Location: " . frontend_url("dashboard.php"));
        exit;
    }
}

function get_allowed_subjects(): array {
    $defaults = [
        "Mathematics",
        "English",
        "Kiswahili",
        "Science",
        "Agriculture",
        "Music",
    ];

    $subjects = [];
    if (isset($GLOBALS["conn"]) && $GLOBALS["conn"] instanceof mysqli) {
        if (table_exists($GLOBALS["conn"], "subjects")) {
            $result = $GLOBALS["conn"]->query("SELECT name FROM subjects WHERE is_active = 1 ORDER BY name ASC");
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $name = trim((string)$row["name"]);
                    if ($name !== "") {
                        $subjects[] = $name;
                    }
                }
            }
            return $subjects;
        }
    }

    return $defaults;
}

function is_allowed_subject(string $subject): bool {
    return in_array($subject, get_allowed_subjects(), true);
}

function get_allowed_grades(): array {
    return [
        "Grade 1",
        "Grade 2",
        "Grade 3",
        "Grade 4",
        "Grade 5",
        "Grade 6",
        "Grade 7",
        "Grade 8",
    ];
}

function is_allowed_grade(string $grade): bool {
    return in_array($grade, get_allowed_grades(), true);
}

function get_allowed_material_types(): array {
    return [
        "Notes",
        "PastPapers",
    ];
}

function is_allowed_material_type(string $type): bool {
    return in_array($type, get_allowed_material_types(), true);
}

function get_subjects_for_grade(string $grade): array {
    if (!is_allowed_grade($grade)) {
        return get_allowed_subjects();
    }

    if (isset($GLOBALS["conn"]) && $GLOBALS["conn"] instanceof mysqli && table_exists($GLOBALS["conn"], "subject_grades")) {
        $subjects = [];
        $stmt = $GLOBALS["conn"]->prepare("
            SELECT s.name
            FROM subjects s
            JOIN subject_grades sg ON sg.subject_id = s.id
            WHERE s.is_active = 1 AND sg.grade = ?
            ORDER BY s.name ASC
        ");
        $stmt->bind_param("s", $grade);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $name = trim((string)$row["name"]);
            if ($name !== "") {
                $subjects[] = $name;
            }
        }
        $stmt->close();

        return $subjects;
    }

    return get_allowed_subjects();
}

function is_subject_allowed_for_grade(string $grade, string $subject): bool {
    return in_array($subject, get_subjects_for_grade($grade), true);
}

?>

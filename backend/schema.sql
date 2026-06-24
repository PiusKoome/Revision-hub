CREATE DATABASE IF NOT EXISTS revision_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE revision_hub;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','teacher','student','parent') NOT NULL DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS materials (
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
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_materials_user FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS subject_grades (
    subject_id INT NOT NULL,
    grade VARCHAR(40) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (subject_id, grade),
    CONSTRAINT fk_subject_grades_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    code_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (user_id),
    CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

INSERT INTO users (full_name, email, password, role)
SELECT 'System Administrator', 'admin@revisionhub.local', '$2y$12$RxFXGVyin19nn3ATWPubwOugBlr.P1oUjYPYbKMJH7B8RNIQSdf6e', 'admin'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'admin@revisionhub.local');

INSERT IGNORE INTO subjects (name) VALUES
('Mathematics'),
('English'),
('Kiswahili'),
('Science'),
('Agriculture'),
('Music');

INSERT IGNORE INTO subject_grades (subject_id, grade)
SELECT s.id, g.grade
FROM subjects s
JOIN (
    SELECT 'Grade 1' AS grade UNION ALL
    SELECT 'Grade 2' UNION ALL
    SELECT 'Grade 3' UNION ALL
    SELECT 'Grade 4' UNION ALL
    SELECT 'Grade 5' UNION ALL
    SELECT 'Grade 6' UNION ALL
    SELECT 'Grade 7' UNION ALL
    SELECT 'Grade 8'
) g;

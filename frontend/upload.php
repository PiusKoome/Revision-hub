<?php
require_once __DIR__ . "/../backend/config.php";
require_roles(["teacher", "admin"]);

$message = "";
$success = "";
$subject_message = "";
$subject_success = "";

function is_text_only(string $value): bool {
    return (bool)preg_match("/^[A-Za-z\\s.,'\"()\\-]+$/", $value);
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "add_subject") {
    $new_subject = trim($_POST["new_subject"] ?? "");
    $new_subject = preg_replace('/\s+/', ' ', $new_subject);

    if ($new_subject === "") {
        $subject_message = "Please enter a subject name.";
    } elseif (strlen($new_subject) > 120) {
        $subject_message = "Subject name is too long.";
    } else {
        $stmt = $conn->prepare("SELECT id, is_active FROM subjects WHERE LOWER(name) = LOWER(?) LIMIT 1");
        $stmt->bind_param("s", $new_subject);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($existing) {
            $subject_id = (int)$existing["id"];
            if ((int)$existing["is_active"] === 0) {
                $stmt = $conn->prepare("UPDATE subjects SET is_active = 1 WHERE id = ?");
                $stmt->bind_param("i", $subject_id);
                $stmt->execute();
                $stmt->close();
            }
            $subject_success = "Subject is already available.";
        } else {
            $stmt = $conn->prepare("INSERT INTO subjects (name, is_active) VALUES (?, 1)");
            $stmt->bind_param("s", $new_subject);
            if ($stmt->execute()) {
                $subject_id = (int)$conn->insert_id;
                $subject_success = "Subject added. You can now select it below.";
            } else {
                $subject_message = "Failed to add subject.";
            }
            $stmt->close();
        }

        if ($subject_message === "") {
            $subject_id = $subject_id ?? 0;
            if ($subject_id > 0) {
                $grades = get_allowed_grades();
                $stmt = $conn->prepare("INSERT IGNORE INTO subject_grades (subject_id, grade) VALUES (?, ?)");
                foreach ($grades as $grade) {
                    $stmt->bind_param("is", $subject_id, $grade);
                    $stmt->execute();
                }
                $stmt->close();
            }
        }
    }
} elseif ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST["title"] ?? "");
    $grade = trim($_POST["grade"] ?? "");
    $subject = trim($_POST["subject"] ?? "");
    $topic = trim($_POST["topic"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $material_type = trim($_POST["material_type"] ?? "");

    if ($title === "" || $subject === "" || $grade === "") {
        $message = "Title, grade, and subject are required.";
    } elseif (!is_text_only($title)) {
        $message = "Title must contain letters and spaces only.";
    } elseif ($description !== "" && !is_text_only($description)) {
        $message = "Description must contain letters and spaces only.";
    } elseif (!is_allowed_grade($grade)) {
        $message = "Please select a valid grade.";
    } elseif (!is_allowed_subject($subject)) {
        $message = "Please select one of the approved subjects.";
    } elseif (!is_subject_allowed_for_grade($grade, $subject)) {
        $message = "Selected subject is not available for the chosen grade.";
    } elseif (!is_allowed_material_type($material_type)) {
        $message = "Please select a valid material type.";
    } elseif (!isset($_FILES["file"])) {
        $message = "Please select a file to upload.";
    } else {
        $file = $_FILES["file"];
        if ($file["error"] !== UPLOAD_ERR_OK) {
            $message = "File upload failed. Please try again.";
        } else {
            $allowed = ["pdf", "docx", "pptx"];
            $original = basename($file["name"]);
            $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));

            if (!in_array($extension, $allowed, true)) {
                $message = "Unsupported file type. Please upload a PDF, DOCX, or PPTX file.";
            } else {
                if (!is_dir("uploads")) {
                    mkdir("uploads", 0775, true);
                }

                $safe_name = preg_replace('/[^A-Za-z0-9._-]/', '_', $original);
                $stored_name = time() . "_" . $safe_name;
                $destination = "uploads/" . $stored_name;

                if (move_uploaded_file($file["tmp_name"], $destination)) {
                    $stmt = $conn->prepare("INSERT INTO materials (title, grade, subject, topic, description, material_type, file_name, file_path, uploaded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $user_id = $_SESSION["user_id"];
                    $stmt->bind_param("ssssssssi", $title, $grade, $subject, $topic, $description, $material_type, $original, $destination, $user_id);

                    if ($stmt->execute()) {
                        $success = "Material uploaded successfully.";
                    } else {
                        $message = "Database error. Please try again.";
                    }
                    $stmt->close();
                } else {
                    $message = "Failed to save the uploaded file.";
                }
            }
        }
    }
}

$subjects = get_allowed_subjects();
$grades = get_allowed_grades();
$material_types = get_allowed_material_types();
$subjects_by_grade = [];
foreach ($grades as $grade_option) {
    $subjects_by_grade[$grade_option] = get_subjects_for_grade($grade_option);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Materials - Revision Hub</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="nav">
            <a class="pill" href="dashboard.php">Dashboard</a>
            <a class="pill" href="teacher_my_materials.php">My Materials</a>
            <a class="pill" href="materials.php">Revision Materials</a>
            <a class="pill" href="logout.php">Logout</a>
        </div>

        <h1>Upload Revision Materials</h1>
        <p class="muted">Share documents, notes, or past papers for students and parents.</p>

        <div class="card">
            <h2>Add Missing Subject</h2>
            <p class="muted">If a subject is not listed, add it here. It will be available for all grades (admin can refine later).</p>
            <?php if ($subject_message !== ""): ?>
                <div class="notice"><?php echo htmlspecialchars($subject_message); ?></div>
            <?php endif; ?>
            <?php if ($subject_success !== ""): ?>
                <div class="notice"><?php echo htmlspecialchars($subject_success); ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="action" value="add_subject">
                <label for="new_subject">New Subject Name</label>
                <input id="new_subject" name="new_subject" placeholder="e.g. Computer Studies" required>
                <button type="submit">Add Subject</button>
            </form>
        </div>

        <?php if ($message !== ""): ?>
            <div class="notice"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if ($success !== ""): ?>
            <div class="notice"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="card">
            <label for="title">Title</label>
            <input id="title" name="title" placeholder="Material title" pattern="[A-Za-z\\s.,'()\\-]+" title="Letters and spaces only." required>

            <label for="grade">Grade</label>
            <select id="grade" name="grade" required>
                <?php foreach ($grades as $option): ?>
                    <option value="<?php echo htmlspecialchars($option); ?>"><?php echo htmlspecialchars($option); ?></option>
                <?php endforeach; ?>
            </select>

            <label for="subject">Subject</label>
            <select id="subject" name="subject" required>
                <?php foreach ($subjects as $option): ?>
                    <option value="<?php echo htmlspecialchars($option); ?>"><?php echo htmlspecialchars($option); ?></option>
                <?php endforeach; ?>
            </select>

            <label for="topic">Topic</label>
            <input id="topic" name="topic" placeholder="Topic (optional)">

            <label for="description">Description</label>
            <textarea id="description" name="description" placeholder="Short description"></textarea>

            <label for="material_type">Material Type</label>
            <select id="material_type" name="material_type" required>
                <?php foreach ($material_types as $option): ?>
                    <option value="<?php echo htmlspecialchars($option); ?>"><?php echo htmlspecialchars($option); ?></option>
                <?php endforeach; ?>
            </select>

            <label for="file">File</label>
            <input id="file" name="file" type="file" accept=".pdf,.docx,.pptx" required>

            <button type="submit">Upload</button>
        </form>
    </div>

    <script>
    const subjectsByGrade = <?php echo json_encode($subjects_by_grade); ?>;
    const gradeSelect = document.getElementById("grade");
    const subjectSelect = document.getElementById("subject");

    function updateSubjects() {
        const grade = gradeSelect.value;
        const subjects = subjectsByGrade[grade] || [];
        const current = subjectSelect.value;
        subjectSelect.innerHTML = "";
        subjects.forEach((subject) => {
            const option = document.createElement("option");
            option.value = subject;
            option.textContent = subject;
            subjectSelect.appendChild(option);
        });
        if (subjects.includes(current)) {
            subjectSelect.value = current;
        }
    }

    gradeSelect.addEventListener("change", updateSubjects);
    updateSubjects();
    </script>
</body>
</html>

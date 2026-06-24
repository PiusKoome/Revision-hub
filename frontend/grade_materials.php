<?php
require_once __DIR__ . "/../backend/config.php";
require_login();

$role = $_SESSION["role"] ?? "";
if ($role !== "student" && $role !== "parent") {
    header("Location: materials.php");
    exit;
}

$grade = trim($_GET["grade"] ?? "");
$subject = trim($_GET["subject"] ?? "");
$topic = trim($_GET["topic"] ?? "");

if (!is_allowed_grade($grade)) {
    header("Location: grades.php");
    exit;
}

if (!is_subject_allowed_for_grade($grade, $subject)) {
    header("Location: grade_subjects.php?grade=" . urlencode($grade));
    exit;
}

if ($topic === "") {
    header("Location: grade_topics.php?grade=" . urlencode($grade) . "&subject=" . urlencode($subject));
    exit;
}

if (strcasecmp($topic, "General") === 0) {
    $stmt = $conn->prepare("
        SELECT m.id, m.title, m.description, m.material_type, m.file_name, m.file_path, m.uploaded_at, u.full_name
        FROM materials m
        JOIN users u ON m.uploaded_by = u.id
        WHERE m.grade = ? AND m.subject = ? AND (m.topic IS NULL OR TRIM(m.topic) = '')
        ORDER BY m.material_type ASC, m.uploaded_at DESC
    ");
    $stmt->bind_param("ss", $grade, $subject);
} else {
    $stmt = $conn->prepare("
        SELECT m.id, m.title, m.description, m.material_type, m.file_name, m.file_path, m.uploaded_at, u.full_name
        FROM materials m
        JOIN users u ON m.uploaded_by = u.id
        WHERE m.grade = ? AND m.subject = ? AND m.topic = ?
        ORDER BY m.material_type ASC, m.uploaded_at DESC
    ");
    $stmt->bind_param("sss", $grade, $subject, $topic);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($subject); ?> Materials - Revision Hub</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="nav">
            <a class="pill" href="grade_topics.php?grade=<?php echo urlencode($grade); ?>&subject=<?php echo urlencode($subject); ?>">Back</a>
            <a class="pill" href="logout.php">Logout</a>
        </div>

        <h1><?php echo htmlspecialchars($grade); ?> - <?php echo htmlspecialchars($subject); ?></h1>
        <p class="muted">Topic: <?php echo htmlspecialchars($topic); ?></p>

        <table class="grid">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Type</th>
                    <th>Description</th>
                    <th>Uploaded By</th>
                    <th>Date</th>
                    <th>Preview</th>
                    <th>Download</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows === 0): ?>
                    <tr>
                        <td colspan="7">No materials found for this topic.</td>
                    </tr>
                <?php else: ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row["title"]); ?></td>
                            <td><?php echo htmlspecialchars($row["material_type"]); ?></td>
                            <td><?php echo htmlspecialchars($row["description"] ?? ""); ?></td>
                            <td><?php echo htmlspecialchars($row["full_name"]); ?></td>
                            <td><?php echo htmlspecialchars(date("Y-m-d", strtotime($row["uploaded_at"]))); ?></td>
                            <td>
                                <a href="view_material.php?id=<?php echo (int)$row["id"]; ?>">View</a>
                            </td>
                            <td>
                                <a href="<?php echo htmlspecialchars($row["file_path"]); ?>" download>
                                    <?php echo htmlspecialchars($row["file_name"]); ?>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>

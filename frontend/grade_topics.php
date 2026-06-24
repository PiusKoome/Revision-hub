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

if (!is_allowed_grade($grade)) {
    header("Location: grades.php");
    exit;
}

if (!is_subject_allowed_for_grade($grade, $subject)) {
    header("Location: grade_subjects.php?grade=" . urlencode($grade));
    exit;
}

$stmt = $conn->prepare("
    SELECT IFNULL(NULLIF(TRIM(topic), ''), 'General') AS topic_name, COUNT(*) AS total
    FROM materials
    WHERE grade = ? AND subject = ?
    GROUP BY IFNULL(NULLIF(TRIM(topic), ''), 'General')
    ORDER BY topic_name ASC
");
$stmt->bind_param("ss", $grade, $subject);
$stmt->execute();
$result = $stmt->get_result();
$topics = [];
while ($row = $result->fetch_assoc()) {
    $topics[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($subject); ?> Topics - Revision Hub</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="nav">
            <a class="pill" href="grade_subjects.php?grade=<?php echo urlencode($grade); ?>">Back</a>
            <a class="pill" href="logout.php">Logout</a>
        </div>

        <h1><?php echo htmlspecialchars($grade); ?> - <?php echo htmlspecialchars($subject); ?></h1>
        <p class="muted">Select a topic to view notes and past papers.</p>

        <?php if (count($topics) === 0): ?>
            <div class="notice">No topics have been uploaded for this subject yet.</div>
        <?php else: ?>
            <table class="grid small-table">
                <thead>
                    <tr>
                        <th>Topic</th>
                        <th>Total Materials</th>
                        <th>Open</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topics as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row["topic_name"]); ?></td>
                            <td><?php echo (int)$row["total"]; ?></td>
                            <td>
                                <a href="grade_materials.php?grade=<?php echo urlencode($grade); ?>&subject=<?php echo urlencode($subject); ?>&topic=<?php echo urlencode($row["topic_name"]); ?>">
                                    View Materials
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>

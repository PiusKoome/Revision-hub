<?php
require_once __DIR__ . "/../backend/config.php";
require_login();

$role = $_SESSION["role"] ?? "";
if ($role !== "student" && $role !== "parent") {
    header("Location: materials.php");
    exit;
}

$grade = trim($_GET["grade"] ?? "");
if (!is_allowed_grade($grade)) {
    header("Location: grades.php");
    exit;
}

$subjects = get_subjects_for_grade($grade);
$totals = array_fill_keys($subjects, 0);

$stmt = $conn->prepare("SELECT subject, COUNT(*) AS total FROM materials WHERE grade = ? GROUP BY subject");
$stmt->bind_param("s", $grade);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    if (isset($totals[$row["subject"]])) {
        $totals[$row["subject"]] = (int)$row["total"];
    }
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($grade); ?> Subjects - Revision Hub</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="nav">
            <a class="pill" href="grades.php">Back</a>
            <a class="pill" href="logout.php">Logout</a>
        </div>

        <h1><?php echo htmlspecialchars($grade); ?> Subjects</h1>
        <p class="muted">Select a subject to view topics.</p>

        <table class="grid small-table">
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Total Materials</th>
                    <th>Open</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subjects as $subject): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($subject); ?></td>
                        <td><?php echo $totals[$subject]; ?></td>
                        <td><a href="grade_topics.php?grade=<?php echo urlencode($grade); ?>&subject=<?php echo urlencode($subject); ?>">View Topics</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>

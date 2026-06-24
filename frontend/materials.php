<?php
require_once __DIR__ . "/../backend/config.php";
require_login();

$role = $_SESSION["role"] ?? "";
if ($role === "student" || $role === "parent") {
    header("Location: grades.php");
    exit;
}

$subjects = get_allowed_subjects();
$totals = array_fill_keys($subjects, 0);
$result = $conn->query("SELECT subject, COUNT(*) AS total FROM materials GROUP BY subject");
while ($row = $result->fetch_assoc()) {
    if (isset($totals[$row["subject"]])) {
        $totals[$row["subject"]] = (int)$row["total"];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revision Materials - Revision Hub</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <div class="container">
        <div class="nav">
            <a class="pill" href="dashboard.php">Dashboard</a>
            <?php if (($_SESSION["role"] ?? "") === "teacher" || ($_SESSION["role"] ?? "") === "admin"): ?>
                <a class="pill" href="upload.php">Upload Materials</a>
            <?php endif; ?>
            <a class="pill" href="logout.php">Logout</a>
        </div>

        <h1>Subjects Dashboard</h1>
        <p class="muted">Choose a subject to view materials organized by topic.</p>

        <div class="card">
            <table class="grid">
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Total Materials</th>
                        <th>Open</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($subjects) === 0): ?>
                        <tr>
                            <td colspan="3">No subjects available.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($subjects as $subject): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($subject); ?></td>
                                <td><?php echo $totals[$subject] ?? 0; ?></td>
                                <td><a href="subject.php?subject=<?php echo urlencode($subject); ?>">View Dashboard</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

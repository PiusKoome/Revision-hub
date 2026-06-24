<?php
require_once __DIR__ . "/../backend/config.php";
require_login();

$role = $_SESSION["role"] ?? "";
if ($role !== "student" && $role !== "parent") {
    header("Location: materials.php");
    exit;
}

$grades = get_allowed_grades();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Grade - Revision Hub</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="nav">
            <a class="pill" href="dashboard.php">Back</a>
            <a class="pill" href="logout.php">Logout</a>
        </div>

        <h1>Select Your Grade</h1>
        <p class="muted">Choose your grade to view subjects.</p>

        <table class="grid small-table">
            <tbody>
                <?php foreach ($grades as $grade): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($grade); ?></td>
                        <td><a href="grade_subjects.php?grade=<?php echo urlencode($grade); ?>">View Subjects</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>

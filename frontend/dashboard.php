<?php
require_once __DIR__ . "/../backend/config.php";
require_login();

$role = $_SESSION["role"];
$name = $_SESSION["full_name"] ?? "User";
$grades = get_allowed_grades();
$subjects = get_allowed_subjects();
$admin_totals = [];
$materials_total = 0;

if ($role === "admin") {
    $result = $conn->query("SELECT role, COUNT(*) AS total FROM users GROUP BY role");
    while ($row = $result->fetch_assoc()) {
        $admin_totals[$row["role"]] = (int)$row["total"];
    }

    $result = $conn->query("SELECT COUNT(*) AS total FROM materials");
    if ($row = $result->fetch_assoc()) {
        $materials_total = (int)$row["total"];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Revision Hub</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <div class="container">
        <div class="nav">
            <a class="pill" href="dashboard.php">Dashboard</a>
            <a class="pill" href="materials.php">Revision Materials</a>
            <a class="pill" href="logout.php">Logout</a>
        </div>

        <h1>Welcome <?php echo htmlspecialchars($name); ?></h1>
        <p class="muted">Role: <?php echo htmlspecialchars(ucfirst($role)); ?></p>

        <?php if ($role === "student" || $role === "parent"): ?>
            <div class="card">
                <h2>Select Your Grade</h2>
                <p class="muted">Choose your grade to view subjects and topic-wise materials.</p>
                <table class="grid small-table">
                    <tbody>
                        <?php foreach ($grades as $grade): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($grade); ?></td>
                                <td><a href="grade_subjects.php?grade=<?php echo urlencode($grade); ?>">Open</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="card">
                <h2>Subjects</h2>
                <p class="muted">Open a subject dashboard to access topic-wise materials.</p>
                <table class="grid small-table">
                    <tbody>
                        <?php if (count($subjects) === 0): ?>
                            <tr>
                                <td colspan="2">No subjects available.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($subjects as $subject): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($subject); ?></td>
                                    <td><a href="subject.php?subject=<?php echo urlencode($subject); ?>">Open</a></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if ($role === "admin"): ?>
            <div class="card">
                <h2>Admin Panel</h2>
                <a href="admin_dashboard.php">Admin Dashboard</a><br>
                <a href="admin_subjects.php">Manage Subjects</a><br>
                <a href="admin_users.php">Manage Users</a><br>
                <a href="admin_reports.php">System Reports</a><br>
            </div>

            <div class="card">
                <h2>System Overview</h2>
                <p>Total Teachers: <?php echo $admin_totals["teacher"] ?? 0; ?></p>
                <p>Total Students: <?php echo $admin_totals["student"] ?? 0; ?></p>
                <p>Total Parents: <?php echo $admin_totals["parent"] ?? 0; ?></p>
                <p>Total Admins: <?php echo $admin_totals["admin"] ?? 0; ?></p>
                <p>Total Materials Uploaded: <?php echo $materials_total; ?></p>
                <a href="admin_reports.php">Open full reports</a>
            </div>
        <?php endif; ?>

        <?php if ($role === "teacher"): ?>
            <div class="card">
                <h2>Teacher Panel</h2>
                <a href="upload.php">Upload Revision Materials</a><br>
                <a href="teacher_my_materials.php">My Materials & Report</a><br>
                <a href="materials.php" target="_blank" rel="noopener">View All Materials</a><br>
            </div>
        <?php endif; ?>

        <?php if ($role === "student" || $role === "parent"): ?>
            <div class="card">
                <h2>Revision Materials</h2>
                <a href="materials.php">View Revision Materials</a><br>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

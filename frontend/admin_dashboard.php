<?php
require_once __DIR__ . "/../backend/config.php";
require_roles(["admin"]);

$user_totals = [];
$result = $conn->query("SELECT role, COUNT(*) AS total FROM users GROUP BY role");
while ($row = $result->fetch_assoc()) {
    $user_totals[$row["role"]] = (int)$row["total"];
}

$materials_total = 0;
$result = $conn->query("SELECT COUNT(*) AS total FROM materials");
if ($row = $result->fetch_assoc()) {
    $materials_total = (int)$row["total"];
}

$recent = $conn->query("SELECT m.title, m.grade, m.subject, m.material_type, m.uploaded_at, u.full_name FROM materials m LEFT JOIN users u ON m.uploaded_by = u.id ORDER BY m.uploaded_at DESC LIMIT 8");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Revision Hub</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="nav">
            <a class="pill" href="dashboard.php">Dashboard</a>
            <a class="pill" href="admin_subjects.php">Manage Subjects</a>
            <a class="pill" href="admin_users.php">Manage Users</a>
            <a class="pill" href="admin_reports.php">Reports</a>
            <a class="pill" href="logout.php">Logout</a>
        </div>

        <h1>Admin Dashboard</h1>
        <p class="muted">Overview of users, materials, and recent uploads.</p>

        <div class="card">
            <h2>User Overview</h2>
            <p>Total Teachers: <?php echo $user_totals["teacher"] ?? 0; ?></p>
            <p>Total Students: <?php echo $user_totals["student"] ?? 0; ?></p>
            <p>Total Parents: <?php echo $user_totals["parent"] ?? 0; ?></p>
            <p>Total Admins: <?php echo $user_totals["admin"] ?? 0; ?></p>
        </div>

        <div class="card">
            <h2>Materials Overview</h2>
            <p>Total Materials Uploaded: <?php echo $materials_total; ?></p>
            <div class="actions">
                <a href="admin_subjects.php">Add Subject</a><br>
                <a href="materials.php">View Materials</a><br>
                <a href="upload.php">Upload New Material</a>
            </div>
        </div>

        <div class="card">
            <h2>Recent Uploads</h2>
            <table class="grid small-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Grade</th>
                        <th>Subject</th>
                        <th>Type</th>
                        <th>Uploaded By</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent->num_rows === 0): ?>
                        <tr>
                            <td colspan="6">No uploads yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php while ($row = $recent->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row["title"]); ?></td>
                                <td><?php echo htmlspecialchars($row["grade"]); ?></td>
                                <td><?php echo htmlspecialchars($row["subject"]); ?></td>
                                <td><?php echo htmlspecialchars($row["material_type"]); ?></td>
                                <td><?php echo htmlspecialchars($row["full_name"] ?? "Unknown"); ?></td>
                                <td><?php echo htmlspecialchars(date("Y-m-d", strtotime($row["uploaded_at"]))); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

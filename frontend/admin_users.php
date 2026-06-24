<?php
require_once __DIR__ . "/../backend/config.php";
require_roles(["admin"]);

$message = "";
$roles = ["admin", "teacher", "student", "parent"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["delete_user_id"])) {
        $user_id = (int)($_POST["delete_user_id"] ?? 0);

        if ($user_id <= 0) {
            $message = "Invalid request.";
        } elseif ($user_id === (int)$_SESSION["user_id"]) {
            $message = "You cannot delete your own account.";
        } else {
            $stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $target = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$target) {
                $message = "User not found.";
            } elseif ($target["role"] === "admin") {
                $result = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role = 'admin'");
                $admin_total = (int)($result->fetch_assoc()["total"] ?? 0);
                if ($admin_total <= 1) {
                    $message = "You must keep at least one admin account.";
                }
            }

            if ($message === "") {
                $stmt = $conn->prepare("SELECT file_path FROM materials WHERE uploaded_by = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $files = $stmt->get_result();
                $stmt->close();

                $uploads_root = realpath(__DIR__ . "/uploads");
                while ($file = $files->fetch_assoc()) {
                    $relative_path = ltrim((string)$file["file_path"], "/\\");
                    $candidate = realpath(__DIR__ . "/" . $relative_path);
                    if ($uploads_root && $candidate && stripos($candidate, $uploads_root) === 0) {
                        @unlink($candidate);
                    }
                }

                $stmt = $conn->prepare("DELETE FROM materials WHERE uploaded_by = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $stmt->close();

                $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                if ($stmt->execute()) {
                    $message = "User deleted.";
                } else {
                    $message = "Failed to delete user.";
                }
                $stmt->close();
            }
        }
    } else {
        $user_id = (int)($_POST["user_id"] ?? 0);
        $new_role = $_POST["role"] ?? "";

        if ($user_id <= 0 || !in_array($new_role, $roles, true)) {
            $message = "Invalid request.";
        } elseif ($user_id === (int)$_SESSION["user_id"]) {
            $message = "You cannot change your own role.";
        } else {
            $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->bind_param("si", $new_role, $user_id);
            if ($stmt->execute()) {
                $message = "User role updated.";
            } else {
                $message = "Failed to update user role.";
            }
            $stmt->close();
        }
    }
}

$result = $conn->query("SELECT id, full_name, email, role, created_at FROM users ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Revision Hub</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="nav">
            <a class="pill" href="dashboard.php">Dashboard</a>
            <a class="pill" href="admin_dashboard.php">Admin Dashboard</a>
            <a class="pill" href="admin_subjects.php">Manage Subjects</a>
            <a class="pill" href="admin_reports.php">Reports</a>
            <a class="pill" href="logout.php">Logout</a>
        </div>

        <h1>Manage Users</h1>
        <p class="muted">Update roles to control access for teachers, students, parents, and administrators.</p>

        <?php if ($message !== ""): ?>
            <div class="notice"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <table class="grid">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Joined</th>
                    <th>Update</th>
                    <th>Delete</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row["full_name"]); ?></td>
                        <td><?php echo htmlspecialchars($row["email"]); ?></td>
                        <td><?php echo htmlspecialchars(ucfirst($row["role"])); ?></td>
                        <td><?php echo htmlspecialchars(date("Y-m-d", strtotime($row["created_at"]))); ?></td>
                        <td>
                            <?php if ((int)$row["id"] !== (int)$_SESSION["user_id"]): ?>
                                <form method="POST">
                                    <input type="hidden" name="user_id" value="<?php echo (int)$row["id"]; ?>">
                                    <select name="role">
                                        <?php foreach ($roles as $role): ?>
                                            <option value="<?php echo $role; ?>" <?php echo $row["role"] === $role ? "selected" : ""; ?>>
                                                <?php echo ucfirst($role); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit">Save</button>
                                </form>
                            <?php else: ?>
                                <span class="muted">Current Admin</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ((int)$row["id"] !== (int)$_SESSION["user_id"]): ?>
                                <form class="inline-form" method="POST" onsubmit="return confirm('Delete this user and all their materials? This cannot be undone.');">
                                    <input type="hidden" name="delete_user_id" value="<?php echo (int)$row["id"]; ?>">
                                    <button type="submit" class="danger">Delete</button>
                                </form>
                            <?php else: ?>
                                <span class="muted">Not allowed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>

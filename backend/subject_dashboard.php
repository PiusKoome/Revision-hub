<?php
require_once __DIR__ . "/config.php";
require_login();

$role = $_SESSION["role"] ?? "";
if ($role === "student" || $role === "parent") {
    header("Location: " . frontend_url("grades.php"));
    exit;
}

$subject = $subject ?? "";
if (!is_allowed_subject($subject)) {
    header("Location: " . frontend_url("materials.php"));
    exit;
}

$message = "";
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_material_id"])) {
    $material_id = (int)($_POST["delete_material_id"] ?? 0);
    $user_id = (int)($_SESSION["user_id"] ?? 0);
    $can_manage_all = $role === "admin";

    if ($material_id <= 0) {
        $message = "Invalid request.";
    } else {
        $stmt = $conn->prepare("SELECT id, file_path, uploaded_by FROM materials WHERE id = ? AND subject = ?");
        $stmt->bind_param("is", $material_id, $subject);
        $stmt->execute();
        $material = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$material) {
            $message = "Material not found.";
        } elseif (!$can_manage_all && (int)$material["uploaded_by"] !== $user_id) {
            $message = "You can only delete your own uploads.";
        } else {
            $stmt = $conn->prepare("DELETE FROM materials WHERE id = ?");
            $stmt->bind_param("i", $material_id);
            if ($stmt->execute()) {
                $uploads_root = realpath(__DIR__ . "/../frontend/uploads");
                $relative_path = ltrim((string)$material["file_path"], "/\\");
                $candidate = realpath(__DIR__ . "/../frontend/" . $relative_path);
                if ($uploads_root && $candidate && stripos($candidate, $uploads_root) === 0) {
                    @unlink($candidate);
                }
                $message = "Material deleted.";
            } else {
                $message = "Failed to delete material.";
            }
            $stmt->close();
        }
    }
}

$stmt = $conn->prepare("
    SELECT m.id, m.title, m.topic, m.description, m.file_name, m.file_path, m.uploaded_at, m.uploaded_by, u.full_name
    FROM materials m
    JOIN users u ON m.uploaded_by = u.id
    WHERE m.subject = ?
    ORDER BY m.topic ASC, m.uploaded_at DESC
");
$stmt->bind_param("s", $subject);
$stmt->execute();
$result = $stmt->get_result();

$topics = [];
while ($row = $result->fetch_assoc()) {
    $topic = trim($row["topic"] ?? "");
    if ($topic === "") {
        $topic = "General";
    }
    if (!isset($topics[$topic])) {
        $topics[$topic] = [];
    }
    $topics[$topic][] = $row;
}
ksort($topics, SORT_NATURAL | SORT_FLAG_CASE);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($subject); ?> Dashboard - Revision Hub</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="nav">
            <a class="pill" href="dashboard.php">Dashboard</a>
            <a class="pill" href="materials.php">Subjects</a>
            <?php if (($_SESSION["role"] ?? "") === "teacher" || ($_SESSION["role"] ?? "") === "admin"): ?>
                <a class="pill" href="upload.php">Upload Materials</a>
            <?php endif; ?>
            <a class="pill" href="logout.php">Logout</a>
        </div>

        <h1><?php echo htmlspecialchars($subject); ?> Dashboard</h1>
        <p class="muted">Materials are arranged by topic for easy access.</p>

        <?php if ($message !== ""): ?>
            <div class="notice"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if (count($topics) === 0): ?>
            <div class="notice">No materials have been uploaded for this subject yet.</div>
        <?php else: ?>
            <?php foreach ($topics as $topic => $items): ?>
                <div class="card">
                    <h2><?php echo htmlspecialchars($topic); ?></h2>
                    <table class="grid">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Description</th>
                                <th>Uploaded By</th>
                                <th>Date</th>
                                <th>Preview</th>
                                <th>Download</th>
                                <?php if ($role === "teacher" || $role === "admin"): ?>
                                    <th>Delete</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $row): ?>
                                <?php
                                $can_delete = $role === "admin" || ($role === "teacher" && (int)$row["uploaded_by"] === (int)($_SESSION["user_id"] ?? 0));
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row["title"]); ?></td>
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
                                    <?php if ($role === "teacher" || $role === "admin"): ?>
                                        <td>
                                            <?php if ($can_delete): ?>
                                                <form class="inline-form" method="POST" onsubmit="return confirm('Delete this material? This cannot be undone.');">
                                                    <input type="hidden" name="delete_material_id" value="<?php echo (int)$row["id"]; ?>">
                                                    <button type="submit" class="danger">Delete</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="muted">Not yours</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>

<?php
require_once __DIR__ . "/../backend/config.php";
require_login();

$material_id = (int)($_GET["id"] ?? 0);
if ($material_id <= 0) {
    header("Location: dashboard.php");
    exit;
}

$stmt = $conn->prepare("SELECT m.*, u.full_name FROM materials m LEFT JOIN users u ON m.uploaded_by = u.id WHERE m.id = ?");
$stmt->bind_param("i", $material_id);
$stmt->execute();
$material = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$material) {
    header("Location: dashboard.php");
    exit;
}

$relative_path = ltrim((string)$material["file_path"], "/\\");
$uploads_root = realpath(__DIR__ . "/uploads");
$absolute = realpath(__DIR__ . "/" . $relative_path);
$file_exists = $uploads_root && $absolute && stripos($absolute, $uploads_root) === 0 && file_exists($absolute);

$topic_label = trim((string)($material["topic"] ?? ""));
if ($topic_label === "") {
    $topic_label = "General";
}

$ext = strtolower(pathinfo($absolute ?? "", PATHINFO_EXTENSION));
$preview_type = "none";
$preview_error = "";
$preview_text = "";

if (!$file_exists) {
    $preview_error = "File not found on server.";
} elseif (in_array($ext, ["pdf"], true)) {
    $preview_type = "pdf";
} elseif (in_array($ext, ["png", "jpg", "jpeg", "gif", "webp"], true)) {
    $preview_type = "image";
} elseif (in_array($ext, ["txt", "csv"], true)) {
    $preview_type = "text";
    $size = filesize($absolute);
    if ($size !== false && $size <= 1024 * 1024) {
        $preview_text = file_get_contents($absolute);
    } else {
        $preview_type = "none";
        $preview_error = "Text file is too large to preview.";
    }
} else {
    $preview_error = "Preview is not available for this file type.";
}

$back = $_SERVER["HTTP_REFERER"] ?? "dashboard.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preview Material - Revision Hub</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="nav">
            <a class="pill" href="<?php echo htmlspecialchars($back); ?>">Back</a>
            <a class="pill" href="dashboard.php">Dashboard</a>
            <a class="pill" href="logout.php">Logout</a>
        </div>

        <h1><?php echo htmlspecialchars($material["title"]); ?></h1>
        <p class="muted">
            Grade: <?php echo htmlspecialchars($material["grade"]); ?>
            | Subject: <?php echo htmlspecialchars($material["subject"]); ?>
            | Topic: <?php echo htmlspecialchars($topic_label); ?>
            | Type: <?php echo htmlspecialchars($material["material_type"]); ?>
        </p>
        <p class="muted">Uploaded by <?php echo htmlspecialchars($material["full_name"] ?? "Unknown"); ?> on <?php echo htmlspecialchars(date("Y-m-d", strtotime($material["uploaded_at"]))); ?></p>

        <?php if (!empty($material["description"])): ?>
            <div class="card">
                <?php echo nl2br(htmlspecialchars($material["description"])); ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <h2>Preview</h2>
            <?php if ($preview_type === "pdf"): ?>
                <iframe class="preview-frame" src="<?php echo htmlspecialchars($material["file_path"]); ?>"></iframe>
            <?php elseif ($preview_type === "image"): ?>
                <img class="preview-image" src="<?php echo htmlspecialchars($material["file_path"]); ?>" alt="Preview">
            <?php elseif ($preview_type === "text"): ?>
                <pre class="preview-text"><?php echo htmlspecialchars($preview_text); ?></pre>
            <?php else: ?>
                <div class="notice"><?php echo htmlspecialchars($preview_error); ?></div>
            <?php endif; ?>

            <div class="actions">
                <a href="<?php echo htmlspecialchars($material["file_path"]); ?>" download>Download file</a>
            </div>
        </div>
    </div>
</body>
</html>

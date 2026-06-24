<?php
require_once __DIR__ . "/../backend/config.php";
require_roles(["teacher", "admin"]);

$user_id = (int)($_SESSION["user_id"] ?? 0);

function normalize_date(string $value): string {
    $value = trim($value);
    if ($value === "") {
        return "";
    }
    $dt = DateTime::createFromFormat("Y-m-d", $value);
    return ($dt && $dt->format("Y-m-d") === $value) ? $value : "";
}

function build_filters(int $user_id, string $from, string $to): array {
    $where = "uploaded_by = ?";
    $types = "i";
    $values = [$user_id];

    if ($from !== "") {
        $where .= " AND uploaded_at >= ?";
        $types .= "s";
        $values[] = $from . " 00:00:00";
    }

    if ($to !== "") {
        $where .= " AND uploaded_at <= ?";
        $types .= "s";
        $values[] = $to . " 23:59:59";
    }

    return [$where, $types, $values];
}

$from = normalize_date($_GET["from"] ?? "");
$to = normalize_date($_GET["to"] ?? "");
$order = strtolower($_GET["order"] ?? "desc");
$order = $order === "asc" ? "asc" : "desc";

[$where, $types, $values] = build_filters($user_id, $from, $to);

if (isset($_GET["download"]) && $_GET["download"] === "csv") {
    header("Content-Type: text/csv");
    header("Content-Disposition: attachment; filename=\"my_materials_report.csv\"");

    $output = fopen("php://output", "w");
    fputcsv($output, ["Title", "Grade", "Subject", "Topic", "Type", "Uploaded At", "File Name"]);

    $stmt = $conn->prepare("SELECT title, grade, subject, topic, material_type, uploaded_at, file_name FROM materials WHERE {$where} ORDER BY uploaded_at {$order}");
    $stmt->bind_param($types, ...$values);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $topic = trim((string)($row["topic"] ?? ""));
        if ($topic === "") {
            $topic = "General";
        }
        fputcsv($output, [
            $row["title"],
            $row["grade"],
            $row["subject"],
            $topic,
            $row["material_type"],
            $row["uploaded_at"],
            $row["file_name"],
        ]);
    }
    $stmt->close();
    fclose($output);
    exit;
}

$total = 0;
$by_type = [];
$by_subject = [];
$by_date = [];
$date_labels = [];
$date_counts = [];

$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM materials WHERE {$where}");
$stmt->bind_param($types, ...$values);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $total = (int)$row["total"];
}
$stmt->close();

$stmt = $conn->prepare("SELECT material_type, COUNT(*) AS total FROM materials WHERE {$where} GROUP BY material_type");
$stmt->bind_param($types, ...$values);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $by_type[$row["material_type"]] = (int)$row["total"];
}
$stmt->close();

$stmt = $conn->prepare("SELECT subject, COUNT(*) AS total FROM materials WHERE {$where} GROUP BY subject ORDER BY subject ASC");
$stmt->bind_param($types, ...$values);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $by_subject[$row["subject"]] = (int)$row["total"];
}
$stmt->close();

$stmt = $conn->prepare("SELECT DATE(uploaded_at) AS upload_date, COUNT(*) AS total FROM materials WHERE {$where} GROUP BY DATE(uploaded_at) ORDER BY upload_date {$order}");
$stmt->bind_param($types, ...$values);
$stmt->execute();
$result_dates = $stmt->get_result();
while ($row = $result_dates->fetch_assoc()) {
    $by_date[$row["upload_date"]] = (int)$row["total"];
}
$stmt->close();

foreach ($by_date as $date => $count) {
    $date_labels[] = $date;
    $date_counts[] = $count;
}

$stmt = $conn->prepare("SELECT id, title, grade, subject, topic, material_type, file_name, file_path, uploaded_at FROM materials WHERE {$where} ORDER BY uploaded_at {$order}");
$stmt->bind_param($types, ...$values);
$stmt->execute();
$result = $stmt->get_result();

$query = http_build_query([
    "from" => $from,
    "to" => $to,
    "order" => $order,
]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Materials - Revision Hub</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="nav">
            <a class="pill" href="dashboard.php">Dashboard</a>
            <a class="pill" href="upload.php">Upload Materials</a>
            <a class="pill" href="materials.php" target="_blank" rel="noopener">All Materials</a>
            <a class="pill" href="logout.php">Logout</a>
        </div>

        <h1>My Uploaded Materials</h1>
        <p class="muted">Your personal uploads and report summary.</p>

        <form method="GET" class="card filter-form">
            <div>
                <label for="from">From Date</label>
                <input id="from" name="from" type="date" value="<?php echo htmlspecialchars($from); ?>">
            </div>
            <div>
                <label for="to">To Date</label>
                <input id="to" name="to" type="date" value="<?php echo htmlspecialchars($to); ?>">
            </div>
            <div>
                <label for="order">Sort by Date</label>
                <select id="order" name="order">
                    <option value="desc" <?php echo $order === "desc" ? "selected" : ""; ?>>Newest first</option>
                    <option value="asc" <?php echo $order === "asc" ? "selected" : ""; ?>>Oldest first</option>
                </select>
            </div>
            <div class="filter-actions">
                <button type="submit">Apply</button>
                <a class="pill" href="teacher_my_materials.php">Reset</a>
            </div>
        </form>

        <div class="card">
            <h2>Report Summary</h2>
            <?php if ($from !== "" || $to !== ""): ?>
                <p class="muted">
                    Showing results
                    <?php if ($from !== ""): ?>from <?php echo htmlspecialchars($from); ?><?php endif; ?>
                    <?php if ($to !== ""): ?>to <?php echo htmlspecialchars($to); ?><?php endif; ?>
                </p>
            <?php endif; ?>
            <p>Total uploads: <?php echo $total; ?></p>
            <p>Notes: <?php echo $by_type["Notes"] ?? 0; ?></p>
            <p>Past Papers: <?php echo $by_type["PastPapers"] ?? 0; ?></p>
            <p><a href="teacher_my_materials.php?download=csv&<?php echo htmlspecialchars($query); ?>">Download CSV report</a></p>
        </div>

        <div class="card">
            <h2>Uploads by Subject</h2>
            <?php if (count($by_subject) === 0): ?>
                <p class="muted">No uploads yet.</p>
            <?php else: ?>
                <table class="grid small-table">
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($by_subject as $subject => $count): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($subject); ?></td>
                                <td><?php echo $count; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>Uploads by Date</h2>
            <?php if (count($by_date) === 0): ?>
                <p class="muted">No uploads yet.</p>
            <?php else: ?>
                <table class="grid small-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($by_date as $date => $count): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($date); ?></td>
                                <td><?php echo $count; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>Progress Chart</h2>
            <?php if (count($by_date) === 0): ?>
                <p class="muted">No uploads yet.</p>
            <?php else: ?>
                <canvas id="uploadsChart" class="chart-canvas" width="900" height="360"></canvas>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>My Materials</h2>
            <table class="grid">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Grade</th>
                        <th>Subject</th>
                        <th>Topic</th>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Preview</th>
                        <th>Download</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows === 0): ?>
                        <tr>
                            <td colspan="8">You have not uploaded any materials yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <?php
                            $topic_label = trim((string)($row["topic"] ?? ""));
                            if ($topic_label === "") {
                                $topic_label = "General";
                            }
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row["title"]); ?></td>
                                <td><?php echo htmlspecialchars($row["grade"]); ?></td>
                                <td><?php echo htmlspecialchars($row["subject"]); ?></td>
                                <td><?php echo htmlspecialchars($topic_label); ?></td>
                                <td><?php echo htmlspecialchars($row["material_type"]); ?></td>
                                <td><?php echo htmlspecialchars(date("Y-m-d", strtotime($row["uploaded_at"]))); ?></td>
                                <td><a href="view_material.php?id=<?php echo (int)$row["id"]; ?>">View</a></td>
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
    </div>

    <?php if (count($by_date) > 0): ?>
    <script>
    const chartLabels = <?php echo json_encode($date_labels); ?>;
    const chartCounts = <?php echo json_encode($date_counts); ?>;

    const canvas = document.getElementById("uploadsChart");
    const ctx = canvas.getContext("2d");
    const padding = 40;
    const width = canvas.width - padding * 2;
    const height = canvas.height - padding * 2;

    const maxValue = Math.max(...chartCounts, 1);
    const barWidth = width / chartCounts.length;

    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = "#f7efe2";
    ctx.fillRect(0, 0, canvas.width, canvas.height);

    ctx.strokeStyle = "#d8cbb8";
    ctx.lineWidth = 1;
    ctx.beginPath();
    ctx.moveTo(padding, padding);
    ctx.lineTo(padding, padding + height);
    ctx.lineTo(padding + width, padding + height);
    ctx.stroke();

    ctx.font = "12px 'Source Sans 3', sans-serif";
    ctx.fillStyle = "#5a677a";

    chartCounts.forEach((count, index) => {
        const barHeight = (count / maxValue) * (height - 10);
        const x = padding + index * barWidth + 8;
        const y = padding + height - barHeight;
        const barActualWidth = Math.max(barWidth - 16, 10);

        ctx.fillStyle = "#b3541e";
        ctx.fillRect(x, y, barActualWidth, barHeight);

        ctx.fillStyle = "#1f2a44";
        ctx.fillText(String(count), x, y - 6);

        const label = chartLabels[index] || "";
        ctx.save();
        ctx.translate(x + barActualWidth / 2, padding + height + 12);
        ctx.rotate(-0.4);
        ctx.fillStyle = "#5a677a";
        ctx.fillText(label, -label.length * 3, 0);
        ctx.restore();
    });
    </script>
    <?php endif; ?>
</body>
</html>

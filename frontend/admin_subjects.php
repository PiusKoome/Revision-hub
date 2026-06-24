<?php
require_once __DIR__ . "/../backend/config.php";
require_roles(["admin"]);

$message = "";
$grades = get_allowed_grades();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";

    if ($action === "add") {
        $name = trim($_POST["name"] ?? "");
        $name = preg_replace('/\s+/', ' ', $name);

        if ($name === "") {
            $message = "Please enter a subject name.";
        } elseif (strlen($name) > 120) {
            $message = "Subject name is too long.";
        } else {
            $stmt = $conn->prepare("SELECT id FROM subjects WHERE LOWER(name) = LOWER(?) LIMIT 1");
            $stmt->bind_param("s", $name);
            $stmt->execute();
            $existing = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($existing) {
                $message = "Subject already exists.";
            } else {
                $stmt = $conn->prepare("INSERT INTO subjects (name, is_active) VALUES (?, 1)");
                $stmt->bind_param("s", $name);
                if ($stmt->execute()) {
                    $subject_id = (int)$conn->insert_id;
                    if ($subject_id === 0) {
                        $stmt = $conn->prepare("SELECT id FROM subjects WHERE LOWER(name) = LOWER(?) LIMIT 1");
                        $stmt->bind_param("s", $name);
                        $stmt->execute();
                        $row = $stmt->get_result()->fetch_assoc();
                        $subject_id = (int)($row["id"] ?? 0);
                        $stmt->close();
                    }

                    if ($subject_id > 0) {
                        $stmt = $conn->prepare("INSERT IGNORE INTO subject_grades (subject_id, grade) VALUES (?, ?)");
                        foreach ($grades as $grade) {
                            $stmt->bind_param("is", $subject_id, $grade);
                            $stmt->execute();
                        }
                        $stmt->close();
                    }

                    $message = "Subject added.";
                } else {
                    $message = "Failed to add subject.";
                }
                $stmt->close();
            }
        }
    } elseif ($action === "toggle") {
        $subject_id = (int)($_POST["subject_id"] ?? 0);
        $new_status = (int)($_POST["is_active"] ?? 0) === 1 ? 1 : 0;

        if ($subject_id > 0) {
            $stmt = $conn->prepare("UPDATE subjects SET is_active = ? WHERE id = ?");
            $stmt->bind_param("ii", $new_status, $subject_id);
            if ($stmt->execute()) {
                $message = $new_status === 1 ? "Subject activated." : "Subject deactivated.";
            } else {
                $message = "Failed to update subject.";
            }
            $stmt->close();
        }
    } elseif ($action === "update_grades") {
        $subject_id = (int)($_POST["subject_id"] ?? 0);
        $selected = $_POST["grades"] ?? [];

        if ($subject_id > 0) {
            $stmt = $conn->prepare("DELETE FROM subject_grades WHERE subject_id = ?");
            $stmt->bind_param("i", $subject_id);
            $stmt->execute();
            $stmt->close();

            if (is_array($selected)) {
                $stmt = $conn->prepare("INSERT IGNORE INTO subject_grades (subject_id, grade) VALUES (?, ?)");
                foreach ($selected as $grade) {
                    if (is_allowed_grade($grade)) {
                        $stmt->bind_param("is", $subject_id, $grade);
                        $stmt->execute();
                    }
                }
                $stmt->close();
            }

            $message = "Grade visibility updated.";
        }
    }
}

$subjects = [];
$result = $conn->query("SELECT id, name, is_active, created_at FROM subjects ORDER BY name ASC");
while ($row = $result->fetch_assoc()) {
    $subjects[] = $row;
}

$grade_map = [];
$result = $conn->query("SELECT subject_id, grade FROM subject_grades");
while ($row = $result->fetch_assoc()) {
    $grade_map[(int)$row["subject_id"]][] = $row["grade"];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Subjects - Revision Hub</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="nav">
            <a class="pill" href="dashboard.php">Dashboard</a>
            <a class="pill" href="admin_dashboard.php">Admin Dashboard</a>
            <a class="pill" href="admin_users.php">Manage Users</a>
            <a class="pill" href="admin_reports.php">Reports</a>
            <a class="pill" href="logout.php">Logout</a>
        </div>

        <h1>Manage Subjects</h1>
        <p class="muted">Add new subjects so they appear across the system.</p>

        <?php if ($message !== ""): ?>
            <div class="notice"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form method="POST" class="card">
            <input type="hidden" name="action" value="add">
            <label for="name">New Subject Name</label>
            <input id="name" name="name" placeholder="e.g. Computer Studies" required>
            <button type="submit">Add Subject</button>
        </form>

        <div class="card">
            <h2>Current Subjects</h2>
            <?php if (count($subjects) === 0): ?>
                <p class="muted">No subjects yet.</p>
            <?php else: ?>
                <table class="grid small-table">
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Status</th>
                            <th>Grades</th>
                            <th>Update Grades</th>
                            <th>Added On</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($subjects as $subject): ?>
                            <?php $subject_grades = $grade_map[(int)$subject["id"]] ?? []; ?>
                            <tr>
                                <td><?php echo htmlspecialchars($subject["name"]); ?></td>
                                <td><?php echo ((int)$subject["is_active"] === 1) ? "Active" : "Inactive"; ?></td>
                                <td><?php echo htmlspecialchars(implode(", ", $subject_grades)); ?></td>
                                <td>
                                    <form method="POST" class="grade-form">
                                        <input type="hidden" name="action" value="update_grades">
                                        <input type="hidden" name="subject_id" value="<?php echo (int)$subject["id"]; ?>">
                                        <?php foreach ($grades as $grade): ?>
                                            <label class="checkbox">
                                                <input type="checkbox" name="grades[]" value="<?php echo htmlspecialchars($grade); ?>" <?php echo in_array($grade, $subject_grades, true) ? "checked" : ""; ?>>
                                                <?php echo htmlspecialchars($grade); ?>
                                            </label>
                                        <?php endforeach; ?>
                                        <button type="submit">Save</button>
                                    </form>
                                </td>
                                <td><?php echo htmlspecialchars(date("Y-m-d", strtotime($subject["created_at"]))); ?></td>
                                <td>
                                    <?php $confirm = ((int)$subject["is_active"] === 1) ? "Deactivate this subject? Students will no longer see it." : "Activate this subject? It will be visible again."; ?>
                                    <form method="POST" class="inline-form" onsubmit="return confirm('<?php echo htmlspecialchars($confirm, ENT_QUOTES); ?>');">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="subject_id" value="<?php echo (int)$subject["id"]; ?>">
                                        <input type="hidden" name="is_active" value="<?php echo ((int)$subject["is_active"] === 1) ? 0 : 1; ?>">
                                        <?php if ((int)$subject["is_active"] === 1): ?>
                                            <button type="submit" class="danger">Deactivate</button>
                                        <?php else: ?>
                                            <button type="submit">Activate</button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

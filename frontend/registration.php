<?php
require_once __DIR__ . "/../backend/config.php";

if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}

$message = "";
$roles = ["teacher", "student", "parent"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $full_name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $role = $_POST["role"] ?? "";

    if ($full_name === "" || $email === "" || $password === "") {
        $message = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
    } elseif (!in_array($role, $roles, true)) {
        $message = "Please choose a valid role.";
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $exists = $check->get_result()->num_rows > 0;
        $check->close();

        if ($exists) {
            $message = "An account with this email already exists.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $full_name, $email, $hash, $role);
            if ($stmt->execute()) {
                header("Location: index.php");
                exit;
            }
            $message = "Registration failed. Please try again.";
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Revision Hub</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h1>Register</h1>
        <p class="muted">Create your account to access the Revision Hub resources.</p>

        <?php if ($message !== ""): ?>
            <div class="notice"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form method="POST" class="card">
            <label for="full_name">Full Name</label>
            <input id="full_name" name="full_name" placeholder="Full Name" required>

            <label for="email">Email</label>
            <input id="email" name="email" type="email" placeholder="Email" required>

            <label for="password">Password</label>
            <input id="password" name="password" type="password" placeholder="Password" required>

            <label for="role">Role</label>
            <select id="role" name="role" required>
                <option value="teacher">Teacher</option>
                <option value="student">Student</option>
                <option value="parent">Parent</option>
            </select>

            <button type="submit">Register</button>
        </form>

        <p class="muted">Already have an account? <a href="index.php">Login here</a></p>
        <p class="muted"><a href="home.php">Back to home</a></p>
    </div>
</body>
</html>

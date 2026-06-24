<?php
require_once __DIR__ . "/../backend/config.php";

if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        $message = "Please provide both email and password.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
    } else {
        $stmt = $conn->prepare("SELECT id, full_name, email, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user["password"])) {
            $_SESSION["user_id"] = $user["id"];
            $_SESSION["full_name"] = $user["full_name"];
            $_SESSION["email"] = $user["email"];
            $_SESSION["role"] = $user["role"];
            header("Location: dashboard.php");
            exit;
        }

        $message = "Invalid email or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Revision Hub</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="cover">
            <p class="caps">Revision Hub System</p>
            <h1>Login</h1>
            <p class="muted">Access revision materials and past papers from one secure place.</p>
        </div>

        <?php if ($message !== ""): ?>
            <div class="notice"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form method="POST" class="card">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" placeholder="Email" required>

            <label for="password">Password</label>
            <input id="password" name="password" type="password" placeholder="Password" required>

            <button type="submit">Login</button>
        </form>

        <p class="muted">Don't have an account? <a href="registration.php">Register here</a></p>
        <p class="muted"><a href="forgot_password.php">Forgot password?</a></p>
        <p class="muted"><a href="home.php">Back to home</a></p>
    </div>
</body>
</html>

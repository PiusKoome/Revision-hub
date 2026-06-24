<?php
require_once __DIR__ . "/../backend/config.php";

$message = "";
$success = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $code = trim($_POST["code"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm = $_POST["confirm_password"] ?? "";

    if ($email === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
    } elseif ($code === "" || !ctype_digit($code)) {
        $message = "Please enter the reset code you received.";
    } elseif (strlen($password) < 6) {
        $message = "Password must be at least 6 characters long.";
    } elseif ($password !== $confirm) {
        $message = "Passwords do not match.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user) {
            $message = "Invalid email or reset code.";
        } else {
            $user_id = (int)$user["id"];
            $stmt = $conn->prepare("SELECT id, code_hash, expires_at FROM password_resets WHERE user_id = ? AND used_at IS NULL ORDER BY created_at DESC LIMIT 1");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $reset = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$reset) {
                $message = "No active reset request. Please request a new code.";
            } elseif (strtotime($reset["expires_at"]) < time()) {
                $message = "This reset code has expired. Please request a new one.";
            } elseif (!password_verify($code, $reset["code_hash"])) {
                $message = "Invalid email or reset code.";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->bind_param("si", $hash, $user_id);
                $stmt->execute();
                $stmt->close();

                $stmt = $conn->prepare("UPDATE password_resets SET used_at = NOW() WHERE id = ?");
                $stmt->bind_param("i", $reset["id"]);
                $stmt->execute();
                $stmt->close();

                $success = true;
                $message = "Password updated. You can now log in with your new password.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Revision Hub</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h1>Reset Password</h1>
        <p class="muted">Enter the code sent to your email and choose a new password.</p>

        <?php if ($message !== ""): ?>
            <div class="notice"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if (!$success): ?>
            <form method="POST" class="card">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" placeholder="Email" required>

                <label for="code">Reset Code</label>
                <input id="code" name="code" placeholder="6-digit code" required>

                <label for="password">New Password</label>
                <input id="password" name="password" type="password" placeholder="New password" required>

                <label for="confirm_password">Confirm Password</label>
                <input id="confirm_password" name="confirm_password" type="password" placeholder="Confirm password" required>

                <button type="submit">Update Password</button>
            </form>
        <?php endif; ?>

        <p class="muted"><a href="forgot_password.php">Request a new code</a></p>
        <p class="muted"><a href="index.php">Back to login</a></p>
    </div>
</body>
</html>

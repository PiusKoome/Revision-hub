<?php
require_once __DIR__ . "/../backend/config.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");

    if ($email === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user) {
            $user_id = (int)$user["id"];
            $stmt = $conn->prepare("UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->close();

            $code = (string)random_int(100000, 999999);
            $code_hash = password_hash($code, PASSWORD_DEFAULT);
            $expires_at = date("Y-m-d H:i:s", time() + 15 * 60);

            $stmt = $conn->prepare("INSERT INTO password_resets (user_id, code_hash, expires_at) VALUES (?, ?, ?)");
            $stmt->bind_param("iss", $user_id, $code_hash, $expires_at);
            $stmt->execute();
            $stmt->close();

            $subject = "Revision Hub Password Reset Code";
            $body = "Your password reset code is: " . $code . "\n\n" .
                "This code expires in 15 minutes. If you did not request this, you can ignore this email.";
            $headers = "From: Revision Hub <no-reply@revisionhub.local>\r\n";

            $sent = @mail($email, $subject, $body, $headers);
            if ($sent) {
                $message = "If an account exists, a reset code has been sent to the email.";
            } else {
                $message = "We could not send the email. Please contact the administrator to reset your password.";
            }
        } else {
            $message = "If an account exists, a reset code has been sent to the email.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Revision Hub</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h1>Forgot Password</h1>
        <p class="muted">Enter your email and we will send you a reset code.</p>

        <?php if ($message !== ""): ?>
            <div class="notice"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form method="POST" class="card">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" placeholder="Email" required>
            <button type="submit">Send Reset Code</button>
        </form>

        <p class="muted">Already have a code? <a href="reset_password.php">Reset password</a></p>
        <p class="muted"><a href="index.php">Back to login</a></p>
    </div>
</body>
</html>

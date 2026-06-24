<?php
require_once __DIR__ . "/../backend/config.php";

if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revision Hub System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="nav">
            <a class="pill" href="home.php">Home</a>
            <a class="pill" href="index.php">Login</a>
            <a class="pill" href="registration.php">Register</a>
        </div>

        <div class="hero">
            <div class="hero-text">
                <p class="caps">Revision Hub System</p>
                <h1>Learn smarter, revise faster.</h1>
                <p class="muted">
                    Revision Hub brings notes and past papers together in one secure place,
                    organized by grade, subject, and topic.
                </p>
                <div class="cta">
                    <a class="btn" href="registration.php">Get Started</a>
                    <a class="btn ghost" href="index.php">Login</a>
                </div>
            </div>
            <div class="hero-image">
                <img src="assets/download read.jpg" alt="Student seated at a desk focused on reading an open textbook in a bright, indoor study environment with warm, encouraging lighting that conveys dedication to learning">
            </div>
        </div>

        <div class="card">
            <h2>About Revision Hub</h2>
            <p class="muted">
                The platform supports teachers, students, and parents with organized revision materials.
                Teachers upload notes and past papers, students browse by grade and topic, and admins
                manage subjects and users.
            </p>
        </div>

        <div class="card">
            <h2>What you can do</h2>
            <table class="grid small-table">
                <tbody>
                    <tr>
                        <td>Browse subjects and topics by grade.</td>
                    </tr>
                    <tr>
                        <td>Preview files in the browser before downloading.</td>
                    </tr>
                    <tr>
                        <td>Reset passwords securely if you forget them.</td>
                    </tr>
                   
                </tbody>
            </table>
        </div>

        <div class="card center">
            <h2>Ready to join?</h2>
            <p class="muted">Create your account or sign in to continue.</p>
            <div class="cta">
                <a class="btn" href="registration.php">Register</a>
                <a class="btn ghost" href="index.php">Login</a>
            </div>
        </div>
    </div>
</body>
</html>

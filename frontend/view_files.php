<?php
require_once __DIR__ . "/../backend/config.php";
require_login();

$role = $_SESSION["role"] ?? "";
if ($role === "student" || $role === "parent") {
    header("Location: grades.php");
    exit;
}

header("Location: materials.php");
exit;
?>

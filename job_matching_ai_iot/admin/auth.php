<?php

session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

$stmt = $conn->prepare("
    SELECT TOP 1
        id,
        full_name,
        email,
        role,
        status
    FROM users
    WHERE id = ?
");

$stmt->execute([$user_id]);

$current_user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$current_user) {
    session_unset();
    session_destroy();

    header("Location: ../auth/login.php");
    exit;
}

if ($current_user["status"] !== "active") {
    session_unset();
    session_destroy();

    header("Location: ../auth/login.php");
    exit;
}

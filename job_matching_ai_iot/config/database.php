<?php

$serverName = "localhost\\SQLEXPRESS";
$databaseName = "job_matching_ai_iot_db";
$username = "";
$password = "";

try {
    $conn = new PDO(
        "sqlsrv:Server=$serverName;Database=$databaseName;TrustServerCertificate=yes",
        $username,
        $password
    );

    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Kết nối cơ sở dữ liệu thất bại: " . $e->getMessage());
}
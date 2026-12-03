<?php

$serverName = "localhost\\SQLEXPRESS";
$databaseName = "job_matching_ai_iot_db";
$username = "";
$password = "";

try {
    $conn = new PDO(
        "sqlsrv:Server=$serverName;Database=$databaseName;TrustServerCertificate=true",
        $username,
        $password
    );

    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    echo "KẾT NỐI SQL SERVER THÀNH CÔNG!";
} catch (PDOException $e) {
    die("KẾT NỐI SQL SERVER THẤT BẠI: " . $e->getMessage());
}
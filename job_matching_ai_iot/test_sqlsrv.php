<?php

require_once __DIR__ . "/config/database_sqlsrv.php";

$stmt = $conn->query("
    SELECT 
        DB_NAME() AS database_name,
        COUNT(*) AS table_count
    FROM sys.tables
");

$result = $stmt->fetch();

echo "<br><br>";
echo "Database: " . $result["database_name"] . "<br>";
echo "Số bảng: " . $result["table_count"] . "<br>";
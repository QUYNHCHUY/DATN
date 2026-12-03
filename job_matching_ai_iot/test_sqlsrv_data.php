<?php

require_once __DIR__ . "/config/database_sqlsrv.php";

echo "<h2>KIỂM TRA DỮ LIỆU SQL SERVER</h2>";

$tables = [
    "users",
    "job_categories",
    "skills",
    "jobs",
    "employer_profiles",
    "candidate_profiles",
    "job_skills",
    "applications",
    "notifications"
];

foreach ($tables as $table) {
    try {
        $stmt = $conn->query("SELECT COUNT(*) AS total FROM [$table]");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        echo "<p>";
        echo "<strong>$table:</strong> " . $result["total"] . " dòng";
        echo "</p>";
    } catch (PDOException $e) {
        echo "<p style='color:red'>";
        echo "<strong>$table:</strong> LỖI - " . $e->getMessage();
        echo "</p>";
    }
}
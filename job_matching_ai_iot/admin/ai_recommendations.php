<?php

require_once "auth.php";

$tableName = "ai_recommendations";

function getTableColumns(PDO $conn, string $tableName): array
{
    $sql = "SELECT COLUMN_NAME
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_NAME = ?
            ORDER BY ORDINAL_POSITION";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$tableName]);

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function findColumn(array $columns, array $possibleNames): ?string
{
    foreach ($possibleNames as $name) {
        foreach ($columns as $column) {
            if (strtolower($column) === strtolower($name)) {
                return $column;
            }
        }
    }

    return null;
}

$message = "";
$error = "";

try {

    $columns = getTableColumns($conn, $tableName);

    if (empty($columns)) {

        $error = "Không tìm thấy bảng ai_recommendations trong cơ sở dữ liệu.";
    } else {

        $idColumn = findColumn($columns, [
            "id",
            "recommendation_id"
        ]);

        $candidateColumn = findColumn($columns, [
            "candidate_id",
            "user_id",
            "candidate"
        ]);

        $jobColumn = findColumn($columns, [
            "job_id",
            "job"
        ]);

        $scoreColumn = findColumn($columns, [
            "score",
            "recommendation_score",
            "match_score",
            "similarity_score",
            "percentage"
        ]);

        $createdColumn = findColumn($columns, [
            "created_at",
            "created_date",
            "recommended_at",
            "date_created"
        ]);

        $search = trim($_GET["search"] ?? "");

        $selectParts = [];

        foreach ($columns as $column) {
            $selectParts[] = "[" . str_replace("]", "]]", $column) . "]";
        }

        $selectSql = implode(", ", $selectParts);

        $sql = "SELECT TOP 200 $selectSql
                FROM [$tableName]";

        $params = [];

        if ($search !== "") {

            $searchConditions = [];

            foreach ($columns as $column) {

                $searchConditions[] =
                    "CAST([" . str_replace("]", "]]", $column) . "] AS NVARCHAR(MAX)) LIKE ?";

                $params[] = "%" . $search . "%";
            }

            if (!empty($searchConditions)) {

                $sql .= " WHERE " . implode(" OR ", $searchConditions);
            }
        }

        if ($idColumn !== null) {

            $sql .= " ORDER BY [" . str_replace("]", "]]", $idColumn) . "] DESC";
        } elseif ($createdColumn !== null) {

            $sql .= " ORDER BY [" . str_replace("]", "]]", $createdColumn) . "] DESC";
        }

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);

        $recommendations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {

    $error = "Không thể tải dữ liệu gợi ý AI: " . $e->getMessage();

    $recommendations = [];
    $columns = [];
    $idColumn = null;
    $candidateColumn = null;
    $jobColumn = null;
    $scoreColumn = null;
    $createdColumn = null;
}

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gợi ý AI - Quản trị hệ thống</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f4f7fb;
            color: #263b63;
        }

        .main-content {
            margin-left: 240px;
            padding: 35px;
            min-height: 100vh;
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-header h1 {
            margin: 0 0 8px 0;
            font-size: 32px;
            color: #243f72;
        }

        .page-header p {
            margin: 0;
            color: #7b7f87;
            font-size: 16px;
        }

        .card {
            background: white;
            border-radius: 14px;
            padding: 30px;
            margin-bottom: 28px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.06);
        }

        .card-title {
            margin: 0 0 20px 0;
            font-size: 22px;
            color: #243f72;
        }

        .search-form {
            display: flex;
            gap: 12px;
            width: 100%;
        }

        .search-form input {
            flex: 1;
            height: 50px;
            border: 1px solid #d8dee9;
            border-radius: 8px;
            padding: 0 16px;
            font-size: 15px;
            outline: none;
        }

        .search-form input:focus {
            border-color: #4169c1;
        }

        .btn {
            height: 50px;
            border: none;
            border-radius: 8px;
            padding: 0 24px;
            font-size: 15px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-search {
            background: #304fa3;
            color: white;
        }

        .btn-search:hover {
            background: #263f87;
        }

        .summary {
            margin-top: 20px;
            color: #666;
            font-size: 15px;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            min-width: 850px;
        }

        th {
            background: #f1f4f8;
            color: #4a4f57;
            text-align: left;
            padding: 16px;
            font-size: 14px;
            border-bottom: 1px solid #dfe4ea;
            white-space: nowrap;
        }

        td {
            padding: 16px;
            border-bottom: 1px solid #e8ebef;
            color: #344563;
            font-size: 14px;
            vertical-align: middle;
        }

        tbody tr:hover {
            background: #f8faff;
        }

        .empty {
            text-align: center;
            padding: 45px 20px;
            color: #777;
        }

        .alert {
            padding: 15px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-error {
            background: #fdeaea;
            color: #b42318;
            border: 1px solid #f5c2c0;
        }

        .score {
            display: inline-block;
            padding: 6px 12px;
            background: #e9f0ff;
            color: #2453a6;
            border-radius: 20px;
            font-weight: bold;
            white-space: nowrap;
        }

        .value {
            max-width: 280px;
            word-break: break-word;
        }

        .id-value {
            font-weight: bold;
            color: #243f72;
        }

        @media (max-width: 900px) {

            .main-content {
                margin-left: 220px;
                padding: 25px;
            }

            .search-form {
                flex-direction: column;
            }

            .search-form input,
            .btn {
                width: 100%;
            }

        }
    </style>

</head>

<body>

    <?php include "sidebar.php"; ?>

    <div class="main-content">

        <div class="page-header">

            <h1>Gợi ý AI</h1>

            <p>
                Quản lý các kết quả gợi ý việc làm được hệ thống AI tạo ra
            </p>

        </div>

        <?php if ($error !== ""): ?>

            <div class="alert alert-error">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <?php if ($error === "" && !empty($columns)): ?>

            <div class="card">

                <h2 class="card-title">
                    Tìm kiếm gợi ý AI
                </h2>

                <form method="GET" class="search-form">

                    <input
                        type="text"
                        name="search"
                        value="<?= htmlspecialchars($search ?? "") ?>"
                        placeholder="Tìm kiếm theo dữ liệu gợi ý...">

                    <button type="submit" class="btn btn-search">
                        🔍 Tìm kiếm
                    </button>

                </form>

                <div class="summary">
                    Tổng số kết quả hiển thị:
                    <strong><?= count($recommendations) ?></strong>
                </div>

            </div>

            <div class="card">

                <h2 class="card-title">
                    Danh sách gợi ý AI
                </h2>

                <?php if (empty($recommendations)): ?>

                    <div class="empty">
                        Không tìm thấy dữ liệu gợi ý AI.
                    </div>

                <?php else: ?>

                    <div class="table-wrapper">

                        <table>

                            <thead>

                                <tr>

                                    <?php if ($idColumn !== null): ?>

                                        <th>ID</th>

                                    <?php endif; ?>

                                    <?php if ($candidateColumn !== null): ?>

                                        <th>Ứng viên</th>

                                    <?php endif; ?>

                                    <?php if ($jobColumn !== null): ?>

                                        <th>Việc làm</th>

                                    <?php endif; ?>

                                    <?php if ($scoreColumn !== null): ?>

                                        <th>Điểm phù hợp</th>

                                    <?php endif; ?>

                                    <?php if ($createdColumn !== null): ?>

                                        <th>Thời gian</th>

                                    <?php endif; ?>

                                    <?php
                                    $specialColumns = [];

                                    if ($idColumn !== null) {
                                        $specialColumns[] = strtolower($idColumn);
                                    }

                                    if ($candidateColumn !== null) {
                                        $specialColumns[] = strtolower($candidateColumn);
                                    }

                                    if ($jobColumn !== null) {
                                        $specialColumns[] = strtolower($jobColumn);
                                    }

                                    if ($scoreColumn !== null) {
                                        $specialColumns[] = strtolower($scoreColumn);
                                    }

                                    if ($createdColumn !== null) {
                                        $specialColumns[] = strtolower($createdColumn);
                                    }

                                    $otherColumns = [];

                                    foreach ($columns as $column) {

                                        if (!in_array(strtolower($column), $specialColumns, true)) {

                                            $otherColumns[] = $column;
                                        }
                                    }

                                    foreach ($otherColumns as $column):
                                    ?>

                                        <th>
                                            <?= htmlspecialchars($column) ?>
                                        </th>

                                    <?php endforeach; ?>

                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($recommendations as $row): ?>

                                    <tr>

                                        <?php if ($idColumn !== null): ?>

                                            <td>
                                                <span class="id-value">
                                                    <?= htmlspecialchars((string)($row[$idColumn] ?? "")) ?>
                                                </span>
                                            </td>

                                        <?php endif; ?>

                                        <?php if ($candidateColumn !== null): ?>

                                            <td>
                                                <?= htmlspecialchars((string)($row[$candidateColumn] ?? "")) ?>
                                            </td>

                                        <?php endif; ?>

                                        <?php if ($jobColumn !== null): ?>

                                            <td>
                                                <?= htmlspecialchars((string)($row[$jobColumn] ?? "")) ?>
                                            </td>

                                        <?php endif; ?>

                                        <?php if ($scoreColumn !== null): ?>

                                            <td>

                                                <span class="score">
                                                    <?= htmlspecialchars((string)($row[$scoreColumn] ?? "")) ?>
                                                </span>

                                            </td>

                                        <?php endif; ?>

                                        <?php if ($createdColumn !== null): ?>

                                            <td>
                                                <?= htmlspecialchars((string)($row[$createdColumn] ?? "")) ?>
                                            </td>

                                        <?php endif; ?>

                                        <?php foreach ($otherColumns as $column): ?>

                                            <td class="value">
                                                <?= htmlspecialchars((string)($row[$column] ?? "")) ?>
                                            </td>

                                        <?php endforeach; ?>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </div>

</body>

</html>
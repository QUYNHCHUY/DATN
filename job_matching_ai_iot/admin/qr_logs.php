<?php

require_once "auth.php";

$tableName = "qr_scan_logs";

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

$tableExists = false;
$error = "";
$logs = [];
$columns = [];

$idColumn = null;
$candidateColumn = null;
$employerColumn = null;
$qrColumn = null;
$actionColumn = null;
$createdColumn = null;

try {

    $columns = getTableColumns($conn, $tableName);

    if (!empty($columns)) {

        $tableExists = true;

        $idColumn = findColumn($columns, [
            "id",
            "scan_id",
            "log_id"
        ]);

        $candidateColumn = findColumn($columns, [
            "candidate_id",
            "user_id",
            "candidate"
        ]);

        $employerColumn = findColumn($columns, [
            "employer_id",
            "scanned_by",
            "scanner_id"
        ]);

        $qrColumn = findColumn($columns, [
            "qr_code_id",
            "candidate_qr_code_id",
            "qr_id"
        ]);

        $actionColumn = findColumn($columns, [
            "action",
            "scan_type",
            "type",
            "status"
        ]);

        $createdColumn = findColumn($columns, [
            "created_at",
            "scanned_at",
            "scan_time",
            "created_date",
            "date_created"
        ]);

        $search = trim($_GET["search"] ?? "");

        $selectParts = [];

        foreach ($columns as $column) {
            $safeColumn = str_replace("]", "]]", $column);
            $selectParts[] = "[" . $safeColumn . "]";
        }

        $selectSql = implode(", ", $selectParts);

        $sql = "SELECT TOP 200 $selectSql
                FROM [$tableName]";

        $params = [];

        if ($search !== "") {

            $conditions = [];

            foreach ($columns as $column) {

                $safeColumn = str_replace("]", "]]", $column);

                $conditions[] =
                    "CAST([" . $safeColumn . "] AS NVARCHAR(MAX)) LIKE ?";

                $params[] = "%" . $search . "%";
            }

            if (!empty($conditions)) {

                $sql .= " WHERE " . implode(" OR ", $conditions);
            }
        }

        if ($createdColumn !== null) {

            $safeColumn = str_replace("]", "]]", $createdColumn);

            $sql .= " ORDER BY [" . $safeColumn . "] DESC";
        } elseif ($idColumn !== null) {

            $safeColumn = str_replace("]", "]]", $idColumn);

            $sql .= " ORDER BY [" . $safeColumn . "] DESC";
        }

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);

        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {

        $error = "Không tìm thấy bảng qr_scan_logs trong cơ sở dữ liệu.";
    }
} catch (Throwable $e) {

    $error = "Không thể tải lịch sử quét QR: " . $e->getMessage();

    $logs = [];
}

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Lịch sử quét QR - Quản trị hệ thống</title>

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
            min-width: 900px;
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

        .id-value {
            font-weight: bold;
            color: #243f72;
        }

        .qr-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            background: #eef4ff;
            color: #2453a6;
            font-weight: bold;
        }

        .value {
            max-width: 300px;
            word-break: break-word;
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

            <h1>Lịch sử quét QR</h1>

            <p>
                Quản lý lịch sử quét mã QR ứng viên trong hệ thống
            </p>

        </div>

        <?php if ($error !== ""): ?>

            <div class="alert alert-error">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <?php if ($tableExists): ?>

            <div class="card">

                <h2 class="card-title">
                    Tìm kiếm lịch sử quét
                </h2>

                <form method="GET" class="search-form">

                    <input
                        type="text"
                        name="search"
                        value="<?= htmlspecialchars($_GET["search"] ?? "") ?>"
                        placeholder="Tìm kiếm lịch sử quét QR...">

                    <button type="submit" class="btn btn-search">
                        🔍 Tìm kiếm
                    </button>

                </form>

                <div class="summary">

                    Tổng số bản ghi hiển thị:
                    <strong><?= count($logs) ?></strong>

                </div>

            </div>

            <div class="card">

                <h2 class="card-title">
                    Danh sách lịch sử quét QR
                </h2>

                <?php if (empty($logs)): ?>

                    <div class="empty">
                        Không có dữ liệu lịch sử quét QR.
                    </div>

                <?php else: ?>

                    <?php

                    $specialColumns = [];

                    if ($idColumn !== null) {
                        $specialColumns[] = strtolower($idColumn);
                    }

                    if ($candidateColumn !== null) {
                        $specialColumns[] = strtolower($candidateColumn);
                    }

                    if ($employerColumn !== null) {
                        $specialColumns[] = strtolower($employerColumn);
                    }

                    if ($qrColumn !== null) {
                        $specialColumns[] = strtolower($qrColumn);
                    }

                    if ($actionColumn !== null) {
                        $specialColumns[] = strtolower($actionColumn);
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

                    ?>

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

                                    <?php if ($employerColumn !== null): ?>

                                        <th>Người quét</th>

                                    <?php endif; ?>

                                    <?php if ($qrColumn !== null): ?>

                                        <th>Mã QR</th>

                                    <?php endif; ?>

                                    <?php if ($actionColumn !== null): ?>

                                        <th>Loại thao tác</th>

                                    <?php endif; ?>

                                    <?php if ($createdColumn !== null): ?>

                                        <th>Thời gian</th>

                                    <?php endif; ?>

                                    <?php foreach ($otherColumns as $column): ?>

                                        <th>
                                            <?= htmlspecialchars($column) ?>
                                        </th>

                                    <?php endforeach; ?>

                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($logs as $row): ?>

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

                                        <?php if ($employerColumn !== null): ?>

                                            <td>
                                                <?= htmlspecialchars((string)($row[$employerColumn] ?? "")) ?>
                                            </td>

                                        <?php endif; ?>

                                        <?php if ($qrColumn !== null): ?>

                                            <td>
                                                <span class="qr-badge">
                                                    <?= htmlspecialchars((string)($row[$qrColumn] ?? "")) ?>
                                                </span>
                                            </td>

                                        <?php endif; ?>

                                        <?php if ($actionColumn !== null): ?>

                                            <td>
                                                <?= htmlspecialchars((string)($row[$actionColumn] ?? "")) ?>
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
<?php

require_once "auth.php";

$message = "";
$message_type = "";

$category_name_column = "";

$column_sql = "
    SELECT COLUMN_NAME
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_NAME = 'job_categories'
    AND COLUMN_NAME IN (
        'category_name',
        'name',
        'category',
        'title'
    )
    ORDER BY
        CASE COLUMN_NAME
            WHEN 'category_name' THEN 1
            WHEN 'name' THEN 2
            WHEN 'category' THEN 3
            WHEN 'title' THEN 4
            ELSE 5
        END
";

$column_stmt = $conn->query($column_sql);
$column_result = $column_stmt->fetch();

if ($column_result) {

    $category_name_column = $column_result["COLUMN_NAME"];
}

if ($category_name_column === "") {

    $message = "Không tìm thấy cột tên danh mục trong bảng job_categories.";
    $message_type = "error";
} else {

    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        $action = $_POST["action"] ?? "";

        if ($action === "add") {

            $name = trim($_POST["name"] ?? "");

            if ($name === "") {

                $message = "Vui lòng nhập tên danh mục.";
                $message_type = "error";
            } else {

                $check_sql = "
                    SELECT COUNT(*)
                    FROM job_categories
                    WHERE [$category_name_column] = ?
                ";

                $check_stmt = $conn->prepare($check_sql);
                $check_stmt->execute([$name]);

                $exists = $check_stmt->fetchColumn();

                if ($exists > 0) {

                    $message = "Danh mục này đã tồn tại.";
                    $message_type = "error";
                } else {

                    $insert_sql = "
                        INSERT INTO job_categories ([$category_name_column])
                        VALUES (?)
                    ";

                    $insert_stmt = $conn->prepare($insert_sql);
                    $insert_stmt->execute([$name]);

                    $message = "Thêm danh mục thành công.";
                    $message_type = "success";
                }
            }
        }

        if ($action === "delete") {

            $id = (int)($_POST["id"] ?? 0);

            if ($id > 0) {

                try {

                    $delete_sql = "
                        DELETE FROM job_categories
                        WHERE id = ?
                    ";

                    $delete_stmt = $conn->prepare($delete_sql);
                    $delete_stmt->execute([$id]);

                    $message = "Xóa danh mục thành công.";
                    $message_type = "success";
                } catch (PDOException $e) {

                    $message = "Không thể xóa danh mục vì danh mục đang được sử dụng.";
                    $message_type = "error";
                }
            }
        }
    }
}

$search = trim($_GET["search"] ?? "");

$categories = [];

if ($category_name_column !== "") {

    if ($search !== "") {

        $sql = "
            SELECT
                id,
                [$category_name_column] AS category_name
            FROM job_categories
            WHERE [$category_name_column] LIKE ?
            ORDER BY id DESC
        ";

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            "%" . $search . "%"
        ]);
    } else {

        $sql = "
            SELECT
                id,
                [$category_name_column] AS category_name
            FROM job_categories
            ORDER BY id DESC
        ";

        $stmt = $conn->prepare($sql);
        $stmt->execute();
    }

    $categories = $stmt->fetchAll();
}

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Quản lý danh mục - Admin</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f4f7fb;
            color: #222;
        }

        .main-content {
            margin-left: 240px;
            padding: 30px;
            min-height: 100vh;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .page-header h1 {
            margin: 0;
            font-size: 28px;
            color: #123b6d;
        }

        .page-header p {
            margin: 7px 0 0;
            color: #777;
            font-size: 14px;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
            margin-bottom: 25px;
        }

        .card-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 18px;
            color: #123b6d;
        }

        .form-row {
            display: flex;
            gap: 12px;
        }

        .form-row input {
            flex: 1;
            height: 42px;
            padding: 0 13px;
            border: 1px solid #d7dce2;
            border-radius: 6px;
            font-size: 14px;
            outline: none;
        }

        .form-row input:focus {
            border-color: #1976d2;
        }

        .btn {
            border: none;
            border-radius: 6px;
            padding: 0 20px;
            height: 42px;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-add {
            background: #1976d2;
            color: white;
        }

        .btn-add:hover {
            background: #1565c0;
        }

        .search-box {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .search-box input {
            flex: 1;
            height: 42px;
            padding: 0 13px;
            border: 1px solid #d7dce2;
            border-radius: 6px;
            outline: none;
            font-size: 14px;
        }

        .search-box input:focus {
            border-color: #1976d2;
        }

        .btn-search {
            background: #0d47a1;
            color: white;
        }

        .btn-search:hover {
            background: #083b88;
        }

        .btn-reset {
            background: #e9ecef;
            color: #333;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .alert {
            padding: 13px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }

        .alert-error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f5f7fa;
            color: #555;
            font-size: 14px;
            text-align: left;
            padding: 14px 15px;
            border-bottom: 1px solid #ddd;
        }

        td {
            padding: 14px 15px;
            border-bottom: 1px solid #eee;
            font-size: 14px;
        }

        tr:hover td {
            background: #fafcff;
        }

        .category-id {
            font-weight: bold;
            color: #666;
        }

        .category-name {
            font-weight: 600;
            color: #123b6d;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
            height: 34px;
            padding: 0 13px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-size: 13px;
        }

        .btn-delete:hover {
            background: #c82333;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #777;
        }

        .total {
            margin-bottom: 15px;
            color: #666;
            font-size: 14px;
        }

        @media (max-width: 900px) {

            .main-content {
                margin-left: 220px;
                padding: 20px;
            }

            .form-row {
                flex-direction: column;
            }

            .form-row .btn {
                width: 100%;
            }

        }
    </style>

</head>

<body>

    <?php include "sidebar.php"; ?>

    <div class="main-content">

        <div class="page-header">

            <div>

                <h1>Quản lý danh mục</h1>

                <p>
                    Quản lý các danh mục việc làm trong hệ thống
                </p>

            </div>

        </div>

        <?php if ($message !== ""): ?>

            <div class="alert <?= $message_type === "success" ? "alert-success" : "alert-error" ?>">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>

        <?php if ($category_name_column !== ""): ?>

            <div class="card">

                <div class="card-title">
                    Thêm danh mục mới
                </div>

                <form method="POST">

                    <input
                        type="hidden"
                        name="action"
                        value="add">

                    <div class="form-row">

                        <input
                            type="text"
                            name="name"
                            placeholder="Nhập tên danh mục..."
                            maxlength="255"
                            required>

                        <button
                            type="submit"
                            class="btn btn-add">
                            + Thêm danh mục
                        </button>

                    </div>

                </form>

            </div>

            <div class="card">

                <div class="card-title">
                    Danh sách danh mục
                </div>

                <form method="GET" class="search-box">

                    <input
                        type="text"
                        name="search"
                        value="<?= htmlspecialchars($search) ?>"
                        placeholder="Tìm kiếm danh mục...">

                    <button
                        type="submit"
                        class="btn btn-search">
                        🔍 Tìm kiếm
                    </button>

                    <?php if ($search !== ""): ?>

                        <a
                            href="categories.php"
                            class="btn btn-reset">
                            Đặt lại
                        </a>

                    <?php endif; ?>

                </form>

                <div class="total">

                    Tổng số danh mục:
                    <strong><?= count($categories) ?></strong>

                </div>

                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>

                                <th style="width: 100px;">
                                    ID
                                </th>

                                <th>
                                    Tên danh mục
                                </th>

                                <th style="width: 150px;">
                                    Thao tác
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php if (count($categories) > 0): ?>

                                <?php foreach ($categories as $category): ?>

                                    <tr>

                                        <td class="category-id">
                                            <?= (int)$category["id"] ?>
                                        </td>

                                        <td class="category-name">
                                            <?= htmlspecialchars($category["category_name"]) ?>
                                        </td>

                                        <td>

                                            <form
                                                method="POST"
                                                onsubmit="return confirm('Bạn có chắc muốn xóa danh mục này không?');">

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="delete">

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= (int)$category["id"] ?>">

                                                <button
                                                    type="submit"
                                                    class="btn-delete">
                                                    🗑️ Xóa
                                                </button>

                                            </form>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>

                                    <td
                                        colspan="3"
                                        class="empty">
                                        Không tìm thấy danh mục nào.
                                    </td>

                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        <?php endif; ?>

    </div>

</body>

</html>
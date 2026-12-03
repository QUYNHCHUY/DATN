<?php

require_once "auth.php";

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";

    if ($action === "toggle_status") {

        $user_id = (int)($_POST["user_id"] ?? 0);
        $new_status = trim($_POST["status"] ?? "");

        if ($user_id <= 0) {

            $message = "ID ứng viên không hợp lệ.";
            $message_type = "error";
        } elseif (!in_array($new_status, ["active", "inactive"], true)) {

            $message = "Trạng thái không hợp lệ.";
            $message_type = "error";
        } else {

            $sql = "
                UPDATE users
                SET status = ?
                WHERE id = ?
                AND role = 'candidate'
            ";

            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $new_status,
                $user_id
            ]);

            $message = "Cập nhật trạng thái ứng viên thành công.";
            $message_type = "success";
        }
    }
}

$search = trim($_GET["search"] ?? "");
$status_filter = trim($_GET["status"] ?? "");

$sql = "
    SELECT
        u.id,
        u.full_name,
        u.email,
        u.status
    FROM users u
    WHERE u.role = 'candidate'
";

$params = [];

if ($search !== "") {

    $sql .= "
        AND (
            u.full_name LIKE ?
            OR u.email LIKE ?
        )
    ";

    $search_value = "%" . $search . "%";

    $params[] = $search_value;
    $params[] = $search_value;
}

if ($status_filter !== "") {

    $sql .= " AND u.status = ? ";

    $params[] = $status_filter;
}

$sql .= " ORDER BY u.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$candidates = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Quản lý ứng viên - Admin</title>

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
        }

        .search-area {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .search-area input,
        .search-area select {
            height: 42px;
            border: 1px solid #d7dce2;
            border-radius: 6px;
            padding: 0 13px;
            font-size: 14px;
            outline: none;
        }

        .search-area input {
            flex: 1;
        }

        .search-area input:focus,
        .search-area select:focus {
            border-color: #1976d2;
        }

        .btn {
            height: 42px;
            border: none;
            border-radius: 6px;
            padding: 0 18px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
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
        }

        .btn-reset:hover {
            background: #dde1e5;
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

        .total {
            margin-bottom: 15px;
            color: #666;
            font-size: 14px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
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

        .candidate-id {
            font-weight: bold;
            color: #666;
        }

        .candidate-name {
            font-weight: 600;
            color: #123b6d;
        }

        .email {
            color: #555;
        }

        .status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .status-active {
            background: #d1fae5;
            color: #065f46;
        }

        .status-inactive {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-other {
            background: #e5e7eb;
            color: #374151;
        }

        .action-form {
            display: inline;
        }

        .btn-status {
            height: 34px;
            padding: 0 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
        }

        .btn-deactivate {
            background: #dc3545;
            color: white;
        }

        .btn-deactivate:hover {
            background: #c82333;
        }

        .btn-activate {
            background: #198754;
            color: white;
        }

        .btn-activate:hover {
            background: #157347;
        }

        .empty {
            text-align: center;
            padding: 40px;
            color: #777;
        }

        @media (max-width: 900px) {

            .main-content {
                margin-left: 220px;
                padding: 20px;
            }

            .search-area {
                flex-direction: column;
            }

            .search-area input,
            .search-area select,
            .search-area .btn {
                width: 100%;
            }

        }
    </style>

</head>

<body>

    <?php include "sidebar.php"; ?>

    <div class="main-content">

        <div class="page-header">

            <h1>Quản lý ứng viên</h1>

            <p>
                Quản lý tài khoản và trạng thái hoạt động của ứng viên
            </p>

        </div>

        <?php if ($message !== ""): ?>

            <div class="alert <?= $message_type === "success" ? "alert-success" : "alert-error" ?>">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>

        <div class="card">

            <form method="GET" class="search-area">

                <input
                    type="text"
                    name="search"
                    value="<?= htmlspecialchars($search) ?>"
                    placeholder="Tìm kiếm theo tên hoặc email...">

                <select name="status">

                    <option value="">
                        Tất cả trạng thái
                    </option>

                    <option
                        value="active"
                        <?= $status_filter === "active" ? "selected" : "" ?>>
                        Đang hoạt động
                    </option>

                    <option
                        value="inactive"
                        <?= $status_filter === "inactive" ? "selected" : "" ?>>
                        Đã khóa
                    </option>

                </select>

                <button
                    type="submit"
                    class="btn btn-search">
                    🔍 Tìm kiếm
                </button>

                <?php if ($search !== "" || $status_filter !== ""): ?>

                    <a
                        href="candidates.php"
                        class="btn btn-reset">
                        Đặt lại
                    </a>

                <?php endif; ?>

            </form>

            <div class="total">

                Tổng số ứng viên:
                <strong><?= count($candidates) ?></strong>

            </div>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>

                            <th style="width: 80px;">
                                ID
                            </th>

                            <th>
                                Họ và tên
                            </th>

                            <th>
                                Email
                            </th>

                            <th style="width: 150px;">
                                Trạng thái
                            </th>

                            <th style="width: 180px;">
                                Thao tác
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if (count($candidates) > 0): ?>

                            <?php foreach ($candidates as $candidate): ?>

                                <?php

                                $status = strtolower(trim($candidate["status"] ?? ""));

                                if ($status === "active") {

                                    $status_class = "status-active";
                                    $status_text = "Đang hoạt động";
                                } elseif ($status === "inactive") {

                                    $status_class = "status-inactive";
                                    $status_text = "Đã khóa";
                                } else {

                                    $status_class = "status-other";
                                    $status_text = $candidate["status"] ?? "Không xác định";
                                }

                                ?>

                                <tr>

                                    <td class="candidate-id">
                                        #<?= (int)$candidate["id"] ?>
                                    </td>

                                    <td class="candidate-name">
                                        <?= htmlspecialchars($candidate["full_name"] ?? "") ?>
                                    </td>

                                    <td class="email">
                                        <?= htmlspecialchars($candidate["email"] ?? "") ?>
                                    </td>

                                    <td>

                                        <span class="status <?= $status_class ?>">
                                            <?= htmlspecialchars($status_text) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <?php if ($status === "active"): ?>

                                            <form
                                                method="POST"
                                                class="action-form"
                                                onsubmit="return confirm('Bạn có chắc muốn khóa tài khoản ứng viên này không?');">

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="toggle_status">

                                                <input
                                                    type="hidden"
                                                    name="user_id"
                                                    value="<?= (int)$candidate["id"] ?>">

                                                <input
                                                    type="hidden"
                                                    name="status"
                                                    value="inactive">

                                                <button
                                                    type="submit"
                                                    class="btn-status btn-deactivate">
                                                    🔒 Khóa tài khoản
                                                </button>

                                            </form>

                                        <?php else: ?>

                                            <form
                                                method="POST"
                                                class="action-form">

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="toggle_status">

                                                <input
                                                    type="hidden"
                                                    name="user_id"
                                                    value="<?= (int)$candidate["id"] ?>">

                                                <input
                                                    type="hidden"
                                                    name="status"
                                                    value="active">

                                                <button
                                                    type="submit"
                                                    class="btn-status btn-activate">
                                                    🔓 Mở khóa
                                                </button>

                                            </form>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td
                                    colspan="5"
                                    class="empty">
                                    Không tìm thấy ứng viên nào.
                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</body>

</html>
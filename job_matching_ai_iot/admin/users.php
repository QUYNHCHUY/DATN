<?php

require_once "auth.php";

$message = "";
$message_type = "";

$current_user_id = (int)($_SESSION["user_id"] ?? 0);
$current_user_name = $_SESSION["full_name"] ?? "Quản trị viên";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";
    $user_id = (int)($_POST["user_id"] ?? 0);

    if ($action === "toggle_status" && $user_id > 0) {

        if ($user_id === $current_user_id) {

            $message = "Bạn không thể thay đổi trạng thái tài khoản đang đăng nhập.";
            $message_type = "error";
        } else {

            $stmt = $conn->prepare("
                SELECT TOP 1 id, status
                FROM users
                WHERE id = ?
            ");

            $stmt->execute([$user_id]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {

                $new_status = ($user["status"] === "active")
                    ? "inactive"
                    : "active";

                $update = $conn->prepare("
                    UPDATE users
                    SET status = ?
                    WHERE id = ?
                ");

                $update->execute([$new_status, $user_id]);

                $message = $new_status === "active"
                    ? "Đã mở khóa tài khoản."
                    : "Đã khóa tài khoản.";

                $message_type = "success";
            } else {

                $message = "Không tìm thấy tài khoản.";
                $message_type = "error";
            }
        }
    }
}

$search = trim($_GET["search"] ?? "");
$role_filter = trim($_GET["role"] ?? "");

$sql = "
    SELECT
        id,
        full_name,
        email,
        role,
        status
    FROM users
    WHERE 1 = 1
";

$params = [];

if ($search !== "") {

    $sql .= "
        AND (
            full_name LIKE ?
            OR email LIKE ?
        )
    ";

    $search_value = "%" . $search . "%";

    $params[] = $search_value;
    $params[] = $search_value;
}

if ($role_filter !== "") {

    $sql .= " AND role = ?";

    $params[] = $role_filter;
}

$sql .= "
    ORDER BY id DESC
";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Quản lý người dùng - Job Matching AI IoT</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            color: #333;
        }

        .main {
            margin-left: 240px;
            min-height: 100vh;
        }

        .header {
            height: 84px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 38px;
            border-bottom: 1px solid #e5e5e5;
        }

        .header h2 {
            font-size: 25px;
            color: #222;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 17px;
        }

        .avatar {
            width: 42px;
            height: 42px;
            background: #0d47a1;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
        }

        .content {
            padding: 35px;
        }

        .page-title {
            margin-bottom: 25px;
        }

        .page-title h1 {
            font-size: 30px;
            color: #0d47a1;
            margin-bottom: 8px;
        }

        .page-title p {
            color: #666;
            font-size: 16px;
        }

        .message {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 15px;
        }

        .message.success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }

        .message.error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
        }

        .filter-box {
            background: white;
            border-radius: 12px;
            padding: 22px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
        }

        .filter-form {
            display: flex;
            align-items: end;
            gap: 15px;
            flex-wrap: wrap;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .form-group label {
            font-weight: bold;
            font-size: 14px;
            color: #444;
        }

        .form-group input,
        .form-group select {
            width: 260px;
            padding: 11px 13px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
            background: white;
        }

        .form-group select {
            width: 190px;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #1565c0;
        }

        .btn {
            display: inline-block;
            padding: 11px 20px;
            border: none;
            border-radius: 6px;
            background: #0d47a1;
            color: white;
            text-decoration: none;
            font-size: 15px;
            cursor: pointer;
        }

        .btn:hover {
            background: #083b88;
        }

        .btn-reset {
            background: #eeeeee;
            color: #333;
        }

        .btn-reset:hover {
            background: #dddddd;
        }

        .table-box {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .table-header {
            padding: 22px 25px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .table-header h2 {
            font-size: 21px;
            color: #222;
        }

        .total {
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
            min-width: 850px;
        }

        thead {
            background: #f5f7fa;
        }

        th {
            padding: 16px 15px;
            text-align: left;
            font-size: 14px;
            color: #444;
            border-bottom: 1px solid #ddd;
        }

        td {
            padding: 16px 15px;
            border-bottom: 1px solid #eee;
            font-size: 15px;
        }

        tbody tr:hover {
            background: #fafafa;
        }

        .id {
            width: 70px;
            font-weight: bold;
            color: #555;
        }

        .name {
            font-weight: bold;
            color: #222;
        }

        .email {
            color: #555;
        }

        .badge {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
        }

        .badge-candidate {
            background: #e3f2fd;
            color: #1565c0;
        }

        .badge-employer {
            background: #fff3e0;
            color: #ef6c00;
        }

        .badge-admin {
            background: #ede7f6;
            color: #6a1b9a;
        }

        .badge-active {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .badge-inactive {
            background: #ffebee;
            color: #c62828;
        }

        .action-form {
            display: inline;
        }

        .btn-lock {
            padding: 8px 13px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 13px;
        }

        .btn-lock-active {
            background: #ffebee;
            color: #c62828;
        }

        .btn-lock-active:hover {
            background: #ffcdd2;
        }

        .btn-lock-inactive {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .btn-lock-inactive:hover {
            background: #c8e6c9;
        }

        .current-account {
            color: #777;
            font-size: 13px;
            font-style: italic;
        }

        .empty {
            text-align: center;
            padding: 50px 20px;
            color: #777;
        }

        .empty-icon {
            font-size: 40px;
            margin-bottom: 12px;
        }

        @media (max-width: 900px) {

            .main {
                margin-left: 220px;
            }

            .content {
                padding: 25px;
            }

            .filter-form {
                align-items: stretch;
            }

            .form-group input,
            .form-group select {
                width: 100%;
            }

        }
    </style>

</head>

<body>

    <?php include "sidebar.php"; ?>

    <div class="main">

        <div class="header">

            <h2>
                Quản lý người dùng
            </h2>

            <div class="user-info">

                <div class="avatar">
                    <?php
                    echo htmlspecialchars(
                        strtoupper(substr($current_user_name, 0, 1))
                    );
                    ?>
                </div>

                <span>
                    <?php echo htmlspecialchars($current_user_name); ?>
                </span>

            </div>

        </div>

        <div class="content">

            <div class="page-title">

                <h1>
                    👥 Quản lý người dùng
                </h1>

                <p>
                    Quản lý tài khoản ứng viên, nhà tuyển dụng và quản trị viên.
                </p>

            </div>

            <?php if ($message !== ""): ?>

                <div class="message <?= htmlspecialchars($message_type) ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>

            <?php endif; ?>

            <div class="filter-box">

                <form method="GET" class="filter-form">

                    <div class="form-group">

                        <label>
                            Tìm kiếm
                        </label>

                        <input
                            type="text"
                            name="search"
                            value="<?php echo htmlspecialchars($search); ?>"
                            placeholder="Tên hoặc email...">

                    </div>

                    <div class="form-group">

                        <label>
                            Vai trò
                        </label>

                        <select name="role">

                            <option value="">
                                Tất cả
                            </option>

                            <option
                                value="candidate"
                                <?= $role_filter === "candidate" ? "selected" : "" ?>>
                                Ứng viên
                            </option>

                            <option
                                value="employer"
                                <?= $role_filter === "employer" ? "selected" : "" ?>>
                                Nhà tuyển dụng
                            </option>

                            <option
                                value="admin"
                                <?= $role_filter === "admin" ? "selected" : "" ?>>
                                Quản trị viên
                            </option>

                        </select>

                    </div>

                    <button
                        type="submit"
                        class="btn">
                        🔍 Tìm kiếm
                    </button>

                    <a
                        href="users.php"
                        class="btn btn-reset">
                        Xóa bộ lọc
                    </a>

                </form>

            </div>

            <div class="table-box">

                <div class="table-header">

                    <h2>
                        Danh sách tài khoản
                    </h2>

                    <div class="total">
                        Tổng số:
                        <strong>
                            <?php echo count($users); ?>
                        </strong>
                        tài khoản
                    </div>

                </div>

                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>

                                <th>ID</th>

                                <th>Họ tên</th>

                                <th>Email</th>

                                <th>Vai trò</th>

                                <th>Trạng thái</th>

                                <th>Thao tác</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php if (count($users) > 0): ?>

                                <?php foreach ($users as $user): ?>

                                    <tr>

                                        <td class="id">
                                            <?php echo htmlspecialchars($user["id"]); ?>
                                        </td>

                                        <td class="name">
                                            <?php echo htmlspecialchars($user["full_name"]); ?>
                                        </td>

                                        <td class="email">
                                            <?php echo htmlspecialchars($user["email"]); ?>
                                        </td>

                                        <td>

                                            <?php if ($user["role"] === "candidate"): ?>

                                                <span class="badge badge-candidate">
                                                    Ứng viên
                                                </span>

                                            <?php elseif ($user["role"] === "employer"): ?>

                                                <span class="badge badge-employer">
                                                    Nhà tuyển dụng
                                                </span>

                                            <?php elseif ($user["role"] === "admin"): ?>

                                                <span class="badge badge-admin">
                                                    Quản trị viên
                                                </span>

                                            <?php else: ?>

                                                <span class="badge">
                                                    <?php echo htmlspecialchars($user["role"]); ?>
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>

                                            <?php if ($user["status"] === "active"): ?>

                                                <span class="badge badge-active">
                                                    Đang hoạt động
                                                </span>

                                            <?php else: ?>

                                                <span class="badge badge-inactive">
                                                    Đã khóa
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>

                                            <?php if ((int)$user["id"] === $current_user_id): ?>

                                                <span class="current-account">
                                                    Tài khoản hiện tại
                                                </span>

                                            <?php else: ?>

                                                <form
                                                    method="POST"
                                                    class="action-form"
                                                    onsubmit="return confirm('Bạn có chắc muốn thay đổi trạng thái tài khoản này?');">

                                                    <input
                                                        type="hidden"
                                                        name="action"
                                                        value="toggle_status">

                                                    <input
                                                        type="hidden"
                                                        name="user_id"
                                                        value="<?php echo htmlspecialchars($user["id"]); ?>">

                                                    <?php if ($user["status"] === "active"): ?>

                                                        <button
                                                            type="submit"
                                                            class="btn-lock btn-lock-active">
                                                            🔒 Khóa
                                                        </button>

                                                    <?php else: ?>

                                                        <button
                                                            type="submit"
                                                            class="btn-lock btn-lock-inactive">
                                                            🔓 Mở khóa
                                                        </button>

                                                    <?php endif; ?>

                                                </form>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>

                                    <td colspan="6">

                                        <div class="empty">

                                            <div class="empty-icon">
                                                🔍
                                            </div>

                                            Không tìm thấy tài khoản phù hợp.

                                        </div>

                                    </td>

                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>

</body>

</html>
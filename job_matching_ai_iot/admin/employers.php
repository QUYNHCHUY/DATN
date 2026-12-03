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
                SELECT TOP 1 id, status, role
                FROM users
                WHERE id = ?
            ");

            $stmt->execute([$user_id]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {

                $message = "Không tìm thấy tài khoản.";
                $message_type = "error";
            } elseif ($user["role"] !== "employer") {

                $message = "Tài khoản này không phải tài khoản nhà tuyển dụng.";
                $message_type = "error";
            } else {

                $new_status = ($user["status"] === "active")
                    ? "inactive"
                    : "active";

                $update = $conn->prepare("
                    UPDATE users
                    SET status = ?
                    WHERE id = ?
                      AND role = 'employer'
                ");

                $update->execute([$new_status, $user_id]);

                $message = $new_status === "active"
                    ? "Đã mở khóa tài khoản nhà tuyển dụng."
                    : "Đã khóa tài khoản nhà tuyển dụng.";

                $message_type = "success";
            }
        }
    }
}

$search = trim($_GET["search"] ?? "");

$sql = "
    SELECT
        id,
        full_name,
        email,
        role,
        status
    FROM users
    WHERE role = 'employer'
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

$sql .= "
    ORDER BY id DESC
";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$employers = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Quản lý nhà tuyển dụng - Job Matching AI IoT</title>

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

        .form-group input {
            width: 320px;

            padding: 11px 13px;

            border: 1px solid #ccc;

            border-radius: 6px;

            font-size: 15px;
        }

        .form-group input:focus {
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
            min-width: 900px;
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
            width: 80px;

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

        .badge-employer {
            background: #fff3e0;

            color: #ef6c00;
        }

        .badge-active {
            background: #e8f5e9;

            color: #2e7d32;
        }

        .badge-inactive {
            background: #ffebee;

            color: #c62828;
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

        .action-form {
            display: inline;
        }

        .current-account {
            color: #777;

            font-size: 13px;

            font-style: italic;
        }

        .empty {
            text-align: center;

            padding: 55px 20px;

            color: #777;
        }

        .empty-icon {
            font-size: 42px;

            margin-bottom: 12px;
        }

        @media (max-width: 900px) {

            .main {
                margin-left: 220px;
            }

            .content {
                padding: 25px;
            }

            .form-group input {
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
                Quản lý nhà tuyển dụng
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
                    🏢 Quản lý nhà tuyển dụng
                </h1>

                <p>
                    Theo dõi và quản lý các tài khoản nhà tuyển dụng trong hệ thống.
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
                            Tìm kiếm nhà tuyển dụng
                        </label>

                        <input
                            type="text"
                            name="search"
                            value="<?php echo htmlspecialchars($search); ?>"
                            placeholder="Nhập tên công ty hoặc email...">

                    </div>

                    <button
                        type="submit"
                        class="btn">
                        🔍 Tìm kiếm
                    </button>

                    <a
                        href="employers.php"
                        class="btn btn-reset">
                        Xóa bộ lọc
                    </a>

                </form>

            </div>

            <div class="table-box">

                <div class="table-header">

                    <h2>
                        Danh sách nhà tuyển dụng
                    </h2>

                    <div class="total">

                        Tổng số:

                        <strong>
                            <?php echo count($employers); ?>
                        </strong>

                        nhà tuyển dụng

                    </div>

                </div>

                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>

                                <th>
                                    ID
                                </th>

                                <th>
                                    Tên công ty
                                </th>

                                <th>
                                    Email
                                </th>

                                <th>
                                    Vai trò
                                </th>

                                <th>
                                    Trạng thái
                                </th>

                                <th>
                                    Thao tác
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php if (count($employers) > 0): ?>

                                <?php foreach ($employers as $employer): ?>

                                    <tr>

                                        <td class="id">

                                            <?php
                                            echo htmlspecialchars(
                                                $employer["id"]
                                            );
                                            ?>

                                        </td>

                                        <td class="name">

                                            <?php
                                            echo htmlspecialchars(
                                                $employer["full_name"]
                                            );
                                            ?>

                                        </td>

                                        <td class="email">

                                            <?php
                                            echo htmlspecialchars(
                                                $employer["email"]
                                            );
                                            ?>

                                        </td>

                                        <td>

                                            <span class="badge badge-employer">
                                                Nhà tuyển dụng
                                            </span>

                                        </td>

                                        <td>

                                            <?php if ($employer["status"] === "active"): ?>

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

                                            <?php if (
                                                (int)$employer["id"] === $current_user_id
                                            ): ?>

                                                <span class="current-account">
                                                    Tài khoản hiện tại
                                                </span>

                                            <?php else: ?>

                                                <form
                                                    method="POST"
                                                    class="action-form"
                                                    onsubmit="return confirm('Bạn có chắc muốn thay đổi trạng thái tài khoản nhà tuyển dụng này?');">

                                                    <input
                                                        type="hidden"
                                                        name="action"
                                                        value="toggle_status">

                                                    <input
                                                        type="hidden"
                                                        name="user_id"
                                                        value="<?php echo htmlspecialchars($employer["id"]); ?>">

                                                    <?php if ($employer["status"] === "active"): ?>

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
                                                🏢
                                            </div>

                                            Không tìm thấy nhà tuyển dụng nào.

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
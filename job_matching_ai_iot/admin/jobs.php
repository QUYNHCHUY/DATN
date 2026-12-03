<?php

require_once "auth.php";

$message = "";
$message_type = "";

$current_user_name = $_SESSION["full_name"] ?? "Quản trị viên";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";
    $job_id = (int)($_POST["job_id"] ?? 0);

    if ($action === "toggle_status" && $job_id > 0) {

        $stmt = $conn->prepare("
            SELECT TOP 1 id, status
            FROM jobs
            WHERE id = ?
        ");

        $stmt->execute([$job_id]);

        $job = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$job) {

            $message = "Không tìm thấy tin tuyển dụng.";
            $message_type = "error";
        } else {

            /*
             * Hệ thống có thể sử dụng các trạng thái khác nhau
             * cho bảng jobs. Ở đây chỉ chuyển đổi giữa active
             * và inactive khi tin đang ở một trong hai trạng thái này.
             */

            if ($job["status"] === "active") {

                $new_status = "inactive";
            } elseif ($job["status"] === "inactive") {

                $new_status = "active";
            } else {

                $message = "Tin tuyển dụng hiện có trạng thái: " . $job["status"] . ". Không thực hiện thay đổi.";
                $message_type = "error";

                $new_status = null;
            }

            if ($new_status !== null) {

                $update = $conn->prepare("
                    UPDATE jobs
                    SET status = ?
                    WHERE id = ?
                ");

                $update->execute([
                    $new_status,
                    $job_id
                ]);

                $message = $new_status === "active"
                    ? "Đã kích hoạt tin tuyển dụng."
                    : "Đã ẩn tin tuyển dụng.";

                $message_type = "success";
            }
        }
    }
}

$search = trim($_GET["search"] ?? "");
$status_filter = trim($_GET["status"] ?? "");

$sql = "
    SELECT
        j.id,
        j.title,
        j.status,
        j.created_at,
        j.employer_id,
        u.full_name AS employer_name,
        u.email AS employer_email
    FROM jobs j
    LEFT JOIN users u
        ON j.employer_id = u.id
    WHERE 1 = 1
";

$params = [];

if ($search !== "") {

    $sql .= "
        AND (
            j.title LIKE ?
            OR u.full_name LIKE ?
            OR u.email LIKE ?
        )
    ";

    $search_value = "%" . $search . "%";

    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;
}

if ($status_filter !== "") {

    $sql .= "
        AND j.status = ?
    ";

    $params[] = $status_filter;
}

$sql .= "
    ORDER BY j.id DESC
";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Quản lý việc làm - Job Matching AI IoT</title>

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
            padding: 11px 13px;

            border: 1px solid #ccc;

            border-radius: 6px;

            font-size: 15px;

            background: white;
        }

        .form-group input {
            width: 320px;
        }

        .form-group select {
            width: 180px;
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

            min-width: 1100px;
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

            vertical-align: middle;
        }

        tbody tr:hover {
            background: #fafafa;
        }

        .id {
            width: 70px;

            font-weight: bold;

            color: #555;
        }

        .job-title {
            font-weight: bold;

            color: #222;

            min-width: 240px;
        }

        .employer {
            min-width: 220px;
        }

        .employer-name {
            font-weight: bold;

            color: #333;

            margin-bottom: 4px;
        }

        .employer-email {
            color: #777;

            font-size: 13px;
        }

        .date {
            color: #666;

            white-space: nowrap;
        }

        .badge {
            display: inline-block;

            padding: 6px 11px;

            border-radius: 20px;

            font-size: 13px;

            font-weight: bold;

            white-space: nowrap;
        }

        .badge-active {
            background: #e8f5e9;

            color: #2e7d32;
        }

        .badge-inactive {
            background: #ffebee;

            color: #c62828;
        }

        .badge-other {
            background: #fff3e0;

            color: #ef6c00;
        }

        .btn-toggle {
            padding: 8px 13px;

            border: none;

            border-radius: 5px;

            cursor: pointer;

            font-size: 13px;
        }

        .btn-hide {
            background: #ffebee;

            color: #c62828;
        }

        .btn-hide:hover {
            background: #ffcdd2;
        }

        .btn-show {
            background: #e8f5e9;

            color: #2e7d32;
        }

        .btn-show:hover {
            background: #c8e6c9;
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
                Quản lý việc làm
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
                    💼 Quản lý việc làm
                </h1>

                <p>
                    Theo dõi và quản lý toàn bộ tin tuyển dụng trên hệ thống.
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
                            placeholder="Tên việc làm, công ty hoặc email...">

                    </div>

                    <div class="form-group">

                        <label>
                            Trạng thái
                        </label>

                        <select name="status">

                            <option value="">
                                Tất cả
                            </option>

                            <option
                                value="active"
                                <?= $status_filter === "active" ? "selected" : "" ?>>
                                Đang hoạt động
                            </option>

                            <option
                                value="inactive"
                                <?= $status_filter === "inactive" ? "selected" : "" ?>>
                                Đã ẩn
                            </option>

                        </select>

                    </div>

                    <button
                        type="submit"
                        class="btn">
                        🔍 Tìm kiếm
                    </button>

                    <a
                        href="jobs.php"
                        class="btn btn-reset">
                        Xóa bộ lọc
                    </a>

                </form>

            </div>

            <div class="table-box">

                <div class="table-header">

                    <h2>
                        Danh sách tin tuyển dụng
                    </h2>

                    <div class="total">

                        Tổng số:

                        <strong>
                            <?php echo count($jobs); ?>
                        </strong>

                        tin tuyển dụng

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
                                    Tên việc làm
                                </th>

                                <th>
                                    Nhà tuyển dụng
                                </th>

                                <th>
                                    Trạng thái
                                </th>

                                <th>
                                    Ngày đăng
                                </th>

                                <th>
                                    Thao tác
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php if (count($jobs) > 0): ?>

                                <?php foreach ($jobs as $job): ?>

                                    <tr>

                                        <td class="id">

                                            <?php
                                            echo htmlspecialchars(
                                                $job["id"]
                                            );
                                            ?>

                                        </td>

                                        <td class="job-title">

                                            <?php
                                            echo htmlspecialchars(
                                                $job["title"]
                                            );
                                            ?>

                                        </td>

                                        <td class="employer">

                                            <div class="employer-name">

                                                <?php
                                                echo htmlspecialchars(
                                                    $job["employer_name"] ?? "Không xác định"
                                                );
                                                ?>

                                            </div>

                                            <div class="employer-email">

                                                <?php
                                                echo htmlspecialchars(
                                                    $job["employer_email"] ?? ""
                                                );
                                                ?>

                                            </div>

                                        </td>

                                        <td>

                                            <?php if ($job["status"] === "active"): ?>

                                                <span class="badge badge-active">
                                                    Đang hoạt động
                                                </span>

                                            <?php elseif ($job["status"] === "inactive"): ?>

                                                <span class="badge badge-inactive">
                                                    Đã ẩn
                                                </span>

                                            <?php else: ?>

                                                <span class="badge badge-other">

                                                    <?php
                                                    echo htmlspecialchars(
                                                        $job["status"]
                                                    );
                                                    ?>

                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td class="date">

                                            <?php

                                            if (!empty($job["created_at"])) {

                                                echo htmlspecialchars(
                                                    date(
                                                        "d/m/Y H:i",
                                                        strtotime($job["created_at"])
                                                    )
                                                );
                                            } else {

                                                echo "—";
                                            }

                                            ?>

                                        </td>

                                        <td>

                                            <?php if ($job["status"] === "active"): ?>

                                                <form
                                                    method="POST"
                                                    onsubmit="return confirm('Bạn có chắc muốn ẩn tin tuyển dụng này?');">

                                                    <input
                                                        type="hidden"
                                                        name="action"
                                                        value="toggle_status">

                                                    <input
                                                        type="hidden"
                                                        name="job_id"
                                                        value="<?php echo htmlspecialchars($job["id"]); ?>">

                                                    <button
                                                        type="submit"
                                                        class="btn-toggle btn-hide">
                                                        🔒 Ẩn tin
                                                    </button>

                                                </form>

                                            <?php elseif ($job["status"] === "inactive"): ?>

                                                <form
                                                    method="POST"
                                                    onsubmit="return confirm('Bạn có chắc muốn kích hoạt lại tin tuyển dụng này?');">

                                                    <input
                                                        type="hidden"
                                                        name="action"
                                                        value="toggle_status">

                                                    <input
                                                        type="hidden"
                                                        name="job_id"
                                                        value="<?php echo htmlspecialchars($job["id"]); ?>">

                                                    <button
                                                        type="submit"
                                                        class="btn-toggle btn-show">
                                                        🔓 Hiện tin
                                                    </button>

                                                </form>

                                            <?php else: ?>

                                                <span style="color:#888;">
                                                    Không thao tác
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>

                                    <td colspan="6">

                                        <div class="empty">

                                            <div class="empty-icon">
                                                💼
                                            </div>

                                            Không tìm thấy tin tuyển dụng nào.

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
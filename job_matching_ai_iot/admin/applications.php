<?php

require_once "auth.php";

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";

    if ($action === "update_status") {

        $application_id = (int)($_POST["application_id"] ?? 0);
        $status = trim($_POST["status"] ?? "");

        $allowed_statuses = [
            "pending",
            "reviewing",
            "accepted",
            "rejected"
        ];

        if ($application_id <= 0) {

            $message = "ID hồ sơ không hợp lệ.";
            $message_type = "error";
        } elseif (!in_array($status, $allowed_statuses, true)) {

            $message = "Trạng thái không hợp lệ.";
            $message_type = "error";
        } else {

            $sql = "UPDATE applications
                    SET status = ?
                    WHERE id = ?";

            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $status,
                $application_id
            ]);

            $message = "Cập nhật trạng thái hồ sơ thành công.";
            $message_type = "success";
        }
    }
}

$search = trim($_GET["search"] ?? "");
$status_filter = trim($_GET["status"] ?? "");

$sql = "
    SELECT
        a.id,
        a.status,
        a.candidate_id,
        a.job_id,
        u_candidate.full_name AS candidate_name,
        u_candidate.email AS candidate_email,
        j.title AS job_title,
        u_employer.full_name AS employer_name
    FROM applications a
    LEFT JOIN users u_candidate
        ON a.candidate_id = u_candidate.id
    LEFT JOIN jobs j
        ON a.job_id = j.id
    LEFT JOIN users u_employer
        ON j.employer_id = u_employer.id
    WHERE 1 = 1
";

$params = [];

if ($search !== "") {

    $sql .= "
        AND (
            u_candidate.full_name LIKE ?
            OR u_candidate.email LIKE ?
            OR j.title LIKE ?
            OR u_employer.full_name LIKE ?
        )
    ";

    $search_value = "%" . $search . "%";

    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;
}

if ($status_filter !== "") {

    $sql .= " AND a.status = ? ";

    $params[] = $status_filter;
}

$sql .= " ORDER BY a.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$applications = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Quản lý hồ sơ ứng tuyển - Admin</title>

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
            min-width: 900px;
        }

        th {
            background: #f5f7fa;
            color: #555;
            font-size: 13px;
            text-align: left;
            padding: 14px 12px;
            border-bottom: 1px solid #ddd;
        }

        td {
            padding: 14px 12px;
            border-bottom: 1px solid #eee;
            font-size: 13px;
        }

        tr:hover td {
            background: #fafcff;
        }

        .candidate-name {
            font-weight: bold;
            color: #123b6d;
        }

        .job-title {
            font-weight: 600;
        }

        .status-form {
            display: flex;
            gap: 6px;
            align-items: center;
        }

        .status-form select {
            height: 34px;
            border: 1px solid #d7dce2;
            border-radius: 5px;
            padding: 0 8px;
            font-size: 12px;
            outline: none;
        }

        .btn-update {
            height: 34px;
            padding: 0 10px;
            background: #1976d2;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
        }

        .btn-update:hover {
            background: #1565c0;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-reviewing {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-accepted {
            background: #d1fae5;
            color: #065f46;
        }

        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-other {
            background: #e5e7eb;
            color: #374151;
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

            <h1>Quản lý hồ sơ ứng tuyển</h1>

            <p>
                Theo dõi và quản lý các hồ sơ ứng tuyển trong hệ thống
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
                    placeholder="Tìm ứng viên, email, việc làm hoặc nhà tuyển dụng...">

                <select name="status">

                    <option value="">
                        Tất cả trạng thái
                    </option>

                    <option value="pending" <?= $status_filter === "pending" ? "selected" : "" ?>>
                        Chờ xử lý
                    </option>

                    <option value="reviewing" <?= $status_filter === "reviewing" ? "selected" : "" ?>>
                        Đang xem xét
                    </option>

                    <option value="accepted" <?= $status_filter === "accepted" ? "selected" : "" ?>>
                        Đã chấp nhận
                    </option>

                    <option value="rejected" <?= $status_filter === "rejected" ? "selected" : "" ?>>
                        Đã từ chối
                    </option>

                </select>

                <button type="submit" class="btn btn-search">
                    🔍 Tìm kiếm
                </button>

                <?php if ($search !== "" || $status_filter !== ""): ?>

                    <a href="applications.php" class="btn btn-reset">
                        Đặt lại
                    </a>

                <?php endif; ?>

            </form>

            <div class="total">

                Tổng số hồ sơ:
                <strong><?= count($applications) ?></strong>

            </div>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Ứng viên</th>

                            <th>Email</th>

                            <th>Việc làm</th>

                            <th>Nhà tuyển dụng</th>

                            <th>Trạng thái</th>

                            <th>Cập nhật</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if (count($applications) > 0): ?>

                            <?php foreach ($applications as $application): ?>

                                <?php

                                $status = strtolower(trim($application["status"] ?? ""));

                                $status_class = "status-other";

                                $status_text = $application["status"] ?? "Không xác định";

                                if ($status === "pending") {
                                    $status_class = "status-pending";
                                    $status_text = "Chờ xử lý";
                                } elseif ($status === "reviewing") {
                                    $status_class = "status-reviewing";
                                    $status_text = "Đang xem xét";
                                } elseif ($status === "accepted") {
                                    $status_class = "status-accepted";
                                    $status_text = "Đã chấp nhận";
                                } elseif ($status === "rejected") {
                                    $status_class = "status-rejected";
                                    $status_text = "Đã từ chối";
                                }

                                ?>

                                <tr>

                                    <td>
                                        #<?= (int)$application["id"] ?>
                                    </td>

                                    <td class="candidate-name">
                                        <?= htmlspecialchars($application["candidate_name"] ?? "Không xác định") ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($application["candidate_email"] ?? "") ?>
                                    </td>

                                    <td class="job-title">
                                        <?= htmlspecialchars($application["job_title"] ?? "Không xác định") ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($application["employer_name"] ?? "Không xác định") ?>
                                    </td>

                                    <td>

                                        <span class="status <?= $status_class ?>">
                                            <?= htmlspecialchars($status_text) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <form method="POST" class="status-form">

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="update_status">

                                            <input
                                                type="hidden"
                                                name="application_id"
                                                value="<?= (int)$application["id"] ?>">

                                            <select name="status">

                                                <option value="pending" <?= $status === "pending" ? "selected" : "" ?>>
                                                    Chờ xử lý
                                                </option>

                                                <option value="reviewing" <?= $status === "reviewing" ? "selected" : "" ?>>
                                                    Đang xem xét
                                                </option>

                                                <option value="accepted" <?= $status === "accepted" ? "selected" : "" ?>>
                                                    Đã chấp nhận
                                                </option>

                                                <option value="rejected" <?= $status === "rejected" ? "selected" : "" ?>>
                                                    Đã từ chối
                                                </option>

                                            </select>

                                            <button
                                                type="submit"
                                                class="btn-update">
                                                Lưu
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="7" class="empty">
                                    Không tìm thấy hồ sơ ứng tuyển.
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
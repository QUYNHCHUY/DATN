<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "employer") {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

$stmt = $conn->prepare("
    SELECT TOP 1 id, company_name
    FROM employer_profiles
    WHERE user_id = ?
");
$stmt->execute([$user_id]);

$employer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$employer) {
    die("Không tìm thấy thông tin nhà tuyển dụng.");
}

$employer_id = $employer["id"];

$stmt = $conn->prepare("
    SELECT
        qsl.id,
        qsl.scan_time,
        qsl.result,
        qsl.device_type,
        qsl.ip_address,

        u.full_name AS candidate_name,
        u.email AS candidate_email,
        u.phone AS candidate_phone,

        j.title AS job_title,

        a.id AS application_id,
        a.status AS application_status

    FROM qr_scan_logs qsl

    INNER JOIN candidate_qr_codes q
        ON q.id = qsl.qr_id

    INNER JOIN candidate_profiles cp
        ON cp.id = q.candidate_id

    INNER JOIN users u
        ON u.id = cp.user_id

    LEFT JOIN applications a
        ON a.id = qsl.application_id

    LEFT JOIN jobs j
        ON j.id = a.job_id

    WHERE qsl.employer_id = ?

    ORDER BY qsl.scan_time DESC
");

$stmt->execute([$employer_id]);

$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Lịch sử quét QR</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #333;
        }

        .main {
            margin-left: 240px;
            padding: 30px;
        }

        .header {
            background: white;
            padding: 20px 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        }

        .header h1 {
            margin: 0 0 8px 0;
            color: #0d47a1;
        }

        .header p {
            margin: 0;
            color: #666;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        th {
            background: #0d47a1;
            color: white;
            padding: 13px 10px;
            text-align: left;
            font-size: 14px;
        }

        td {
            padding: 13px 10px;
            border-bottom: 1px solid #e5e5e5;
            font-size: 14px;
            vertical-align: middle;
        }

        tr:hover {
            background: #f8fbff;
        }

        .badge-allowed {
            display: inline-block;
            background: #e8f5e9;
            color: #2e7d32;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 13px;
        }

        .badge-denied {
            display: inline-block;
            background: #ffebee;
            color: #c62828;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 13px;
        }

        .badge-status {
            display: inline-block;
            background: #e3f2fd;
            color: #1565c0;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
        }

        .empty {
            text-align: center;
            padding: 50px 20px;
            color: #777;
        }

        .empty-icon {
            font-size: 45px;
            margin-bottom: 15px;
        }

        @media (max-width: 900px) {

            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .main {
                margin-left: 0;
                padding: 20px;
            }

        }
    </style>

</head>

<body>

    <?php include "sidebar.php"; ?>

    <div class="main">

        <div class="header">

            <h1>Lịch sử quét QR</h1>

            <p>
                Theo dõi lịch sử nhà tuyển dụng đã quét mã QR của ứng viên.
            </p>

        </div>


        <div class="card">

            <?php if (count($logs) > 0): ?>

                <table>

                    <thead>

                        <tr>

                            <th>STT</th>

                            <th>Ứng viên</th>

                            <th>Email</th>

                            <th>Số điện thoại</th>

                            <th>Vị trí ứng tuyển</th>

                            <th>Thời gian quét</th>

                            <th>Thiết bị</th>

                            <th>Kết quả</th>

                            <th>Trạng thái ứng tuyển</th>

                            <th>IP</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($logs as $index => $log): ?>

                            <tr>

                                <td>
                                    <?= $index + 1 ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars($log["candidate_name"] ?? "Không xác định") ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars($log["candidate_email"] ?? "—") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($log["candidate_phone"] ?? "—") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($log["job_title"] ?? "—") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($log["scan_time"] ?? "—") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($log["device_type"] ?? "—") ?>
                                </td>

                                <td>

                                    <?php if ($log["result"] === "allowed"): ?>

                                        <span class="badge-allowed">
                                            Được phép
                                        </span>

                                    <?php else: ?>

                                        <span class="badge-denied">
                                            Từ chối
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <?php if (!empty($log["application_status"])): ?>

                                        <span class="badge-status">
                                            <?= htmlspecialchars($log["application_status"]) ?>
                                        </span>

                                    <?php else: ?>

                                        —

                                    <?php endif; ?>

                                </td>

                                <td>
                                    <?= htmlspecialchars($log["ip_address"] ?? "—") ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            <?php else: ?>

                <div class="empty">

                    <div class="empty-icon">
                        📱
                    </div>

                    <h3>Chưa có lịch sử quét QR</h3>

                    <p>
                        Khi nhà tuyển dụng quét mã QR của ứng viên,
                        lịch sử quét sẽ được hiển thị tại đây.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </div>

</body>

</html>
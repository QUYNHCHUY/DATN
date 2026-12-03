<?php

require_once "auth.php";

$stats = [
    "users" => 0,
    "candidates" => 0,
    "employers" => 0,
    "jobs" => 0,
    "applications" => 0,
    "interviews" => 0,
    "ai_recommendations" => 0,
    "qr_scan_logs" => 0
];

$stmt = $conn->query("SELECT COUNT(*) FROM users");
$stats["users"] = (int)$stmt->fetchColumn();

$stmt = $conn->query("SELECT COUNT(*) FROM candidate_profiles");
$stats["candidates"] = (int)$stmt->fetchColumn();

$stmt = $conn->query("SELECT COUNT(*) FROM employer_profiles");
$stats["employers"] = (int)$stmt->fetchColumn();

$stmt = $conn->query("SELECT COUNT(*) FROM jobs");
$stats["jobs"] = (int)$stmt->fetchColumn();

$stmt = $conn->query("SELECT COUNT(*) FROM applications");
$stats["applications"] = (int)$stmt->fetchColumn();

$stmt = $conn->query("SELECT COUNT(*) FROM interviews");
$stats["interviews"] = (int)$stmt->fetchColumn();

$stmt = $conn->query("SELECT COUNT(*) FROM ai_recommendations");
$stats["ai_recommendations"] = (int)$stmt->fetchColumn();

$stmt = $conn->query("SELECT COUNT(*) FROM qr_scan_logs");
$stats["qr_scan_logs"] = (int)$stmt->fetchColumn();

$avatar = strtoupper(substr($current_user["full_name"], 0, 1));

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Trang quản trị - Job Matching AI IoT</title>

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

        .welcome {
            background: white;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 28px;

            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .welcome h1 {
            color: #0d47a1;
            font-size: 34px;
            margin-bottom: 10px;
        }

        .welcome p {
            font-size: 18px;
            color: #666;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 22px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 27px;

            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .stat-card h3 {
            color: #666;
            font-size: 17px;
            margin-bottom: 15px;
        }

        .stat-number {
            color: #0d47a1;
            font-size: 40px;
            font-weight: bold;
        }

        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 28px;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 30px;

            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .card h2 {
            font-size: 25px;
            margin-bottom: 18px;
            color: #222;
        }

        .card p {
            color: #666;
            font-size: 17px;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .btn {
            display: inline-block;
            padding: 12px 20px;

            background: #0d47a1;
            color: white;

            text-decoration: none;
            border-radius: 7px;

            font-size: 16px;
            border: none;
        }

        .btn:hover {
            background: #083b88;
        }

        .btn-secondary {
            background: #eef3ff;
            color: #0d47a1;
            margin-left: 8px;
        }

        .btn-secondary:hover {
            background: #dce7ff;
        }

        @media (max-width: 1100px) {

            .stats {
                grid-template-columns: repeat(2, 1fr);
            }

        }

        @media (max-width: 800px) {

            .main {
                margin-left: 240px;
            }

            .grid {
                grid-template-columns: 1fr;
            }

        }
    </style>

</head>

<body>

    <?php include "sidebar.php"; ?>

    <div class="main">

        <div class="header">

            <h2>
                Trang quản trị
            </h2>

            <div class="user-info">

                <div class="avatar">
                    <?php echo htmlspecialchars($avatar); ?>
                </div>

                <span>
                    <?php echo htmlspecialchars($current_user["full_name"]); ?>
                </span>

            </div>

        </div>

        <div class="content">

            <div class="welcome">

                <h1>
                    Xin chào,
                    <?php echo htmlspecialchars($current_user["full_name"]); ?>!
                </h1>

                <p>
                    Chào mừng bạn đến với khu vực quản trị hệ thống Job Matching AI IoT.
                </p>

            </div>

            <div class="stats">

                <div class="stat-card">
                    <h3>Tổng người dùng</h3>
                    <div class="stat-number">
                        <?php echo $stats["users"]; ?>
                    </div>
                </div>

                <div class="stat-card">
                    <h3>Ứng viên</h3>
                    <div class="stat-number">
                        <?php echo $stats["candidates"]; ?>
                    </div>
                </div>

                <div class="stat-card">
                    <h3>Nhà tuyển dụng</h3>
                    <div class="stat-number">
                        <?php echo $stats["employers"]; ?>
                    </div>
                </div>

                <div class="stat-card">
                    <h3>Việc làm</h3>
                    <div class="stat-number">
                        <?php echo $stats["jobs"]; ?>
                    </div>
                </div>

                <div class="stat-card">
                    <h3>Hồ sơ ứng tuyển</h3>
                    <div class="stat-number">
                        <?php echo $stats["applications"]; ?>
                    </div>
                </div>

                <div class="stat-card">
                    <h3>Lịch phỏng vấn</h3>
                    <div class="stat-number">
                        <?php echo $stats["interviews"]; ?>
                    </div>
                </div>

                <div class="stat-card">
                    <h3>Gợi ý AI</h3>
                    <div class="stat-number">
                        <?php echo $stats["ai_recommendations"]; ?>
                    </div>
                </div>

                <div class="stat-card">
                    <h3>Lượt quét QR</h3>
                    <div class="stat-number">
                        <?php echo $stats["qr_scan_logs"]; ?>
                    </div>
                </div>

            </div>

            <div class="grid">

                <div class="card">

                    <h2>
                        👥 Quản lý người dùng
                    </h2>

                    <p>
                        Quản lý tài khoản ứng viên, nhà tuyển dụng và tài khoản quản trị trong hệ thống.
                    </p>

                    <a href="users.php" class="btn">
                        Quản lý người dùng
                    </a>

                </div>

                <div class="card">

                    <h2>
                        💼 Quản lý việc làm
                    </h2>

                    <p>
                        Theo dõi và quản lý toàn bộ tin tuyển dụng được đăng trên hệ thống.
                    </p>

                    <a href="jobs.php" class="btn">
                        Quản lý việc làm
                    </a>

                </div>

            </div>

        </div>

    </div>

</body>

</html>
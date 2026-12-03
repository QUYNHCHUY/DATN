<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

if (($_SESSION["role"] ?? "") !== "candidate") {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];
$full_name = $_SESSION["full_name"] ?? "Ứng viên";

function e($value)
{
    return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");
}

$applications = [];
$error = "";

try {
    $stmt = $conn->prepare("
    SELECT TOP 1 id
    FROM candidate_profiles
    WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);
    $candidate_id = $stmt->fetchColumn();

    if ($candidate_id) {
        $stmt = $conn->prepare("
            SELECT *
            FROM applications
            WHERE candidate_id = ?
            ORDER BY id DESC
        ");
        $stmt->execute([$candidate_id]);
        $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $ex) {
    $error = "Không thể tải danh sách ứng tuyển. Vui lòng kiểm tra cơ sở dữ liệu.";
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Việc làm đã ứng tuyển</title>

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

        /* MENU GIỐNG DASHBOARD */

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 240px;
            height: 100vh;
            background: #1565c0;
            color: white;
            padding: 25px 15px;
            overflow-y: auto;
            z-index: 1000;
        }

        .logo {
            text-align: center;
            font-size: 21px;
            font-weight: bold;
            margin-bottom: 35px;
        }

        .menu {
            list-style: none;
        }

        .menu li {
            margin-bottom: 8px;
        }

        .menu a {
            display: block;
            padding: 13px 15px;
            color: white;
            text-decoration: none;
            border-radius: 7px;
            font-size: 15px;
        }

        .menu a:hover {
            background: rgba(255, 255, 255, 0.15);
        }

        .menu a.active {
            background: rgba(255, 255, 255, 0.2);
        }

        /* NỘI DUNG CHÍNH */

        .main {
            margin-left: 240px;
            min-height: 100vh;
        }

        .header {
            height: 70px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 30px;
            border-bottom: 1px solid #e5e5e5;
        }

        .header h2 {
            font-size: 22px;
            color: #222;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .content {
            padding: 30px;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .card h3 {
            margin-top: 0;
            margin-bottom: 15px;
            color: #1565c0;
        }

        .card p {
            color: #555;
            line-height: 1.6;
            margin-bottom: 10px;
        }

        .btn {
            display: inline-block;
            background: #1565c0;
            color: white;
            padding: 11px 17px;
            text-decoration: none;
            border-radius: 6px;
            margin-top: 5px;
        }

        .btn:hover {
            background: #0d47a1;
        }

        .empty {
            text-align: center;
            padding: 45px 20px;
        }

        .empty h3 {
            margin-bottom: 12px;
        }

        .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 5px;
            background: #e3f2fd;
            color: #1565c0;
            font-size: 14px;
        }

        @media (max-width: 1000px) {
            .content {
                padding: 20px;
            }
        }

        @media (max-width: 700px) {
            .sidebar {
                width: 190px;
            }

            .main {
                margin-left: 190px;
            }

            .header {
                padding: 0 15px;
                gap: 12px;
                flex-wrap: wrap;
            }

            .header h2 {
                font-size: 18px;
            }

            .content {
                padding: 15px;
            }

            .card {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

    <?php require_once __DIR__ . "/sidebar.php"; ?>

    <div class="main">

        <div class="header">
            <h2>📋 Việc làm đã ứng tuyển</h2>

            <div class="user-info">
                <span>👤
                    <?= e($full_name) ?>
                </span>
            </div>
        </div>

        <div class="content">

            <div class="card">
                <h3>Danh sách ứng tuyển</h3>

                <p>
                    Theo dõi các công việc bạn đã nộp hồ sơ
                    và trạng thái xét duyệt.
                </p>

                <p>
                    <strong>Tổng số hồ sơ:</strong>
                    <?= count($applications) ?>
                </p>
            </div>

            <?php if ($error): ?>

                <div class="card">
                    <p>
                        <?= e($error) ?>
                    </p>
                </div>

            <?php elseif (empty($applications)): ?>

                <div class="card empty">
                    <h3>Bạn chưa ứng tuyển công việc nào</h3>

                    <p>
                        Hãy tìm kiếm và ứng tuyển công việc phù hợp.
                    </p>

                    <a href="jobs.php" class="btn">
                        Tìm việc ngay
                    </a>
                </div>

            <?php else: ?>

                <?php foreach ($applications as $app): ?>

                    <div class="card">

                        <h3>
                            Hồ sơ ứng tuyển #
                            <?= (int) $app["id"] ?>
                        </h3>

                        <p>
                            <strong>Mã công việc:</strong>
                            <?= e($app["job_id"] ?? "Chưa có") ?>
                        </p>

                        <p>
                            <strong>Trạng thái:</strong>
                            <span class="status">
                                <?= e($app["status"] ?? "Chưa cập nhật") ?>
                            </span>
                        </p>

                        <?php if (!empty($app["applied_at"])): ?>
                            <p>
                                <strong>Ngày ứng tuyển:</strong>
                                <?= e($app["applied_at"]) ?>
                            </p>
                        <?php endif; ?>

                        <?php if (!empty($app["job_id"])): ?>
                            <a class="btn" href="job_detail.php?id=<?= (int) $app["job_id"] ?>">
                                Xem công việc
                            </a>
                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>
    </div>

</body>

</html>
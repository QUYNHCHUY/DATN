<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

if (($_SESSION["role"] ?? "") !== "employer") {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];
$full_name = $_SESSION["full_name"] ?? "Nhà tuyển dụng";

function e($value)
{
    return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");
}

$notifications = [];
$error = "";

try {
    $stmt = $conn->prepare("
        SELECT *
        FROM notifications
        WHERE user_id = ?
        ORDER BY id DESC
    ");
    $stmt->execute([$user_id]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $ex) {
    $error = "Không thể tải thông báo. Vui lòng kiểm tra bảng notifications.";
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thông báo - Nhà tuyển dụng</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            color: #333;
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 240px;
            height: 100vh;
            background: #1565c0;
            padding: 25px 15px;
            overflow-y: auto;
        }

        .logo {
            color: white;
            font-size: 21px;
            font-weight: bold;
            text-align: center;
            margin-bottom: 35px;
        }

        .sidebar a {
            display: block;
            padding: 13px 15px;
            margin-bottom: 8px;
            color: white;
            text-decoration: none;
            border-radius: 7px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: rgba(255, 255, 255, 0.2);
        }

        .main {
            margin-left: 240px;
            min-height: 100vh;
        }

        .header {
            background: white;
            padding: 22px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .header h2 {
            margin: 0;
            font-size: 22px;
        }

        .content {
            padding: 30px;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 18px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .card h3 {
            color: #1565c0;
            margin-top: 0;
        }

        .card p {
            line-height: 1.6;
        }

        .date {
            color: #888;
            font-size: 13px;
        }

        .empty {
            text-align: center;
            padding: 45px 20px;
        }

        @media(max-width: 700px) {
            .sidebar {
                width: 180px;
            }

            .main {
                margin-left: 180px;
            }

            .content {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

    <?php include __DIR__ . "/sidebar.php"; ?>

    <div class="main">

        <div class="header">
            <h2>🔔 Thông báo</h2>
            <span>👤 <?= e($full_name) ?></span>
        </div>

        <div class="content">

            <div class="card">
                <h3>Thông báo của nhà tuyển dụng</h3>
                <p>
                    Theo dõi các thông báo liên quan đến
                    hoạt động tuyển dụng và tài khoản của bạn.
                </p>

                <p>
                    <strong>Tổng số thông báo:</strong>
                    <?= count($notifications) ?>
                </p>
            </div>

            <?php if ($error): ?>

                <div class="card">
                    <p><?= e($error) ?></p>
                </div>

            <?php elseif (empty($notifications)): ?>

                <div class="card empty">
                    <h3>🔔 Chưa có thông báo</h3>
                    <p>
                        Hiện tại bạn chưa nhận được thông báo nào.
                    </p>
                </div>

            <?php else: ?>

                <?php foreach ($notifications as $notification): ?>

                    <div class="card">

                        <h3>
                            <?= e(
                                $notification["title"]
                                ?? "Thông báo"
                            ) ?>
                        </h3>

                        <p>
                            <?= nl2br(e(
                                $notification["message"]
                                ?? ""
                            )) ?>
                        </p>

                        <?php if (!empty($notification["created_at"])): ?>
                            <p class="date">
                                🕒 <?= e($notification["created_at"]) ?>
                            </p>
                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>
    </div>

</body>

</html>
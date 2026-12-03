<?php
session_start();
require_once "../config/database.php";

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "candidate"
) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

// Đánh dấu tất cả thông báo đã đọc
if (isset($_GET["read_all"]) && $_GET["read_all"] === "1") {
    $stmtReadAll = $conn->prepare("
        UPDATE notifications
        SET is_read = 1
        WHERE user_id = ?
    ");
    $stmtReadAll->execute([$user_id]);

    header("Location: notifications.php");
    exit();
}

// Đánh dấu một thông báo đã đọc
if (isset($_GET["read"]) && is_numeric($_GET["read"])) {
    $notification_id = (int) $_GET["read"];

    $stmtRead = $conn->prepare("
        UPDATE notifications
        SET is_read = 1
        WHERE id = ?
          AND user_id = ?
    ");
    $stmtRead->execute([$notification_id, $user_id]);

    header("Location: notifications.php");
    exit();
}

// Lấy danh sách thông báo
$stmtNotifications = $conn->prepare("
    SELECT
        id,
        title,
        message,
        type,
        is_read,
        created_at
    FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$stmtNotifications->execute([$user_id]);
$notifications = $stmtNotifications->fetchAll(PDO::FETCH_ASSOC);

// Đếm thông báo chưa đọc
$stmtUnread = $conn->prepare("
    SELECT COUNT(*)
    FROM notifications
    WHERE user_id = ?
      AND is_read = 0
");
$stmtUnread->execute([$user_id]);
$unreadCount = (int) $stmtUnread->fetchColumn();

// Hàm xử lý dữ liệu HTML
function e($value)
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thông báo</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f7fb;
            color: #333;
        }

        /* Sidebar dùng chung */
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

        /* Nội dung luôn cách sidebar 240px */
        .main {
            margin-left: 240px;
            padding: 30px;
            min-height: 100vh;
            min-width: 0;
        }

        .container {
            width: 100%;
            max-width: 1000px;
            margin: 0 auto;
        }

        .header {
            background: #2563eb;
            color: white;
            padding: 30px;
            border-radius: 12px 12px 0 0;
        }

        .header h1 {
            font-size: 30px;
            margin-bottom: 8px;
        }

        .header p {
            font-size: 15px;
            line-height: 1.6;
        }

        .content {
            background: white;
            padding: 30px;
            border-radius: 0 0 12px 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            gap: 15px;
            flex-wrap: wrap;
        }

        .unread {
            font-size: 16px;
            color: #475569;
        }

        .unread strong {
            color: #2563eb;
        }

        .read-all {
            display: inline-block;
            padding: 10px 15px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 7px;
            font-size: 14px;
        }

        .read-all:hover {
            background: #1d4ed8;
        }

        .notification {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            overflow-wrap: anywhere;
        }

        .notification.unread-box {
            background: #eff6ff;
            border-left: 5px solid #2563eb;
        }

        .notification.read-box {
            background: #ffffff;
        }

        .notification-title {
            font-size: 18px;
            font-weight: bold;
            color: #1e293b;
            margin-bottom: 8px;
            line-height: 1.5;
        }

        .notification-message {
            color: #475569;
            line-height: 1.7;
            margin-bottom: 12px;
            overflow-wrap: anywhere;
        }

        .notification-time {
            color: #94a3b8;
            font-size: 13px;
        }

        .badge {
            display: inline-block;
            background: #2563eb;
            color: white;
            font-size: 12px;
            padding: 4px 8px;
            border-radius: 12px;
            margin-left: 8px;
            vertical-align: middle;
        }

        .read-button {
            display: inline-block;
            margin-top: 12px;
            color: #2563eb;
            text-decoration: none;
            font-size: 14px;
        }

        .read-button:hover {
            text-decoration: underline;
        }

        .empty {
            text-align: center;
            padding: 50px 20px;
            color: #64748b;
            font-size: 16px;
            line-height: 1.6;
            background: #f8fafc;
            border-radius: 10px;
        }

        .back {
            display: inline-block;
            margin-top: 25px;
            padding: 11px 18px;
            background: #e5e7eb;
            color: #374151;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
        }

        .back:hover {
            background: #d1d5db;
        }

        /* Giữ nguyên chiều rộng sidebar trên mọi màn hình */
        @media (max-width: 1000px) {
            .sidebar {
                width: 240px;
            }

            .main {
                margin-left: 240px;
                padding: 20px;
            }

            .header {
                padding: 25px;
            }

            .content {
                padding: 22px;
            }
        }

        @media (max-width: 700px) {
            .sidebar {
                width: 240px;
            }

            .main {
                margin-left: 240px;
                padding: 12px;
            }

            .header {
                padding: 18px;
            }

            .header h1 {
                font-size: 25px;
            }

            .content {
                padding: 16px;
            }

            .toolbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .notification {
                padding: 16px;
            }
        }
    </style>
</head>

<body>

    <?php require_once __DIR__ . "/sidebar.php"; ?>

    <div class="main">
        <div class="container">

            <div class="header">
                <h1>Thông báo</h1>
                <p>Các thông báo liên quan đến hồ sơ và việc làm của bạn</p>
            </div>

            <div class="content">

                <div class="toolbar">
                    <div class="unread">
                        Có <strong>
                            <?= $unreadCount ?>
                        </strong>
                        thông báo chưa đọc
                    </div>

                    <?php if ($unreadCount > 0): ?>
                        <a href="notifications.php?read_all=1" class="read-all">
                            Đánh dấu tất cả đã đọc
                        </a>
                    <?php endif; ?>
                </div>

                <?php if (empty($notifications)): ?>

                    <div class="empty">
                        Bạn chưa có thông báo nào.
                    </div>

                <?php else: ?>

                    <?php foreach ($notifications as $notification): ?>

                        <?php
                        $isUnread = (int) $notification["is_read"] === 0;
                        ?>

                        <div class="notification <?= $isUnread ? "unread-box" : "read-box" ?>">

                            <div class="notification-title">
                                <?= e($notification["title"]) ?>

                                <?php if ($isUnread): ?>
                                    <span class="badge">Mới</span>
                                <?php endif; ?>
                            </div>

                            <div class="notification-message">
                                <?= nl2br(e($notification["message"])) ?>
                            </div>

                            <div class="notification-time">
                                <?php
                                if (!empty($notification["created_at"])) {
                                    $timestamp = strtotime($notification["created_at"]);

                                    echo $timestamp !== false
                                        ? date("d/m/Y H:i", $timestamp)
                                        : "Chưa xác định thời gian";
                                } else {
                                    echo "Chưa xác định thời gian";
                                }
                                ?>
                            </div>

                            <?php if ($isUnread): ?>
                                <a href="notifications.php?read=<?= (int) $notification["id"] ?>"
                                    class="read-button"
                                    >
                                    Đánh dấu đã đọc
                                </a>
                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

                <a href="dashboard.php" class="back">
                    ← Quay lại Tổng quan
                </a>

            </div>
        </div>
    </div>

</body>

</html>
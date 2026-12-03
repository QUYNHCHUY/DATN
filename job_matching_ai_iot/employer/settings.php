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
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

$user = null;
$error = "";

try {
    $stmt = $conn->prepare("
        SELECT TOP 1 *
        FROM users
        WHERE id = ?
    ");

    $stmt->execute([$user_id]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $ex) {
    $error = "Không thể tải thông tin tài khoản.";
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Cài đặt tài khoản - Nhà tuyển dụng</title>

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

        .main {
            margin-left: 240px;
            min-height: 100vh;
        }

        .header {
            background: #fff;
            padding: 22px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e5e7eb;
        }

        .header h2 {
            margin: 0;
            font-size: 22px;
            color: #0d47a1;
        }

        .user-info {
            font-size: 15px;
            font-weight: 500;
            color: #444;
        }

        .content {
            padding: 30px;
        }

        .card {
            background: white;
            padding: 28px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .card h3 {
            margin-top: 0;
            margin-bottom: 18px;
            color: #0d47a1;
            font-size: 19px;
        }

        .card p {
            line-height: 1.6;
        }

        .field {
            margin: 20px 0;
        }

        .field label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .field input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            background: #f8f9fa;
            font-size: 15px;
            color: #333;
        }

        .field input:focus {
            outline: none;
        }

        .btn {
            display: inline-block;
            padding: 12px 20px;
            background: #0d47a1;
            border-radius: 6px;
            text-decoration: none;
            color: white;
            margin-top: 10px;
            font-size: 14px;
            transition: 0.2s;
        }

        .btn:hover {
            background: #1565c0;
        }

        .btn-logout {
            background: #dc3545;
        }

        .btn-logout:hover {
            background: #b02a37;
        }

        .note {
            color: #777;
            font-size: 14px;
        }

        .error {
            color: #dc3545;
            background: #fff0f0;
            padding: 15px;
            border-radius: 6px;
        }

        @media (max-width: 900px) {
            .main {
                margin-left: 220px;
            }
        }

        @media (max-width: 600px) {
            .header {
                padding: 18px;
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .content {
                padding: 15px;
            }

            .card {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

    <?php include __DIR__ . "/sidebar.php"; ?>

    <div class="main">

        <div class="header">

            <h2>⚙️ Cài đặt tài khoản</h2>

            <div class="user-info">
                👤 <?= e($full_name) ?>
            </div>

        </div>

        <div class="content">

            <div class="card">

                <h3>👤 Thông tin tài khoản nhà tuyển dụng</h3>

                <p>
                    Xem thông tin tài khoản đang sử dụng
                    trong hệ thống tuyển dụng.
                </p>

                <?php if ($error): ?>

                    <p class="error">
                        <?= e($error) ?>
                    </p>

                <?php elseif ($user): ?>

                    <div class="field">
                        <label>Họ và tên</label>

                        <input type="text" value="<?= e($user["full_name"] ?? $full_name) ?>" readonly>
                    </div>

                    <div class="field">
                        <label>Địa chỉ Email</label>

                        <input type="text" value="<?= e($user["email"] ?? "") ?>" readonly>
                    </div>

                    <div class="field">
                        <label>Vai trò tài khoản</label>

                        <input type="text" value="Nhà tuyển dụng" readonly>
                    </div>

                    <p class="note">
                        Thông tin tài khoản hiện ở chế độ xem.
                        Chức năng thay đổi email và mật khẩu
                        sẽ được bổ sung sau.
                    </p>

                    <a href="profile.php" class="btn">
                        🏢 Chỉnh sửa hồ sơ công ty
                    </a>

                <?php else: ?>

                    <p class="error">
                        Không tìm thấy thông tin tài khoản.
                    </p>

                <?php endif; ?>

            </div>

            <div class="card">

                <h3>🔐 Bảo mật tài khoản</h3>

                <p>
                    Để bảo vệ thông tin tuyển dụng,
                    dữ liệu ứng viên và thông tin doanh nghiệp,
                    bạn nên đăng xuất sau khi sử dụng hệ thống.
                </p>

                <a href="../auth/logout.php" class="btn btn-logout">
                    🚪 Đăng xuất
                </a>

            </div>

        </div>

    </div>

</body>

</html>
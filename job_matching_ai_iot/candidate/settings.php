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
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

$error = "";
$user = null;

try {
    $stmt = $conn->prepare("
        SELECT TOP 1*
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
    <title>Cài đặt tài khoản</title>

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

        /* Sidebar đồng bộ với các trang ứng viên */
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

        .menu a,
        .sidebar a {
            display: block;
            padding: 13px 15px;
            color: white;
            text-decoration: none;
            border-radius: 7px;
            font-size: 15px;
        }

        .menu a:hover,
        .menu a.active,
        .sidebar a:hover,
        .sidebar a.active {
            background: rgba(255, 255, 255, 0.2);
        }

        /* Nội dung luôn cách sidebar 240px */
        .main {
            margin-left: 240px;
            min-height: 100vh;
            min-width: 0;
        }

        .header {
            background: white;
            padding: 22px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .header h2 {
            margin: 0;
            font-size: 24px;
        }

        .header span {
            overflow-wrap: anywhere;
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
            margin-bottom: 15px;
            color: #1565c0;
            font-size: 20px;
        }

        .card>p {
            line-height: 1.6;
        }

        .field {
            margin: 20px 0;
        }

        .field label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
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

        .btn {
            display: inline-block;
            margin-top: 15px;
            padding: 12px 20px;
            background: #1565c0;
            border-radius: 6px;
            text-decoration: none;
            color: white;
            font-size: 14px;
            transition: background 0.2s;
        }

        .btn:hover {
            background: #0d47a1;
        }

        .note {
            color: #777;
            font-size: 14px;
            line-height: 1.6;
        }

        .error {
            padding: 12px 15px;
            background: #fee2e2;
            color: #b91c1c;
            border-radius: 6px;
            line-height: 1.6;
        }

        @media (max-width: 1000px) {
            .sidebar {
                width: 240px;
            }

            .main {
                margin-left: 240px;
            }

            .header {
                padding: 20px;
            }

            .content {
                padding: 20px;
            }

            .card {
                padding: 22px;
            }
        }

        @media (max-width: 700px) {
            .sidebar {
                width: 240px;
            }

            .main {
                margin-left: 240px;
            }

            .header {
                padding: 16px;
                align-items: flex-start;
                flex-direction: column;
            }

            .header h2 {
                font-size: 21px;
            }

            .content {
                padding: 12px;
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
            <h2>⚙️ Cài đặt tài khoản</h2>
            <span>
                👤
                <?= e($full_name) ?>
            </span>
        </div>

        <div class="content">

            <div class="card">
                <h3>Thông tin tài khoản</h3>
                <p>Xem thông tin đăng nhập của bạn.</p>

                <?php if ($error): ?>

                    <p class="error">
                        <?= e($error) ?>
                    </p>

                <?php elseif ($user): ?>

                    <div class="field">
                        <label>Họ và tên</label>
                        <input type="text" value="<?= e($user["full_name"] ?? $full_name) ?>"
                        readonly
                        >
                    </div>

                    <div class="field">
                        <label>Email</label>
                        <input type="text" value="<?= e($user["email"] ?? "") ?>"
                        readonly
                        >
                    </div>

                    <div class="field">
                        <label>Vai trò</label>
                        <input type="text" value="Ứng viên" readonly>
                    </div>

                    <p class="note">
                        Thông tin hiện ở chế độ xem.
                        Chức năng đổi email và mật khẩu sẽ được bổ sung sau.
                    </p>

                    <a href="profile.php" class="btn">
                        Chỉnh sửa hồ sơ ứng viên
                    </a>

                <?php else: ?>

                    <p>Không tìm thấy tài khoản.</p>

                <?php endif; ?>
            </div>

            <div class="card">
                <h3>Bảo mật tài khoản</h3>

                <p>
                    Để bảo vệ tài khoản, hãy đăng xuất
                    khi không sử dụng website.
                </p>

                <a href="../auth/logout.php" class="btn">
                    🚪 Đăng xuất
                </a>
            </div>

        </div>
    </div>

</body>

</html>
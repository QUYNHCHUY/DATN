<?php

session_start();

require_once "../config/database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {

        $message = "Vui lòng nhập email và mật khẩu.";

    } else {

        $sql = "SELECT TOP 1 id, full_name, email, password, role, status
                FROM users
                WHERE email = ?";

        $stmt = $conn->prepare($sql);
        $stmt->execute([$email]);

        $user = $stmt->fetch();

        if (!$user) {

            $message = "Email hoặc mật khẩu không đúng.";

        } elseif ($user["status"] !== "active") {

            $message = "Tài khoản hiện không hoạt động.";

        } elseif (!password_verify($password, $user["password"])) {

            $message = "Email hoặc mật khẩu không đúng.";

        } else {

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["full_name"] = $user["full_name"];
            $_SESSION["email"] = $user["email"];
            $_SESSION["role"] = $user["role"];

            if ($user["role"] === "candidate") {

                header("Location: ../candidate/dashboard.php");
                exit;

            } elseif ($user["role"] === "employer") {

                header("Location: ../employer/dashboard.php");
                exit;

            } elseif ($user["role"] === "admin") {

                header("Location: ../admin/dashboard.php");
                exit;
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Đăng nhập - Job Matching AI IoT</title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            min-height: 100vh;

            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-container {
            width: 420px;
            background: white;

            padding: 35px;

            border-radius: 12px;

            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        h1 {
            text-align: center;
            color: #1565c0;
            margin-bottom: 10px;
        }

        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;

            font-weight: bold;
            color: #333;
        }

        .form-group input {
            width: 100%;

            padding: 12px;

            border: 1px solid #ccc;

            border-radius: 6px;

            font-size: 15px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #1565c0;
        }

        .btn-login {
            width: 100%;

            padding: 12px;

            border: none;

            border-radius: 6px;

            background: #1565c0;

            color: white;

            font-size: 16px;

            cursor: pointer;
        }

        .btn-login:hover {
            background: #0d47a1;
        }

        .message {
            background: #ffebee;

            color: #c62828;

            padding: 10px;

            border-radius: 6px;

            margin-bottom: 15px;

            text-align: center;
        }

        .register-link {
            text-align: center;

            margin-top: 20px;
        }

        .register-link a {
            color: #1565c0;

            text-decoration: none;

            font-weight: bold;
        }

    </style>

</head>

<body>

<div class="login-container">

    <h1>Đăng nhập</h1>

    <p class="subtitle">
        Hệ thống tìm kiếm và gợi ý việc làm
    </p>

    <?php if ($message !== ""): ?>

        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>

    <form method="POST">

        <div class="form-group">

            <label>Email</label>

            <input
                type="email"
                name="email"
                placeholder="Nhập email"
                required
            >

        </div>

        <div class="form-group">

            <label>Mật khẩu</label>

            <input
                type="password"
                name="password"
                placeholder="Nhập mật khẩu"
                required
            >

        </div>

        <button
            type="submit"
            class="btn-login"
        >
            Đăng nhập
        </button>

    </form>

    <div class="register-link">

        Chưa có tài khoản?

        <a href="register.php">
            Đăng ký
        </a>

    </div>

</div>

</body>

</html>
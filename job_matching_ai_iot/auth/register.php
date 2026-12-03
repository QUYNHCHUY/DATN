<?php

require_once "../config/database.php";

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";
    $phone = trim($_POST["phone"] ?? "");
    $role = $_POST["role"] ?? "";

    if ($full_name === "" || $email === "" || $password === "" || $confirm_password === "" || $role === "") {
        $message = "Vui lòng nhập đầy đủ thông tin.";
        $message_type = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Email không hợp lệ.";
        $message_type = "error";
    } elseif ($password !== $confirm_password) {
        $message = "Mật khẩu xác nhận không trùng khớp.";
        $message_type = "error";
    } elseif (strlen($password) < 6) {
        $message = "Mật khẩu phải có ít nhất 6 ký tự.";
        $message_type = "error";
    } elseif (!in_array($role, ["candidate", "employer"])) {
        $message = "Vai trò không hợp lệ.";
        $message_type = "error";
    } else {

        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);

        if ($check->fetch()) {

            $message = "Email này đã được đăng ký.";
            $message_type = "error";

        } else {

            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $sql = "INSERT INTO users 
                    (full_name, email, password, phone, role, status)
                    VALUES (?, ?, ?, ?, ?, 'active')";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                $full_name,
                $email,
                $hashed_password,
                $phone,
                $role
            ]);

            $message = "Đăng ký tài khoản thành công!";
            $message_type = "success";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Đăng ký - Job Matching AI IoT</title>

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

        .register-container {
            width: 450px;
            background: white;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .register-container h1 {
            text-align: center;
            color: #1565c0;
            margin-bottom: 10px;
        }

        .register-container .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: bold;
            color: #333;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #1565c0;
        }

        .btn-register {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 6px;
            background: #1565c0;
            color: white;
            font-size: 16px;
            cursor: pointer;
            margin-top: 5px;
        }

        .btn-register:hover {
            background: #0d47a1;
        }

        .message {
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 15px;
            text-align: center;
        }

        .message.error {
            background: #ffebee;
            color: #c62828;
        }

        .message.success {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
        }

        .login-link a {
            color: #1565c0;
            text-decoration: none;
            font-weight: bold;
        }
    </style>
</head>

<body>

<div class="register-container">

    <h1>Đăng ký tài khoản</h1>

    <p class="subtitle">
        Hệ thống tìm kiếm và gợi ý việc làm
    </p>

    <?php if ($message !== ""): ?>
        <div class="message <?php echo $message_type; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="form-group">
            <label>Họ và tên</label>
            <input
                type="text"
                name="full_name"
                placeholder="Nhập họ và tên"
                required
            >
        </div>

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
            <label>Số điện thoại</label>
            <input
                type="text"
                name="phone"
                placeholder="Nhập số điện thoại"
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

        <div class="form-group">
            <label>Xác nhận mật khẩu</label>
            <input
                type="password"
                name="confirm_password"
                placeholder="Nhập lại mật khẩu"
                required
            >
        </div>

        <div class="form-group">
            <label>Loại tài khoản</label>

            <select name="role" required>

                <option value="">
                    -- Chọn loại tài khoản --
                </option>

                <option value="candidate">
                    Người tìm việc
                </option>

                <option value="employer">
                    Nhà tuyển dụng
                </option>

            </select>
        </div>

        <button type="submit" class="btn-register">
            Đăng ký
        </button>

    </form>

    <div class="login-link">
        Đã có tài khoản?
        <a href="login.php">Đăng nhập</a>
    </div>

</div>

</body>
</html>
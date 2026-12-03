<?php

session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SESSION["role"] !== "employer") {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

$message = "";
$message_type = "";

$stmt = $conn->prepare("
    SELECT TOP 1
        full_name,
        email,
        phone
    FROM users
    WHERE id = ?
");

$stmt->execute([$user_id]);

$user = $stmt->fetch();

$stmt = $conn->prepare("
    SELECT TOP 1
        id,
        company_name,
        company_address,
        city,
        company_phone,
        company_email,
        website,
        company_description,
        company_logo
    FROM employer_profiles
    WHERE user_id = ?
");

$stmt->execute([$user_id]);

$company = $stmt->fetch();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $company_name = trim($_POST["company_name"] ?? "");
    $company_address = trim($_POST["company_address"] ?? "");
    $city = trim($_POST["city"] ?? "");
    $company_phone = trim($_POST["company_phone"] ?? "");
    $company_email = trim($_POST["company_email"] ?? "");
    $website = trim($_POST["website"] ?? "");
    $company_description = trim($_POST["company_description"] ?? "");

    if ($company_name === "") {

        $message = "Vui lòng nhập tên công ty.";
        $message_type = "error";
    } else {

        if ($company) {

            $stmt = $conn->prepare("
                UPDATE employer_profiles
                SET
                    company_name = ?,
                    company_address = ?,
                    city = ?,
                    company_phone = ?,
                    company_email = ?,
                    website = ?,
                    company_description = ?
                WHERE user_id = ?
            ");

            $stmt->execute([
                $company_name,
                $company_address,
                $city,
                $company_phone,
                $company_email,
                $website,
                $company_description,
                $user_id
            ]);

            $message = "Cập nhật hồ sơ công ty thành công.";
            $message_type = "success";
        } else {

            $stmt = $conn->prepare("
                INSERT INTO employer_profiles
                (
                    user_id,
                    company_name,
                    company_address,
                    city,
                    company_phone,
                    company_email,
                    website,
                    company_description
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $user_id,
                $company_name,
                $company_address,
                $city,
                $company_phone,
                $company_email,
                $website,
                $company_description
            ]);

            $message = "Lưu hồ sơ công ty thành công.";
            $message_type = "success";
        }

        $stmt = $conn->prepare("
            SELECT TOP 1
                id,
                company_name,
                company_address,
                city,
                company_phone,
                company_email,
                website,
                company_description,
                company_logo
            FROM employer_profiles
            WHERE user_id = ?
        ");

        $stmt->execute([$user_id]);

        $company = $stmt->fetch();
    }
}

$avatar = strtoupper(
    substr($user["full_name"], 0, 1)
);

?>

<!DOCTYPE html>

<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Hồ sơ công ty</title>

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

        .card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            max-width: 1000px;
            margin: 0 auto;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .card h1 {
            color: #0d47a1;
            font-size: 30px;
            margin-bottom: 10px;
        }

        .description {
            color: #666;
            margin-bottom: 28px;
            font-size: 17px;
            line-height: 1.6;
        }

        .message {
            padding: 14px 16px;
            border-radius: 7px;
            margin-bottom: 22px;
        }

        .success {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .error {
            background: #ffebee;
            color: #c62828;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 22px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        label {
            font-weight: bold;
            margin-bottom: 8px;
            color: #444;
        }

        input,
        textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d1d5db;
            border-radius: 7px;
            font-size: 16px;
            font-family: Arial, sans-serif;
            outline: none;
        }

        input:focus,
        textarea:focus {
            border-color: #0d47a1;
            box-shadow: 0 0 0 3px rgba(13, 71, 161, 0.08);
        }

        textarea {
            min-height: 150px;
            resize: vertical;
            line-height: 1.6;
        }

        .required {
            color: #d32f2f;
        }

        .buttons {
            margin-top: 28px;
            display: flex;
            gap: 12px;
        }

        .btn {
            display: inline-block;
            padding: 12px 22px;
            background: #0d47a1;
            color: white;
            border: none;
            border-radius: 7px;
            text-decoration: none;
            cursor: pointer;
            font-size: 16px;
            transition: 0.2s;
        }

        .btn:hover {
            background: #083b8a;
        }

        .btn-secondary {
            background: #eef3ff;
            color: #0d47a1;
        }

        .btn-secondary:hover {
            background: #dce7ff;
        }

        @media (max-width: 900px) {

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }

            .content {
                padding: 20px;
            }

            .card {
                padding: 22px;
            }

        }

        @media (max-width: 700px) {

            body>*:not(.sidebar):not(.mobile-menu-button):not(.mobile-overlay) {
                margin-left: 0 !important;
            }

            .main {
                margin-left: 0 !important;
                width: 100%;
            }

            .header {
                height: auto;
                min-height: 84px;
                padding: 18px 20px;
                gap: 15px;
            }

            .header h2 {
                font-size: 21px;
            }

            .user-info {
                font-size: 14px;
            }

            .avatar {
                width: 38px;
                height: 38px;
                font-size: 16px;
            }

            .content {
                padding: 15px;
            }

            .card {
                padding: 18px;
            }

            .card h1 {
                font-size: 24px;
            }

            .description {
                font-size: 15px;
            }

            .form-grid {
                gap: 16px;
            }

            .buttons {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                text-align: center;
            }

        }
    </style>

</head>

<body>

    <?php require_once __DIR__ . "/sidebar.php"; ?>

    <div class="main">

        <div class="header">

            <h2>
                Hồ sơ công ty
            </h2>

            <div class="user-info">

                <div class="avatar">

                    <?php
                    echo htmlspecialchars($avatar);
                    ?>

                </div>

                <span>

                    <?php
                    echo htmlspecialchars(
                        $user["full_name"]
                    );
                    ?>

                </span>

            </div>

        </div>

        <div class="content">

            <div class="card">

                <h1>
                    🏢 Hồ sơ công ty
                </h1>

                <p class="description">
                    Nhập thông tin công ty để nhà tuyển dụng
                    có thể đăng và quản lý việc làm trên hệ thống.
                </p>

                <?php if ($message !== ""): ?>

                    <div class="message <?php echo $message_type; ?>">

                        <?php
                        echo htmlspecialchars($message);
                        ?>

                    </div>

                <?php endif; ?>

                <form method="POST" action="">

                    <div class="form-grid">

                        <div class="form-group full">

                            <label>
                                Tên công ty
                                <span class="required">*</span>
                            </label>

                            <input
                                type="text"
                                name="company_name"
                                placeholder="Nhập tên công ty"
                                value="<?php
                                        echo htmlspecialchars(
                                            $company["company_name"] ?? ""
                                        );
                                        ?>"
                                required>

                        </div>

                        <div class="form-group">

                            <label>
                                Địa chỉ công ty
                            </label>

                            <input
                                type="text"
                                name="company_address"
                                placeholder="Nhập địa chỉ công ty"
                                value="<?php
                                        echo htmlspecialchars(
                                            $company["company_address"] ?? ""
                                        );
                                        ?>">

                        </div>

                        <div class="form-group">

                            <label>
                                Thành phố
                            </label>

                            <input
                                type="text"
                                name="city"
                                placeholder="Ví dụ: TP.HCM"
                                value="<?php
                                        echo htmlspecialchars(
                                            $company["city"] ?? ""
                                        );
                                        ?>">

                        </div>

                        <div class="form-group">

                            <label>
                                Số điện thoại công ty
                            </label>

                            <input
                                type="text"
                                name="company_phone"
                                placeholder="Nhập số điện thoại"
                                value="<?php
                                        echo htmlspecialchars(
                                            $company["company_phone"] ?? ""
                                        );
                                        ?>">

                        </div>

                        <div class="form-group">

                            <label>
                                Email công ty
                            </label>

                            <input
                                type="email"
                                name="company_email"
                                placeholder="company@example.com"
                                value="<?php
                                        echo htmlspecialchars(
                                            $company["company_email"] ?? ""
                                        );
                                        ?>">

                        </div>

                        <div class="form-group full">

                            <label>
                                Website
                            </label>

                            <input
                                type="text"
                                name="website"
                                placeholder="https://example.com"
                                value="<?php
                                        echo htmlspecialchars(
                                            $company["website"] ?? ""
                                        );
                                        ?>">

                        </div>

                        <div class="form-group full">

                            <label>
                                Giới thiệu công ty
                            </label>

                            <textarea
                                name="company_description"
                                placeholder="Nhập thông tin giới thiệu về công ty..."><?php
                                                                                        echo htmlspecialchars(
                                                                                            $company["company_description"] ?? ""
                                                                                        );
                                                                                        ?></textarea>

                        </div>

                    </div>

                    <div class="buttons">

                        <button
                            type="submit"
                            class="btn">
                            💾 Lưu hồ sơ công ty
                        </button>

                        <a
                            href="dashboard.php"
                            class="btn btn-secondary">
                            ← Quay lại
                        </a>

                    </div>

                </form>

            </div>

        </div>

    </div>

</body>

</html>
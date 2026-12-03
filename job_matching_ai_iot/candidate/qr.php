<?php

session_start();

require_once "../config/database.php";

if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "candidate"
) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

$sqlProfile = "
    SELECT
        id,
        user_id
    FROM candidate_profiles
    WHERE user_id = ?
";

$stmtProfile = $conn->prepare($sqlProfile);

$stmtProfile->execute([
    $user_id
]);

$profile = $stmtProfile->fetch(PDO::FETCH_ASSOC);

if (!$profile) {

    echo "
        <script>
            alert('Bạn cần tạo hồ sơ ứng viên trước.');
            window.location.href = 'profile.php';
        </script>
    ";

    exit();
}

$candidate_id = $profile["id"];

$sqlQR = "
    SELECT TOP 1
        id,
        candidate_id,
        qr_token,
        qr_image,
        status
    FROM candidate_qr_codes
    WHERE candidate_id = ?
    ORDER BY id DESC
";

$stmtQR = $conn->prepare($sqlQR);

$stmtQR->execute([
    $candidate_id
]);

$qr = $stmtQR->fetch(PDO::FETCH_ASSOC);

/*
 * Xác định domain hiện tại mà người dùng đang truy cập.
 *
 * Khi mở bằng Cloudflare Tunnel:
 *   https://xxxx.trycloudflare.com
 *
 * Khi mở bằng LAN:
 *   http://172.19.2.142:8000
 *
 * Cloudflare gửi HTTP_X_FORWARDED_PROTO để xác định HTTPS.
 */

$host = $_SERVER["HTTP_HOST"] ?? "172.19.2.142:8000";

$forwardedProto = $_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "";

if (!empty($forwardedProto)) {

    $protocol = strtolower(trim(explode(",", $forwardedProto)[0]));
} else {

    $protocol = (
        isset($_SERVER["HTTPS"]) &&
        $_SERVER["HTTPS"] !== "off"
    )
        ? "https"
        : "http";
}

$base_url =
    $protocol . "://" . $host;

/*
 * Đảm bảo đường dẫn QR luôn trỏ đến trang scan QR
 * của nhà tuyển dụng.
 */

$scan_url_base =
    $base_url .
    "/job_matching_ai_iot/employer/scan_qr.php?token=";

if (!$qr) {

    $qr_token = bin2hex(random_bytes(32));

    $scan_url =
        $scan_url_base .
        urlencode($qr_token);

    $qr_image =
        "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data="
        . urlencode($scan_url);

    $sqlInsert = "
        INSERT INTO candidate_qr_codes
        (
            candidate_id,
            qr_token,
            qr_image,
            status
        )
        VALUES
        (
            ?,
            ?,
            ?,
            'active'
        )
    ";

    $stmtInsert = $conn->prepare($sqlInsert);

    $stmtInsert->execute([
        $candidate_id,
        $qr_token,
        $qr_image
    ]);

    $sqlQR = "
        SELECT TOP 1
            id,
            candidate_id,
            qr_token,
            qr_image,
            status
        FROM candidate_qr_codes
        WHERE candidate_id = ?
        ORDER BY id DESC
    ";

    $stmtQR = $conn->prepare($sqlQR);

    $stmtQR->execute([
        $candidate_id
    ]);

    $qr = $stmtQR->fetch(PDO::FETCH_ASSOC);
} else {

    /*
     * QR đã tồn tại nhưng sẽ được tạo lại hình ảnh
     * theo domain hiện tại.
     */

    $scan_url =
        $scan_url_base .
        urlencode($qr["qr_token"]);

    $qr_image =
        "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data="
        . urlencode($scan_url);

    $sqlUpdateQR = "
        UPDATE candidate_qr_codes
        SET qr_image = ?
        WHERE id = ?
    ";

    $stmtUpdateQR = $conn->prepare($sqlUpdateQR);

    $stmtUpdateQR->execute([
        $qr_image,
        $qr["id"]
    ]);

    $qr["qr_image"] = $qr_image;
}

if ($qr["status"] !== "active") {

    $message =
        "Mã QR hiện không hoạt động.";
} else {

    $message = "";
}

?>

<!DOCTYPE html>

<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Mã QR ứng viên</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f7fb;
            color: #1e293b;
        }

        .container {
            width: 94%;
            max-width: 850px;
            margin: 40px auto;
        }

        .header {
            background: #2563eb;
            color: white;
            padding: 35px;
            border-radius: 12px 12px 0 0;
        }

        .header h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .header p {
            font-size: 17px;
        }

        .content {
            background: white;
            padding: 35px;
            border-radius: 0 0 12px 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            text-align: center;
        }

        .qr-box {
            display: inline-block;
            padding: 25px;
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 15px;
            margin: 20px 0;
        }

        .qr-box img {
            width: 300px;
            height: 300px;
            display: block;
        }

        .title {
            font-size: 22px;
            font-weight: bold;
            margin-top: 15px;
        }

        .description {
            color: #64748b;
            line-height: 1.7;
            margin: 15px auto;
            max-width: 650px;
        }

        .warning {
            background: #fff7ed;
            color: #9a3412;
            padding: 15px;
            border-radius: 8px;
            margin: 20px auto;
            max-width: 650px;
            line-height: 1.6;
        }

        .success {
            background: #ecfdf5;
            color: #166534;
            padding: 15px;
            border-radius: 8px;
            margin: 20px auto;
            max-width: 650px;
        }

        .token-box {
            background: #f8fafc;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            word-break: break-all;
            color: #475569;
            font-size: 13px;
        }

        .url-box {
            background: #eff6ff;
            color: #1e40af;
            padding: 15px;
            border-radius: 8px;
            margin: 15px auto;
            max-width: 650px;
            word-break: break-all;
            font-size: 13px;
            line-height: 1.6;
        }

        .back {
            display: inline-block;
            margin-top: 25px;
            padding: 12px 20px;
            background: #e5e7eb;
            color: #374151;
            text-decoration: none;
            border-radius: 8px;
        }

        .back:hover {
            background: #d1d5db;
        }

        @media (max-width: 600px) {

            .container {
                width: 100%;
                margin: 0;
            }

            .header {
                border-radius: 0;
                padding: 25px 20px;
            }

            .header h1 {
                font-size: 26px;
            }

            .content {
                border-radius: 0;
                padding: 20px 15px;
            }

            .qr-box {
                padding: 15px;
            }

            .qr-box img {
                width: 250px;
                height: 250px;
            }

        }
    </style>

</head>

<body>

    <div class="container">

        <div class="header">

            <h1>
                Mã QR ứng viên
            </h1>

            <p>
                Mã QR dùng trong quá trình phỏng vấn
            </p>

        </div>

        <div class="content">

            <?php if (!empty($message)): ?>

                <div class="warning">

                    <?= htmlspecialchars($message) ?>

                </div>

            <?php else: ?>

                <div class="title">

                    QR cá nhân của bạn

                </div>

                <div class="qr-box">

                    <img
                        src="<?= htmlspecialchars($qr["qr_image"]) ?>"
                        alt="Mã QR ứng viên">

                </div>

                <div class="success">

                    Mã QR của bạn đã được tạo thành công.

                </div>

                <div class="description">

                    Khi đến phỏng vấn, bạn có thể hiển thị mã QR này
                    cho nhà tuyển dụng. Nhà tuyển dụng sẽ sử dụng
                    thiết bị di động để quét mã QR và hệ thống sẽ
                    kiểm tra quyền truy cập hồ sơ của bạn.

                </div>

                <div class="warning">

                    <strong>Lưu ý:</strong>

                    Mã QR chỉ là mã nhận diện ứng viên.
                    Người quét không được tự động xem hồ sơ.
                    Hệ thống chỉ cho phép nhà tuyển dụng đã có
                    quyền truy cập ứng viên xem thông tin hồ sơ.

                </div>

                <div class="url-box">

                    <strong>Địa chỉ hệ thống hiện tại:</strong><br><br>

                    <?= htmlspecialchars($base_url) ?>

                </div>

                <div class="token-box">

                    Mã định danh:

                    <?= htmlspecialchars(
                        $qr["qr_token"]
                    ) ?>

                </div>

            <?php endif; ?>

            <a
                href="dashboard.php"
                class="back">

                ← Quay lại Dashboard

            </a>

        </div>

    </div>

</body>

</html>
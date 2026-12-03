<?php

session_start();

require_once "../config/database.php";

if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "employer"
) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

$sqlEmployer = "
    SELECT TOP 1
        id,
        company_name
    FROM employer_profiles
    WHERE user_id = ?
";

$stmtEmployer = $conn->prepare($sqlEmployer);

$stmtEmployer->execute([
    $user_id
]);

$employer = $stmtEmployer->fetch(PDO::FETCH_ASSOC);

if (!$employer) {
    die("Bạn chưa tạo hồ sơ công ty.");
}

$employer_id = $employer["id"];

$qr_token = $_GET["token"] ?? "";

$qr_token = urldecode($qr_token);
$qr_token = trim($qr_token);

if ($qr_token === "") {
?>

    <!DOCTYPE html>

    <html lang="vi">

    <head>

        <meta charset="UTF-8">

        <meta
            name="viewport"
            content="width=device-width, initial-scale=1.0">

        <title>Quét mã QR ứng viên</title>

        <script
            src="https://unpkg.com/html5-qrcode"
            type="text/javascript">
        </script>

        <style>
            * {
                box-sizing: border-box;
                margin: 0;
                padding: 0;
            }

            body {
                font-family: Arial, sans-serif;
                background: #f4f7fb;
                color: #1e293b;
                min-height: 100vh;
            }

            .container {
                width: 94%;
                max-width: 900px;
                margin: 30px auto;
            }

            .header {
                background: #1565c0;
                color: white;
                padding: 28px;
                border-radius: 14px 14px 0 0;
            }

            .header h1 {
                font-size: 28px;
                margin-bottom: 8px;
            }

            .header p {
                font-size: 16px;
                line-height: 1.5;
            }

            .content {
                background: white;
                padding: 30px;
                border-radius: 0 0 14px 14px;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            }

            .scanner-box {
                max-width: 550px;
                margin: 0 auto;
            }

            .option {
                border: 1px solid #dbeafe;
                border-radius: 12px;
                padding: 22px;
                margin-bottom: 22px;
                background: #f8fafc;
            }

            .option h2 {
                color: #1565c0;
                font-size: 19px;
                margin-bottom: 10px;
            }

            .option p {
                color: #64748b;
                line-height: 1.6;
                margin-bottom: 15px;
            }

            .instruction {
                text-align: center;
                margin-bottom: 20px;
                line-height: 1.6;
            }

            .instruction strong {
                color: #1565c0;
            }

            #reader {
                width: 100%;
                max-width: 500px;
                margin: 0 auto;
                border: 2px solid #dbeafe;
                border-radius: 12px;
                overflow: hidden;
                background: #f8fafc;
            }

            #reader video {
                width: 100% !important;
                border-radius: 10px;
            }

            .status {
                margin-top: 20px;
                padding: 15px;
                border-radius: 10px;
                background: #eff6ff;
                color: #1e40af;
                text-align: center;
                line-height: 1.5;
            }

            .phone-guide {
                background: #eff6ff;
                border: 1px solid #bfdbfe;
                color: #1e40af;
                border-radius: 10px;
                padding: 16px;
                line-height: 1.7;
            }

            .phone-guide ol {
                margin-top: 8px;
                padding-left: 22px;
            }

            .manual-box {
                margin-top: 25px;
                padding: 20px;
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 10px;
            }

            .manual-box h3 {
                margin-bottom: 10px;
                font-size: 18px;
            }

            .manual-box p {
                color: #64748b;
                line-height: 1.5;
                margin-bottom: 12px;
            }

            .manual-form {
                display: flex;
                gap: 10px;
            }

            .manual-form input {
                flex: 1;
                min-width: 0;
                padding: 13px;
                border: 1px solid #cbd5e1;
                border-radius: 8px;
                font-size: 15px;
            }

            .manual-form button {
                padding: 13px 18px;
                border: none;
                border-radius: 8px;
                background: #1565c0;
                color: white;
                cursor: pointer;
                font-size: 15px;
            }

            .manual-form button:hover {
                background: #0d47a1;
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

            @media (max-width: 650px) {

                .container {
                    width: 100%;
                    margin: 0;
                }

                .header {
                    border-radius: 0;
                    padding: 22px 18px;
                }

                .header h1 {
                    font-size: 23px;
                }

                .content {
                    border-radius: 0;
                    padding: 20px 15px;
                }

                .option {
                    padding: 17px;
                }

                .manual-form {
                    flex-direction: column;
                }

                .manual-form input,
                .manual-form button {
                    width: 100%;
                }

            }
        </style>

    </head>

    <body>

        <div class="container">

            <div class="header">

                <h1>
                    📱 Quét mã QR ứng viên
                </h1>

                <p>
                    <?= htmlspecialchars($employer["company_name"]) ?>
                </p>

            </div>

            <div class="content">

                <div class="scanner-box">

                    <div class="option">

                        <h2>
                            📷 Cách 1: Quét bằng camera trên website
                        </h2>

                        <p>
                            Cho phép trình duyệt sử dụng camera,
                            sau đó đưa mã QR của ứng viên vào khung bên dưới.
                        </p>

                        <div id="reader"></div>

                        <div
                            class="status"
                            id="scannerStatus">

                            Đang khởi động camera...

                        </div>

                    </div>

                    <div class="option">

                        <h2>
                            📱 Cách 2: Dùng Camera điện thoại
                        </h2>

                        <p>
                            Nếu camera trên website không hoạt động,
                            bạn có thể sử dụng Camera mặc định của điện thoại
                            để quét mã QR ứng viên.
                        </p>

                        <div class="phone-guide">

                            <strong>
                                Cách thực hiện:
                            </strong>

                            <ol>

                                <li>
                                    Mở ứng dụng Camera trên điện thoại.
                                </li>

                                <li>
                                    Đưa camera vào mã QR của ứng viên.
                                </li>

                                <li>
                                    Nhấn vào thông báo/đường dẫn xuất hiện sau khi quét.
                                </li>

                                <li>
                                    Điện thoại sẽ mở trang kiểm tra mã QR.
                                </li>

                            </ol>

                        </div>

                    </div>

                    <div class="manual-box">

                        <h3>
                            ⌨️ Nhập mã QR thủ công
                        </h3>

                        <p>
                            Nếu cả hai cách trên không sử dụng được,
                            bạn có thể nhập token hoặc đường dẫn QR.
                        </p>

                        <form
                            class="manual-form"
                            id="manualForm">

                            <input
                                type="text"
                                id="manualToken"
                                placeholder="Nhập token hoặc URL QR"
                                autocomplete="off">

                            <button type="submit">
                                Kiểm tra
                            </button>

                        </form>

                    </div>

                    <a
                        href="dashboard.php"
                        class="back">

                        ← Quay lại Dashboard

                    </a>

                </div>

            </div>

        </div>

        <script>
            let scannerStarted = false;

            function extractToken(text) {

                text = String(text || "").trim();

                if (text === "") {
                    return "";
                }

                try {

                    const url = new URL(text);

                    const token =
                        url.searchParams.get("token");

                    if (token) {
                        return token;
                    }

                } catch (error) {

                }

                return text;
            }

            function processQRCode(decodedText) {

                const token =
                    extractToken(decodedText);

                if (!token) {

                    document.getElementById(
                            "scannerStatus"
                        ).innerHTML =
                        "❌ Không tìm thấy token trong mã QR.";

                    return;
                }

                document.getElementById(
                        "scannerStatus"
                    ).innerHTML =
                    "✅ Đã nhận diện mã QR. Đang kiểm tra...";

                if (scannerStarted) {

                    try {

                        scanner.clear();

                    } catch (error) {

                    }

                    scannerStarted = false;
                }

                window.location.href =
                    "scan_qr.php?token=" +
                    encodeURIComponent(token);
            }

            const scanner =
                new Html5Qrcode("reader");

            const scannerConfig = {

                fps: 10,

                qrbox: {
                    width: 250,
                    height: 250
                },

                aspectRatio: 1.0

            };

            function startScanner() {

                Html5Qrcode.getCameras()

                    .then(function(cameras) {

                        if (
                            !cameras ||
                            cameras.length === 0
                        ) {

                            document.getElementById(
                                    "scannerStatus"
                                ).innerHTML =
                                "❌ Không tìm thấy camera trên thiết bị. Bạn có thể dùng Camera điện thoại để quét.";

                            return;
                        }

                        const cameraConfig = {
                            facingMode: {
                                exact: "environment"
                            }
                        };

                        scanner.start(

                                cameraConfig,

                                scannerConfig,

                                function(decodedText) {

                                    processQRCode(
                                        decodedText
                                    );

                                },

                                function(errorMessage) {

                                }

                            )

                            .then(function() {

                                scannerStarted = true;

                                document.getElementById(
                                        "scannerStatus"
                                    ).innerHTML =
                                    "📷 Camera đang hoạt động. Hãy đưa mã QR vào khung.";

                            })

                            .catch(function(error) {

                                document.getElementById(
                                        "scannerStatus"
                                    ).innerHTML =
                                    "❌ Không thể mở camera trên website. Bạn có thể dùng Camera điện thoại để quét QR.";

                            });

                    })

                    .catch(function(error) {

                        document.getElementById(
                                "scannerStatus"
                            ).innerHTML =
                            "❌ Trình duyệt không cho phép truy cập camera. Bạn có thể dùng Camera điện thoại để quét QR.";

                    });
            }

            document
                .getElementById("manualForm")
                .addEventListener(
                    "submit",
                    function(event) {

                        event.preventDefault();

                        const value =
                            document.getElementById(
                                "manualToken"
                            ).value.trim();

                        if (value === "") {

                            document.getElementById(
                                    "scannerStatus"
                                ).innerHTML =
                                "❌ Vui lòng nhập token hoặc URL QR.";

                            return;
                        }

                        processQRCode(value);

                    }
                );

            startScanner();
        </script>

    </body>

    </html>

<?php

    exit();
}

$sqlQR = "
    SELECT TOP 1

        q.id AS qr_id,
        q.candidate_id,
        q.qr_token,
        q.status AS qr_status,

        cp.user_id AS candidate_user_id,
        cp.date_of_birth,
        cp.gender,
        cp.address,
        cp.city,
        cp.education,
        cp.experience,
        cp.desired_position,
        cp.desired_salary,
        cp.desired_industry,
        cp.desired_location,
        cp.cv_file,
        cp.avatar,
        cp.introduction,

        u.full_name,
        u.email,
        u.phone

    FROM candidate_qr_codes q

    INNER JOIN candidate_profiles cp
        ON cp.id = q.candidate_id

    INNER JOIN users u
        ON u.id = cp.user_id

    WHERE TRIM(q.qr_token) = TRIM(?)
";

$stmtQR =
    $conn->prepare($sqlQR);

$stmtQR->execute([
    $qr_token
]);

$candidate =
    $stmtQR->fetch(PDO::FETCH_ASSOC);

if (!$candidate) {

    echo "<!DOCTYPE html>";
    echo "<html lang='vi'>";
    echo "<head>";

    echo "
        <meta charset='UTF-8'>
        <meta
            name='viewport'
            content='width=device-width, initial-scale=1.0'>
        <title>QR không hợp lệ</title>

        <style>

            * {
                box-sizing: border-box;
            }

            body {
                font-family: Arial, sans-serif;
                background: #f4f7fb;
                padding: 20px;
                margin: 0;
            }

            .box {
                width: 100%;
                max-width: 700px;
                margin: 40px auto;
                background: white;
                padding: 30px;
                border-radius: 12px;
                box-shadow:
                    0 4px 15px
                    rgba(0,0,0,0.08);
            }

            h2 {
                color: #dc2626;
            }

            .token {
                margin-top: 15px;
                padding: 15px;
                background: #f8fafc;
                border-radius: 8px;
                word-break: break-all;
            }

            .back {
                display: inline-block;
                margin-top: 20px;
                padding: 12px 18px;
                background: #e5e7eb;
                color: #374151;
                text-decoration: none;
                border-radius: 8px;
            }

        </style>
    ";

    echo "</head>";

    echo "<body>";

    echo "<div class='box'>";

    echo "
        <h2>
            Không tìm thấy ứng viên từ mã QR.
        </h2>
    ";

    echo "
        <p>
            Token hệ thống nhận được:
        </p>
    ";

    echo "<div class='token'>";

    echo htmlspecialchars(
        $qr_token
    );

    echo "</div>";

    echo "
        <p style='margin-top:20px;'>
            Vui lòng kiểm tra lại mã QR.
        </p>
    ";

    echo "
        <a
            class='back'
            href='scan_qr.php'>
            ← Quét lại
        </a>
    ";

    echo "</div>";

    echo "</body>";

    echo "</html>";

    exit();
}

$qr_result = "denied";

$application_id = null;

$application = null;

$message = "";

if (
    $candidate["qr_status"] !== "active"
) {

    $qr_result = "denied";

    $message =
        "Mã QR hiện không hoạt động.";
} else {

    $sqlApplication = "
        SELECT TOP 1

            a.id AS application_id,
            a.status AS application_status,

            j.id AS job_id,
            j.title AS job_title

        FROM applications a

        INNER JOIN jobs j
            ON j.id = a.job_id

        INNER JOIN candidate_profiles cp
            ON cp.id = a.candidate_id

        WHERE a.candidate_id = ?
        AND j.employer_id = ?
    ";

    $stmtApplication =
        $conn->prepare(
            $sqlApplication
        );

    $stmtApplication->execute([
        $candidate["candidate_id"],
        $employer_id
    ]);

    $application =
        $stmtApplication->fetch(
            PDO::FETCH_ASSOC
        );

    if ($application) {

        $qr_result = "allowed";

        $application_id =
            $application["application_id"];

        $message =
            "Được phép xem hồ sơ ứng viên.";
    } else {

        $qr_result = "denied";

        $application_id = null;

        $message =
            "Bạn không có quyền xem hồ sơ ứng viên này.";
    }
}

$device_type = "mobile";

$ip_address =
    $_SERVER["REMOTE_ADDR"] ?? null;

$sqlLog = "
    INSERT INTO qr_scan_logs
    (
        qr_id,
        employer_id,
        application_id,
        scan_time,
        result,
        device_type,
        ip_address
    )

    VALUES
    (
        ?,
        ?,
        ?,
        GETDATE(),
        ?,
        ?,
        ?
    )
";

$stmtLog =
    $conn->prepare($sqlLog);

$stmtLog->execute([
    $candidate["qr_id"],
    $employer_id,
    $application_id,
    $qr_result,
    $device_type,
    $ip_address
]);

$gender =
    $candidate["gender"] ?? "";

if ($gender === "Nam") {

    $genderText = "Nam";
} elseif ($gender === "Nữ") {

    $genderText = "Nữ";
} elseif ($gender === "Khác") {

    $genderText = "Khác";
} elseif ($gender === "male") {

    $genderText = "Nam";
} elseif ($gender === "female") {

    $genderText = "Nữ";
} else {

    $genderText =
        "Chưa cập nhật";
}

if (
    $candidate["desired_salary"] !== null &&
    $candidate["desired_salary"] !== ""
) {

    $salaryText =
        number_format(
            (float)
            $candidate["desired_salary"],
            0,
            ",",
            "."
        )
        . " VNĐ";
} else {

    $salaryText =
        "Chưa cập nhật";
}

?>

<!DOCTYPE html>

<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Kiểm tra mã QR ứng viên
    </title>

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
            max-width: 950px;
            margin: 40px auto;
        }

        .header {
            background: #2563eb;
            color: white;
            padding: 30px;
            border-radius:
                12px 12px 0 0;
        }

        .header h1 {
            font-size: 30px;
            margin-bottom: 8px;
        }

        .header p {
            font-size: 16px;
        }

        .content {
            background: white;
            padding: 30px;
            border-radius:
                0 0 12px 12px;
            box-shadow:
                0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .result {
            padding: 18px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-size: 18px;
            font-weight: bold;
        }

        .allowed {
            background: #ecfdf5;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .denied {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .profile {
            background: #f8fafc;
            padding: 25px;
            border-radius: 10px;
        }

        .profile h2 {
            margin-bottom: 20px;
        }

        .info {
            display: grid;
            grid-template-columns:
                1fr 1fr;
            gap: 15px;
        }

        .item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }

        .label {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 6px;
        }

        .value {
            font-size: 16px;
            line-height: 1.5;
            word-break: break-word;
        }

        .full {
            grid-column: 1 / -1;
        }

        .salary {
            font-weight: bold;
            color: #2563eb;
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

        @media (max-width: 650px) {

            .container {
                width: 100%;
                margin: 0;
            }

            .header {
                border-radius: 0;
                padding: 22px 18px;
            }

            .header h1 {
                font-size: 23px;
            }

            .content {
                border-radius: 0;
                padding: 20px 15px;
            }

            .info {
                grid-template-columns: 1fr;
            }

            .full {
                grid-column: auto;
            }

        }
    </style>

</head>

<body>

    <div class="container">

        <div class="header">

            <h1>
                Kiểm tra mã QR ứng viên
            </h1>

            <p>
                <?= htmlspecialchars(
                    $employer["company_name"]
                ) ?>
            </p>

        </div>

        <div class="content">

            <?php if (
                $qr_result === "allowed"
            ): ?>

                <div class="result allowed">

                    ✓

                    <?= htmlspecialchars(
                        $message
                    ) ?>

                </div>

                <div class="profile">

                    <h2>
                        Hồ sơ ứng viên
                    </h2>

                    <div class="info">

                        <div class="item">

                            <div class="label">
                                Họ và tên
                            </div>

                            <div class="value">

                                <?= htmlspecialchars(
                                    $candidate["full_name"]
                                ) ?>

                            </div>

                        </div>

                        <div class="item">

                            <div class="label">
                                Email
                            </div>

                            <div class="value">

                                <?= htmlspecialchars(
                                    $candidate["email"]
                                ) ?>

                            </div>

                        </div>

                        <div class="item">

                            <div class="label">
                                Số điện thoại
                            </div>

                            <div class="value">

                                <?= htmlspecialchars(
                                    $candidate["phone"]
                                ) ?>

                            </div>

                        </div>

                        <div class="item">

                            <div class="label">
                                Giới tính
                            </div>

                            <div class="value">

                                <?= htmlspecialchars(
                                    $genderText
                                ) ?>

                            </div>

                        </div>

                        <div class="item full">

                            <div class="label">
                                Địa chỉ
                            </div>

                            <div class="value">

                                <?= !empty($candidate["address"])
                                    ? htmlspecialchars(
                                        $candidate["address"]
                                    )
                                    : "Chưa cập nhật"
                                ?>

                            </div>

                        </div>

                        <div class="item">

                            <div class="label">
                                Vị trí mong muốn
                            </div>

                            <div class="value">

                                <?= !empty($candidate["desired_position"])
                                    ? htmlspecialchars(
                                        $candidate["desired_position"]
                                    )
                                    : "Chưa cập nhật"
                                ?>

                            </div>

                        </div>

                        <div class="item">

                            <div class="label">
                                Mức lương mong muốn
                            </div>

                            <div class="value salary">

                                <?= htmlspecialchars(
                                    $salaryText
                                ) ?>

                            </div>

                        </div>

                        <div class="item">

                            <div class="label">
                                Học vấn
                            </div>

                            <div class="value">

                                <?= !empty($candidate["education"])
                                    ? nl2br(
                                        htmlspecialchars(
                                            $candidate["education"]
                                        )
                                    )
                                    : "Chưa cập nhật"
                                ?>

                            </div>

                        </div>

                        <div class="item">

                            <div class="label">
                                Kinh nghiệm
                            </div>

                            <div class="value">

                                <?= !empty($candidate["experience"])
                                    ? nl2br(
                                        htmlspecialchars(
                                            $candidate["experience"]
                                        )
                                    )
                                    : "Chưa cập nhật"
                                ?>

                            </div>

                        </div>

                        <div class="item">

                            <div class="label">
                                Ngành nghề mong muốn
                            </div>

                            <div class="value">

                                <?= !empty($candidate["desired_industry"])
                                    ? htmlspecialchars(
                                        $candidate["desired_industry"]
                                    )
                                    : "Chưa cập nhật"
                                ?>

                            </div>

                        </div>

                        <div class="item">

                            <div class="label">
                                Khu vực mong muốn
                            </div>

                            <div class="value">

                                <?= !empty($candidate["desired_location"])
                                    ? htmlspecialchars(
                                        $candidate["desired_location"]
                                    )
                                    : "Chưa cập nhật"
                                ?>

                            </div>

                        </div>

                        <div class="item full">

                            <div class="label">
                                Giới thiệu bản thân
                            </div>

                            <div class="value">

                                <?= !empty($candidate["introduction"])
                                    ? nl2br(
                                        htmlspecialchars(
                                            $candidate["introduction"]
                                        )
                                    )
                                    : "Chưa cập nhật"
                                ?>

                            </div>

                        </div>

                        <div class="item full">

                            <div class="label">
                                Vị trí đã ứng tuyển
                            </div>

                            <div class="value">

                                <?= htmlspecialchars(
                                    $application["job_title"]
                                ) ?>

                            </div>

                        </div>

                    </div>

                </div>

            <?php else: ?>

                <div class="result denied">

                    ✕

                    <?= htmlspecialchars(
                        $message
                    ) ?>

                </div>

                <div class="profile">

                    <h2>
                        Không thể hiển thị hồ sơ
                    </h2>

                    <p style="line-height:1.7;">

                        Mã QR hợp lệ nhưng nhà tuyển dụng
                        hiện tại chưa có quyền truy cập hồ sơ
                        của ứng viên này.

                    </p>

                    <p
                        style="
                        margin-top:10px;
                        line-height:1.7;
                    ">

                        Hệ thống chỉ cho phép xem hồ sơ khi
                        ứng viên đã ứng tuyển vào một công việc
                        thuộc công ty này.

                    </p>

                </div>

            <?php endif; ?>

            <a
                href="scan_qr.php"
                class="back">

                ← Quét mã khác

            </a>

            <a
                href="dashboard.php"
                class="back"
                style="margin-left:10px;">

                ← Quay lại Dashboard

            </a>

        </div>

    </div>

</body>

</html>
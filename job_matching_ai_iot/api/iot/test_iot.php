<?php

$apiUrl = "http://localhost:8000/job_matching_ai_iot/api/iot/scan.php";

$qrToken = "cd2f66b532d36433097137a134f0e9f31651e9ce68a3ac708d3b0a1ca656de09";

$data = [
    "qr_token" => $qrToken,
    "employer_id" => 1,
    "application_id" => 1,
    "device_type" => "IoT_QR_SCANNER"
];

$ch = curl_init($apiUrl);

curl_setopt($ch, CURLOPT_POST, true);

curl_setopt(
    $ch,
    CURLOPT_POSTFIELDS,
    json_encode($data)
);

curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Accept: application/json"
]);

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);

$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

$error = curl_error($ch);

curl_close($ch);

?>
<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kiểm tra IoT</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 40px;
            font-family: Arial, Helvetica, sans-serif;
            background: #f4f7fb;
            color: #263b63;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 35px;
            border-radius: 14px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.08);
        }

        h1 {
            margin-top: 0;
            color: #243f72;
        }

        .info {
            background: #f1f4f8;
            padding: 18px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .success {
            background: #e9f7ef;
            color: #176b3a;
            border: 1px solid #b7dfc6;
            padding: 18px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .error {
            background: #fdeaea;
            color: #a61b1b;
            border: 1px solid #f2b8b5;
            padding: 18px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        pre {
            background: #f1f3f5;
            padding: 20px;
            border-radius: 8px;
            overflow-x: auto;
            white-space: pre-wrap;
            word-break: break-word;
        }

        .label {
            font-weight: bold;
        }
    </style>

</head>

<body>

    <div class="container">

        <h1>🤖 Kiểm tra thiết bị IoT</h1>

        <div class="info">

            <p>
                <span class="label">Thiết bị:</span>
                IoT_QR_SCANNER
            </p>

            <p>
                <span class="label">QR ID:</span>
                1
            </p>

            <p>
                <span class="label">Candidate ID:</span>
                1
            </p>

            <p>
                <span class="label">HTTP Status:</span>
                <?= htmlspecialchars((string)$httpCode) ?>
            </p>

        </div>

        <?php if ($error !== ""): ?>

            <div class="error">

                <strong>Không thể kết nối API.</strong>

                <p>
                    <?= htmlspecialchars($error) ?>
                </p>

            </div>

        <?php elseif ($httpCode >= 200 && $httpCode < 300): ?>

            <div class="success">

                <strong>Thiết bị IoT đã gửi dữ liệu thành công.</strong>

                <p>
                    API đã nhận dữ liệu quét QR và xử lý thành công.
                </p>

            </div>

        <?php else: ?>

            <div class="error">

                <strong>API trả về lỗi.</strong>

                <p>
                    Mã HTTP:
                    <?= htmlspecialchars((string)$httpCode) ?>
                </p>

            </div>

        <?php endif; ?>

        <h3>Phản hồi từ API</h3>

        <pre><?= htmlspecialchars($response) ?></pre>

    </div>

</body>

</html>
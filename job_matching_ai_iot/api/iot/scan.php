<?php

require_once "../../config/database.php";

header("Content-Type: application/json; charset=utf-8");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Chỉ chấp nhận phương thức POST."
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

$input = json_decode(file_get_contents("php://input"), true);

if (!is_array($input)) {

    $input = $_POST;
}

$qrToken = trim($input["qr_token"] ?? "");
$employerId = isset($input["employer_id"]) && $input["employer_id"] !== ""
    ? (int)$input["employer_id"]
    : null;

$applicationId = isset($input["application_id"]) && $input["application_id"] !== ""
    ? (int)$input["application_id"]
    : null;

$deviceType = trim($input["device_type"] ?? "IoT_QR_SCANNER");

$deviceIp = trim($input["ip_address"] ?? "");

if ($deviceIp === "") {

    $deviceIp = $_SERVER["REMOTE_ADDR"] ?? "";
}

if ($qrToken === "") {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Thiếu qr_token."
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

if ($deviceType === "") {

    $deviceType = "IoT_QR_SCANNER";
}

try {

    $sqlQr = "SELECT TOP 1
                    id,
                    candidate_id,
                    qr_token,
                    status
              FROM candidate_qr_codes
              WHERE qr_token = ?";

    $stmtQr = $conn->prepare($sqlQr);
    $stmtQr->execute([$qrToken]);

    $qrCode = $stmtQr->fetch(PDO::FETCH_ASSOC);

    if (!$qrCode) {

        $sqlQrById = "SELECT TOP 1
                            id,
                            candidate_id,
                            qr_token,
                            status
                      FROM candidate_qr_codes
                      WHERE id = ?";

        if (ctype_digit($qrToken)) {

            $stmtQrById = $conn->prepare($sqlQrById);
            $stmtQrById->execute([(int)$qrToken]);

            $qrCode = $stmtQrById->fetch(PDO::FETCH_ASSOC);
        }
    }

    if (!$qrCode) {

        $sqlInsert = "INSERT INTO qr_scan_logs
                        (
                            qr_id,
                            employer_id,
                            application_id,
                            scan_time,
                            result,
                            device_type,
                            ip_address,
                            created_at
                        )
                      VALUES
                        (
                            NULL,
                            ?,
                            ?,
                            SYSDATETIME(),
                            ?,
                            ?,
                            ?,
                            SYSDATETIME()
                        )";

        $stmtInsert = $conn->prepare($sqlInsert);

        $stmtInsert->execute([
            $employerId,
            $applicationId,
            "QR_NOT_FOUND",
            $deviceType,
            $deviceIp
        ]);

        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "Không tìm thấy mã QR.",
            "result" => "QR_NOT_FOUND",
            "device_type" => $deviceType,
            "ip_address" => $deviceIp
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    if (
        isset($qrCode["status"]) &&
        strtolower(trim((string)$qrCode["status"])) !== "active"
    ) {

        $sqlInsert = "INSERT INTO qr_scan_logs
                        (
                            qr_id,
                            employer_id,
                            application_id,
                            scan_time,
                            result,
                            device_type,
                            ip_address,
                            created_at
                        )
                      VALUES
                        (
                            ?,
                            ?,
                            ?,
                            SYSDATETIME(),
                            ?,
                            ?,
                            ?,
                            SYSDATETIME()
                        )";

        $stmtInsert = $conn->prepare($sqlInsert);

        $stmtInsert->execute([
            $qrCode["id"],
            $employerId,
            $applicationId,
            "QR_INACTIVE",
            $deviceType,
            $deviceIp
        ]);

        http_response_code(403);

        echo json_encode([
            "success" => false,
            "message" => "Mã QR hiện không hoạt động.",
            "qr_id" => (int)$qrCode["id"],
            "candidate_id" => (int)$qrCode["candidate_id"],
            "result" => "QR_INACTIVE",
            "device_type" => $deviceType
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    $sqlInsert = "INSERT INTO qr_scan_logs
                    (
                        qr_id,
                        employer_id,
                        application_id,
                        scan_time,
                        result,
                        device_type,
                        ip_address,
                        created_at
                    )
                  VALUES
                    (
                        ?,
                        ?,
                        ?,
                        SYSDATETIME(),
                        ?,
                        ?,
                        ?,
                        SYSDATETIME()
                    )";

    $stmtInsert = $conn->prepare($sqlInsert);

    $stmtInsert->execute([
        $qrCode["id"],
        $employerId,
        $applicationId,
        "SUCCESS",
        $deviceType,
        $deviceIp
    ]);

    echo json_encode([
        "success" => true,
        "message" => "Quét QR thành công.",
        "result" => "SUCCESS",
        "qr_id" => (int)$qrCode["id"],
        "candidate_id" => (int)$qrCode["candidate_id"],
        "device_type" => $deviceType,
        "ip_address" => $deviceIp,
        "scan_time" => date("Y-m-d H:i:s")
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Lỗi xử lý dữ liệu IoT.",
        "error" => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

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

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: jobs.php");
    exit();
}

$job_id = filter_input(INPUT_POST, "job_id", FILTER_VALIDATE_INT);
$response = $_POST["interview_response"] ?? "";
$csrf_token = $_POST["csrf_token"] ?? "";

if (
    !$job_id ||
    !in_array($response, ["confirmed", "declined"], true) ||
    empty($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $csrf_token)
) {
    http_response_code(400);
    exit("Yêu cầu không hợp lệ. Vui lòng quay lại trang công việc.");
}

$user_id = (int) $_SESSION["user_id"];

try {
    $conn->beginTransaction();

    $stmt = $conn->prepare("
        SELECT TOP 1 id
        FROM candidate_profiles
        WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);
    $candidate = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$candidate) {
        throw new RuntimeException("Không tìm thấy hồ sơ ứng viên.");
    }

    $stmt = $conn->prepare("
        SELECT TOP 1 id, status, interview_response
        FROM applications
        WHERE candidate_id = ?
          AND job_id = ?
        FOR UPDATE
    ");
    $stmt->execute([(int) $candidate["id"], $job_id]);
    $application = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$application || $application["status"] !== "interview") {
        throw new RuntimeException(
            "Hồ sơ này chưa được mời phỏng vấn hoặc không tồn tại."
        );
    }

    if ($application["interview_response"] !== "pending") {
        throw new RuntimeException(
            "Bạn đã phản hồi lời mời phỏng vấn trước đó."
        );
    }

    $stmt = $conn->prepare("
        UPDATE applications
        SET interview_response = ?
        WHERE id = ?
          AND status = 'interview'
          AND interview_response = 'pending'
    ");
    $stmt->execute([$response, (int) $application["id"]]);

    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException(
            "Không thể lưu phản hồi. Vui lòng tải lại trang."
        );
    }

    $conn->commit();

    $_SESSION["interview_message"] = $response === "confirmed"
        ? "Bạn đã xác nhận tham gia phỏng vấn."
        : "Bạn đã từ chối lời mời phỏng vấn.";

} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    $_SESSION["interview_message"] = $e instanceof RuntimeException
        ? $e->getMessage()
        : "Đã xảy ra lỗi khi lưu phản hồi. Vui lòng thử lại.";
}

header("Location: job_detail.php?id=" . $job_id);
exit();

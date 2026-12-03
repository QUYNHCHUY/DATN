<?php
session_start();

require_once "../config/database.php";

// Kiểm tra đăng nhập
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

// Chỉ ứng viên mới được xóa CV
if (($_SESSION["role"] ?? "") !== "candidate") {
    header("Location: ../auth/login.php");
    exit;
}

// Chỉ nhận yêu cầu POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: profile.php");
    exit;
}

// Kiểm tra CSRF
$sessionToken = $_SESSION["csrf_token"] ?? "";
$postToken = $_POST["csrf_token"] ?? "";

if (
    $sessionToken === "" ||
    $postToken === "" ||
    !hash_equals($sessionToken, $postToken)
) {
    $_SESSION["upload_errors"] = [
        "Yêu cầu không hợp lệ. Vui lòng tải lại trang rồi thử lại."
    ];

    header("Location: profile.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

try {
    $stmt = $conn->prepare("
        SELECT TOP 1 cv_file
        FROM candidate_profiles
        WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$profile || empty($profile["cv_file"])) {
        $_SESSION["upload_errors"] = [
            "Bạn chưa có CV để xóa."
        ];

        header("Location: profile.php");
        exit;
    }

    $cvPath = $profile["cv_file"];

    // Chỉ cho phép xóa file nằm trong thư mục uploads/cv
    $prefix = "uploads/cv/";

    if (
        strpos($cvPath, $prefix) !== 0 ||
        basename($cvPath) !== substr($cvPath, strlen($prefix))
    ) {
        throw new RuntimeException("Đường dẫn CV không hợp lệ.");
    }

    $absolutePath = dirname(__DIR__) . DIRECTORY_SEPARATOR
        . str_replace("/", DIRECTORY_SEPARATOR, $cvPath);

    // Xóa thông tin CV khỏi database
    $stmt = $conn->prepare("
        UPDATE candidate_profiles
        SET cv_file = NULL
        WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);

    // Xóa file vật lý nếu file còn tồn tại
    if (is_file($absolutePath) && !unlink($absolutePath)) {
        $_SESSION["upload_messages"] = [
            "Đã xóa CV khỏi hồ sơ, nhưng chưa xóa được file trên máy chủ."
        ];

        header("Location: profile.php");
        exit;
    }

    $_SESSION["upload_messages"] = [
        "Đã xóa CV thành công. Bạn có thể tải CV mới lên."
    ];

} catch (Throwable $e) {
    $_SESSION["upload_errors"] = [
        "Không thể xóa CV. Vui lòng thử lại."
    ];
}

header("Location: profile.php");
exit;

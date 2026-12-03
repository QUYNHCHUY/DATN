<?php
session_start();

require_once "../config/database.php";

// 1. Kiểm tra đăng nhập
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "candidate"
) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

// 2. Chỉ cho phép gửi dữ liệu bằng POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: profile.php");
    exit;
}

// 3. Kiểm tra CSRF token
$sessionToken = $_SESSION["csrf_token"] ?? "";
$formToken = $_POST["csrf_token"] ?? "";

if (
    !is_string($sessionToken) ||
    !is_string($formToken) ||
    $sessionToken === "" ||
    !hash_equals($sessionToken, $formToken)
) {
    $_SESSION["upload_errors"] = [
        "Phiên làm việc không hợp lệ. Vui lòng tải lại trang và thử lại."
    ];

    header("Location: profile.php");
    exit;
}

$errors = [];
$messages = [];
$newFiles = [];

try {
    // 4. Lấy hồ sơ ứng viên hiện tại
    $stmt = $conn->prepare(
        "SELECT avatar, cv_file
         FROM candidate_profiles
         WHERE user_id = ?"
    );

    $stmt->execute([$user_id]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$profile) {
        throw new RuntimeException(
            "Bạn cần lưu thông tin hồ sơ trước khi tải ảnh hoặc CV."
        );
    }

    // 5. Tạo thư mục lưu file
    $projectRoot = dirname(__DIR__);

    $avatarDirectory = $projectRoot . "/uploads/avatars";
    $cvDirectory = $projectRoot . "/uploads/cv";

    foreach ([$avatarDirectory, $cvDirectory] as $directory) {
        if (
            !is_dir($directory) &&
            !mkdir($directory, 0755, true) &&
            !is_dir($directory)
        ) {
            throw new RuntimeException(
                "Không thể tạo thư mục lưu file."
            );
        }
    }

    // Hàm kiểm tra và lưu file tải lên
    $saveUpload = function (string $field, string $directory, array $allowedExtensions, int $maxSize, bool $mustBeImage = false) use (&$errors, &$newFiles) {
        if (!isset($_FILES[$field])) {
            return null;
        }

        $file = $_FILES[$field];

        if ($file["error"] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($file["error"] !== UPLOAD_ERR_OK) {
            $errors[] = "Không thể tải file lên. Vui lòng thử lại.";
            return null;
        }

        if (
            !isset($file["size"]) ||
            $file["size"] <= 0 ||
            $file["size"] > $maxSize
        ) {
            $errors[] = $field === "avatar"
                ? "Ảnh đại diện phải có dung lượng tối đa 2 MB."
                : "CV phải có dung lượng tối đa 5 MB.";

            return null;
        }

        $originalName = $file["name"] ?? "";
        $extension = strtolower(
            pathinfo($originalName, PATHINFO_EXTENSION)
        );

        if (!in_array($extension, $allowedExtensions, true)) {
            $errors[] = $field === "avatar"
                ? "Ảnh chỉ được sử dụng định dạng JPG, JPEG, PNG hoặc WEBP."
                : "CV chỉ được sử dụng định dạng PDF hoặc DOCX.";

            return null;
        }

        // Kiểm tra nội dung thật của file
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file["tmp_name"]);

        if ($mustBeImage) {
            $imageInfo = @getimagesize($file["tmp_name"]);

            $validImageMimes = [
                "image/jpeg",
                "image/png",
                "image/webp"
            ];

            if (
                $imageInfo === false ||
                !in_array($mime, $validImageMimes, true)
            ) {
                $errors[] = "File ảnh không hợp lệ.";
                return null;
            }

            $mimeToExtension = [
                "image/jpeg" => ["jpg", "jpeg"],
                "image/png" => ["png"],
                "image/webp" => ["webp"]
            ];

            if (
                !in_array(
                    $extension,
                    $mimeToExtension[$mime] ?? [],
                    true
                )
            ) {
                $errors[] = "Định dạng ảnh không khớp với nội dung file.";
                return null;
            }
        } else {
            
            if ($extension === "pdf" && $mime !== "application/pdf") {
                $errors[] = "File PDF không hợp lệ.";
                return null;
            }

            if ($extension === "docx") {
                $isValidDocx = false;

                if (class_exists("ZipArchive")) {
                    $zip = new ZipArchive();

                    if ($zip->open($file["tmp_name"]) === true) {
                        $isValidDocx =
                            $zip->locateName("[Content_Types].xml") !== false &&
                            $zip->locateName("word/document.xml") !== false;

                        $zip->close();
                    }
                }

                if (!$isValidDocx) {
                    $errors[] =
                        "File DOCX không hợp lệ hoặc máy chủ chưa hỗ trợ kiểm tra DOCX.";
                    return null;
                }
            }
        }

        // Tạo tên file ngẫu nhiên
        $newName = bin2hex(random_bytes(16)) . "." . $extension;
        $destination = $directory . "/" . $newName;

        if (!move_uploaded_file($file["tmp_name"], $destination)) {
            $errors[] = "Không thể lưu file vào máy chủ.";
            return null;
        }

        $newFiles[] = $destination;

        return $destination;
    };

    // 6. Xử lý ảnh đại diện
    $avatarPath = $saveUpload(
        "avatar",
        $avatarDirectory,
        ["jpg", "jpeg", "png", "webp"],
        2 * 1024 * 1024,
        true
    );

    // 7. Xử lý CV
    $cvPath = $saveUpload(
        "cv_file",
        $cvDirectory,
        ["pdf", "docx"],
        5 * 1024 * 1024
    );

    // Nếu có lỗi, không cập nhật database
    if (!empty($errors)) {
        foreach ($newFiles as $filePath) {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $_SESSION["upload_errors"] = $errors;

        header("Location: profile.php");
        exit;
    }

    // 8. Cập nhật đường dẫn file vào database
    if ($avatarPath !== null || $cvPath !== null) {
        $newAvatarRelative = $avatarPath !== null
            ? "uploads/avatars/" . basename($avatarPath)
            : $profile["avatar"];

        $newCvRelative = $cvPath !== null
            ? "uploads/cv/" . basename($cvPath)
            : $profile["cv_file"];

        $stmt = $conn->prepare(
            "UPDATE candidate_profiles
             SET avatar = ?, cv_file = ?
             WHERE user_id = ?"
        );

        $stmt->execute([
            $newAvatarRelative,
            $newCvRelative,
            $user_id
        ]);

        // Hàm xóa file cũ do hệ thống tạo
        $removeOldFile = function ($oldRelative, string $expectedFolder) use ($projectRoot) {
            if (!is_string($oldRelative) || $oldRelative === "") {
                return;
            }

            $prefix = $expectedFolder . "/";
            $basename = basename($oldRelative);

            if (
                strpos($oldRelative, $prefix) !== 0 ||
                !preg_match(
                    '/^[a-f0-9]{32}\.[a-z0-9]+$/',
                    $basename
                )
            ) {
                return;
            }

            $oldAbsolute = $projectRoot . "/" . $oldRelative;
            $realDirectory = realpath(
                $projectRoot . "/" . $expectedFolder
            );
            $realFile = realpath($oldAbsolute);

            if (
                $realDirectory !== false &&
                $realFile !== false &&
                dirname($realFile) === $realDirectory &&
                is_file($realFile)
            ) {
                unlink($realFile);
            }
        };

        if ($avatarPath !== null) {
            $removeOldFile(
                $profile["avatar"],
                "uploads/avatars"
            );

            $messages[] = "Cập nhật ảnh đại diện thành công.";
        }

        if ($cvPath !== null) {
            $removeOldFile(
                $profile["cv_file"],
                "uploads/cv"
            );

            $messages[] = "Tải CV lên thành công.";
        }
    } else {
        $messages[] = "Bạn chưa chọn ảnh hoặc CV mới.";
    }

    $_SESSION["upload_messages"] = $messages;

} catch (Throwable $e) {
    foreach ($newFiles as $filePath) {
        if (is_file($filePath)) {
            unlink($filePath);
        }
    }

    error_log("Upload profile files error: " . $e->getMessage());

    $_SESSION["upload_errors"] = [
        "Đã xảy ra lỗi khi tải file. Vui lòng kiểm tra lại và thử lại."
    ];
}

header("Location: profile.php");
exit;
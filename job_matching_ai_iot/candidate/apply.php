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

$user_id = (int) $_SESSION["user_id"];

function e($value)
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

if (
    !isset($_GET["job_id"]) ||
    !is_numeric($_GET["job_id"]) ||
    (int) $_GET["job_id"] <= 0
) {
    header("Location: jobs.php");
    exit();
}

$job_id = (int) $_GET["job_id"];

$sqlJob = "
    SELECT
        j.id,
        j.title,
        j.deadline,
        j.status,
        ep.company_name
    FROM jobs j
    INNER JOIN employer_profiles ep
        ON j.employer_id = ep.id
    WHERE j.id = ?
";

$stmtJob = $conn->prepare($sqlJob);
$stmtJob->execute([$job_id]);
$job = $stmtJob->fetch(PDO::FETCH_ASSOC);

if (!$job) {
    header("Location: jobs.php");
    exit();
}

if ($job["status"] !== "published") {
    echo "<script>
        alert('Công việc này hiện không còn tuyển dụng.');
        window.location.href = 'job_detail.php?id=" . $job_id . "';
    </script>";
    exit();
}

if (
    !empty($job["deadline"]) &&
    $job["deadline"] < date("Y-m-d")
) {
    echo "<script>
        alert('Đã hết hạn ứng tuyển cho công việc này.');
        window.location.href = 'job_detail.php?id=" . $job_id . "';
    </script>";
    exit();
}

$sqlProfile = "
    SELECT
        cp.id AS candidate_id,
        cp.cv_file,
        cp.introduction,
        u.full_name,
        u.email,
        u.phone
    FROM users u
    LEFT JOIN candidate_profiles cp
        ON u.id = cp.user_id
    WHERE u.id = ?
";

$stmtProfile = $conn->prepare($sqlProfile);
$stmtProfile->execute([$user_id]);
$candidate = $stmtProfile->fetch(PDO::FETCH_ASSOC);

if (!$candidate) {
    $candidate = [
        "candidate_id" => null,
        "cv_file" => null,
        "introduction" => null,
        "full_name" => $_SESSION["full_name"] ?? "Ứng viên",
        "email" => "",
        "phone" => ""
    ];
}

$candidate_id = (int) ($candidate["candidate_id"] ?? 0);

$message = "";
$error = "";

if ($candidate_id <= 0) {
    $error = "Bạn chưa tạo hồ sơ cá nhân. Vui lòng tạo hồ sơ trước khi ứng tuyển.";
} else {
    $stmtCheck = $conn->prepare("
        SELECT id
        FROM applications
        WHERE candidate_id = ?
          AND job_id = ?
    ");

    $stmtCheck->execute([
        $candidate_id,
        $job_id
    ]);

    if ($stmtCheck->fetch(PDO::FETCH_ASSOC)) {
        $error = "Bạn đã ứng tuyển công việc này.";
    }
}

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    $error === ""
) {
    $cover_letter = trim($_POST["cover_letter"] ?? "");
    $cv_option = $_POST["cv_option"] ?? "";

    $selected_cv_file = trim((string) ($candidate["cv_file"] ?? ""));
    $uploaded_new_cv = false;
    $uploaded_file_path = "";

    if ($cv_option === "current") {
        if (empty($candidate["cv_file"])) {
            $error = "Bạn chưa có CV hiện tại. Vui lòng tải CV lên.";
        } else {
            $selected_cv_file = $candidate["cv_file"];
        }
    } elseif ($cv_option === "new") {
        if (
            !isset($_FILES["new_cv"]) ||
            $_FILES["new_cv"]["error"] === UPLOAD_ERR_NO_FILE
        ) {
            $error = "Vui lòng chọn CV mới để tiếp tục ứng tuyển.";
        } elseif ($_FILES["new_cv"]["error"] !== UPLOAD_ERR_OK) {
            $error = "Không thể tải CV lên. Vui lòng thử lại.";
        } else {
            $file = $_FILES["new_cv"];

            $originalName = $file["name"];
            $fileSize = (int) $file["size"];
            $tmpName = $file["tmp_name"];

            $extension = strtolower(
                pathinfo($originalName, PATHINFO_EXTENSION)
            );

            $allowedExtensions = [
                "pdf",
                "doc",
                "docx"
            ];

            if (!in_array($extension, $allowedExtensions, true)) {
                $error = "CV chỉ được phép có định dạng PDF, DOC hoặc DOCX.";
            } elseif ($fileSize > 10 * 1024 * 1024) {
                $error = "CV không được vượt quá 10 MB.";
            } elseif (!is_uploaded_file($tmpName)) {
                $error = "File CV không hợp lệ.";
            } else {
                $uploadDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR . "cv";

                if (!is_dir($uploadDirectory)) {
                    if (!mkdir($uploadDirectory, 0775, true)) {
                        $error = "Không thể tạo thư mục lưu CV.";
                    }
                }

                if ($error === "") {
                    $safeBaseName = preg_replace(
                        "/[^a-zA-Z0-9_-]/",
                        "_",
                        pathinfo($originalName, PATHINFO_FILENAME)
                    );

                    if ($safeBaseName === "") {
                        $safeBaseName = "cv";
                    }

                    $newFileName =
                        "application_" .
                        $candidate_id .
                        "_" .
                        $job_id .
                        "_" .
                        date("YmdHis") .
                        "_" .
                        bin2hex(random_bytes(4)) .
                        "_" .
                        $safeBaseName .
                        "." .
                        $extension;

                    $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $newFileName;

                    if (!move_uploaded_file($tmpName, $destination)) {
                        $error = "Không thể lưu CV mới. Vui lòng thử lại.";
                    } else {
                        $selected_cv_file = "uploads/cv/" . $newFileName;
                        $uploaded_file_path = $destination;
                        $uploaded_new_cv = true;
                    }
                }
            }
        }
    } else {
        $error = "Vui lòng chọn CV để ứng tuyển.";
    }

    if ($error === "") {
        try {
            $conn->beginTransaction();

            $stmtCheck = $conn->prepare("
                SELECT id
                FROM applications
                WHERE candidate_id = ?
                  AND job_id = ?
            ");

            $stmtCheck->execute([
                $candidate_id,
                $job_id
            ]);

            if ($stmtCheck->fetch(PDO::FETCH_ASSOC)) {
                $conn->rollBack();

                if (
                    $uploaded_new_cv &&
                    $uploaded_file_path !== "" &&
                    file_exists($uploaded_file_path)
                ) {
                    unlink($uploaded_file_path);
                }

                $error = "Bạn đã ứng tuyển công việc này.";
            } else {
                $stmtApply = $conn->prepare("
                    INSERT INTO applications (
                        candidate_id,
                        job_id,
                        cv_file,
                        cover_letter,
                        status
                    )
                    VALUES (?, ?, ?, ?, 'pending')
                ");

                $stmtApply->execute([
                    $candidate_id,
                    $job_id,
                    $selected_cv_file,
                    $cover_letter
                ]);

                $application_id = $conn->lastInsertId();

                $stmtHistory = $conn->prepare("
                    INSERT INTO application_status_history (
                        application_id,
                        status,
                        note
                    )
                    VALUES (
                        ?,
                        'pending',
                        'Ứng viên đã gửi đơn ứng tuyển'
                    )
                ");

                $stmtHistory->execute([
                    $application_id
                ]);

                $stmtEmployer = $conn->prepare("
                    SELECT
                        u.id AS employer_user_id
                    FROM jobs j
                    INNER JOIN employer_profiles ep
                        ON j.employer_id = ep.id
                    INNER JOIN users u
                        ON ep.user_id = u.id
                    WHERE j.id = ?
                ");

                $stmtEmployer->execute([
                    $job_id
                ]);

                $employerUser = $stmtEmployer->fetch(PDO::FETCH_ASSOC);

                if ($employerUser) {
                    $stmtNotification = $conn->prepare("
                        INSERT INTO notifications (
                            user_id,
                            title,
                            message,
                            type,
                            is_read
                        )
                        VALUES (?, ?, ?, 'application', 0)
                    ");

                    $stmtNotification->execute([
                        $employerUser["employer_user_id"],
                        "Có ứng viên mới",
                        $candidate["full_name"]
                            . " đã ứng tuyển vị trí "
                            . $job["title"]
                    ]);
                }

                $conn->commit();

                $message = "Ứng tuyển thành công!";
            }
        } catch (PDOException $ex) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            if (
                $uploaded_new_cv &&
                $uploaded_file_path !== "" &&
                file_exists($uploaded_file_path)
            ) {
                unlink($uploaded_file_path);
            }

            $error = "Không thể gửi đơn ứng tuyển. Vui lòng thử lại.";
        }
    }
}

$hasCurrentCv = !empty($candidate["cv_file"]);
$currentCvName = "";

if ($hasCurrentCv) {
    $currentCvName = basename(
        str_replace("\\", "/", $candidate["cv_file"])
    );
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Ứng tuyển việc làm</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            background: #f4f7fb;
            color: #333;
        }

        .main {
            width: 100%;
            min-height: 100vh;
            padding: 30px 24px;
        }

        .container {
            width: 100%;
            max-width: 900px;
            margin: 0 auto;
        }

        .header {
            background: #2563eb;
            color: white;
            padding: 25px 30px;
            border-radius: 12px 12px 0 0;
            overflow-wrap: anywhere;
        }

        .header h1 {
            font-size: 25px;
            margin: 0 0 8px;
        }

        .header p {
            margin: 5px 0;
        }

        .content {
            background: white;
            padding: 30px;
            border-radius: 0 0 12px 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .message {
            background: #dcfce7;
            color: #166534;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            overflow-wrap: anywhere;
        }

        .candidate-box {
            background: #f8fafc;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
            overflow-wrap: anywhere;
        }

        .candidate-box h2 {
            margin: 0 0 15px;
            font-size: 19px;
        }

        .candidate-box p {
            margin: 0 0 10px;
            line-height: 1.6;
        }

        .cv-section {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .cv-section h2 {
            margin: 0 0 8px;
            font-size: 19px;
            color: #1e3a8a;
        }

        .cv-section-description {
            margin: 0 0 18px;
            color: #475569;
            line-height: 1.6;
        }

        .cv-option {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 15px;
            background: white;
            border: 1px solid #dbeafe;
            border-radius: 8px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .cv-option:hover {
            border-color: #2563eb;
        }

        .cv-option input[type="radio"] {
            margin-top: 4px;
            width: 18px;
            height: 18px;
            accent-color: #2563eb;
            flex-shrink: 0;
        }

        .cv-option-content {
            flex: 1;
            min-width: 0;
        }

        .cv-option-title {
            font-weight: bold;
            color: #1e293b;
            margin-bottom: 5px;
        }

        .cv-option-text {
            color: #64748b;
            font-size: 14px;
            line-height: 1.5;
            word-break: break-word;
        }

        .new-cv-box {
            display: none;
            margin-top: 10px;
            padding: 15px;
            background: #f8fafc;
            border: 1px dashed #94a3b8;
            border-radius: 8px;
        }

        .new-cv-box.active {
            display: block;
        }

        .new-cv-box label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .new-cv-box input[type="file"] {
            width: 100%;
            padding: 10px;
            background: white;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            cursor: pointer;
        }

        .new-cv-box .file-note {
            margin-top: 8px;
            color: #64748b;
            font-size: 13px;
            line-height: 1.5;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        textarea {
            display: block;
            width: 100%;
            min-height: 180px;
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 7px;
            resize: vertical;
            font-size: 14px;
            line-height: 1.6;
            outline: none;
        }

        textarea:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        .note {
            color: #6b7280;
            font-size: 13px;
            margin-top: 6px;
            line-height: 1.5;
        }

        .buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 25px;
        }

        .btn {
            display: inline-block;
            padding: 12px 20px;
            border-radius: 7px;
            text-decoration: none;
            border: none;
            cursor: pointer;
            font-size: 15px;
            text-align: center;
            transition: background 0.2s ease;
        }

        .btn-primary {
            background: #2563eb;
            color: white;
        }

        .btn-primary:hover {
            background: #1d4ed8;
        }

        .btn-secondary {
            background: #e5e7eb;
            color: #374151;
        }

        .btn-secondary:hover {
            background: #d1d5db;
        }

        .btn-success {
            background: #16a34a;
            color: white;
        }

        .btn-success:hover {
            background: #15803d;
        }

        .required {
            color: #dc2626;
        }

        @media (max-width: 700px) {
            .main {
                width: 100%;
                margin-left: 0;
                padding: 15px;
            }

            .container {
                max-width: 100%;
            }

            .header {
                padding: 20px;
            }

            .header h1 {
                font-size: 22px;
            }

            .content {
                padding: 20px;
            }

            .cv-section {
                padding: 15px;
            }

            .buttons {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }
    </style>
</head>

<body>

    <main class="main">
        <div class="container">

            <div class="header">
                <h1>Ứng tuyển việc làm</h1>

                <p>
                    <?= e($job["title"]) ?>
                </p>

                <p>
                    <?= e($job["company_name"]) ?>
                </p>
            </div>

            <div class="content">

                <?php if ($message !== ""): ?>

                    <div class="message">
                        <strong>
                            <?= e($message) ?>
                        </strong>

                        <div class="buttons">
                            <a
                                href="applications.php"
                                class="btn btn-primary">
                                Xem hồ sơ đã ứng tuyển
                            </a>

                            <a
                                href="jobs.php"
                                class="btn btn-secondary">
                                Tìm việc khác
                            </a>
                        </div>
                    </div>

                <?php else: ?>

                    <?php if ($error !== ""): ?>

                        <div class="error">
                            <?= e($error) ?>

                            <?php if ($candidate_id <= 0): ?>

                                <div class="buttons">
                                    <a
                                        href="profile.php"
                                        class="btn btn-primary">
                                        Cập nhật hồ sơ
                                    </a>
                                </div>

                            <?php elseif (strpos($error, "đã ứng tuyển") !== false): ?>

                                <div class="buttons">
                                    <a
                                        href="applications.php"
                                        class="btn btn-primary">
                                        Xem hồ sơ đã ứng tuyển
                                    </a>
                                </div>

                            <?php endif; ?>
                        </div>

                    <?php endif; ?>

                    <div class="candidate-box">

                        <h2>Thông tin ứng viên</h2>

                        <p>
                            <strong>Họ tên:</strong>
                            <?= e($candidate["full_name"]) ?>
                        </p>

                        <p>
                            <strong>Email:</strong>
                            <?= e($candidate["email"]) ?>
                        </p>

                        <p>
                            <strong>Số điện thoại:</strong>
                            <?= e($candidate["phone"] ?: "Chưa cập nhật") ?>
                        </p>

                        <p>
                            <strong>CV:</strong>

                            <?php if ($hasCurrentCv): ?>

                                <span style="color:#166534;font-weight:bold;">
                                    Đã có CV
                                </span>

                            <?php else: ?>

                                <span style="color:#dc2626;font-weight:bold;">
                                    Chưa có CV
                                </span>

                            <?php endif; ?>

                        </p>

                    </div>

                    <?php if ($error === ""): ?>

                        <form
                            method="POST"
                            action="apply.php?job_id=<?= $job_id ?>"
                            enctype="multipart/form-data"
                            id="applicationForm">

                            <div class="cv-section">

                                <h2>
                                    <?= $hasCurrentCv
                                        ? "Xác nhận CV ứng tuyển"
                                        : "Tải CV để ứng tuyển" ?>
                                </h2>

                                <?php if ($hasCurrentCv): ?>

                                    <p class="cv-section-description">
                                        Bạn đã có CV trong hồ sơ. Hãy xác nhận sử dụng CV hiện tại hoặc tải lên một CV khác cho đơn ứng tuyển này.
                                    </p>

                                    <label class="cv-option">

                                        <input
                                            type="radio"
                                            name="cv_option"
                                            value="current"
                                            checked>

                                        <div class="cv-option-content">

                                            <div class="cv-option-title">
                                                Ứng tuyển bằng CV hiện tại
                                            </div>

                                            <div class="cv-option-text">
                                                <?= e($currentCvName) ?>
                                            </div>

                                        </div>

                                    </label>

                                    <label class="cv-option">

                                        <input
                                            type="radio"
                                            name="cv_option"
                                            value="new"
                                            id="cvOptionNew">

                                        <div class="cv-option-content">

                                            <div class="cv-option-title">
                                                Tải CV khác lên
                                            </div>

                                            <div class="cv-option-text">
                                                Sử dụng một CV khác cho đơn ứng tuyển này.
                                            </div>

                                        </div>

                                    </label>

                                    <div
                                        class="new-cv-box"
                                        id="newCvBox">

                                        <label for="new_cv">
                                            Chọn CV mới
                                            <span class="required">*</span>
                                        </label>

                                        <input
                                            type="file"
                                            id="new_cv"
                                            name="new_cv"
                                            accept=".pdf,.doc,.docx">

                                        <div class="file-note">
                                            Chấp nhận PDF, DOC, DOCX. Dung lượng tối đa 10 MB.
                                        </div>

                                    </div>

                                <?php else: ?>

                                    <p class="cv-section-description">
                                        Bạn chưa có CV trong hồ sơ. Vui lòng tải CV lên trước khi gửi đơn ứng tuyển.
                                    </p>

                                    <label class="cv-option">

                                        <input
                                            type="radio"
                                            name="cv_option"
                                            value="new"
                                            checked>

                                        <div class="cv-option-content">

                                            <div class="cv-option-title">
                                                Tải CV lên để ứng tuyển
                                            </div>

                                            <div class="cv-option-text">
                                                Chọn CV của bạn để gửi cùng đơn ứng tuyển.
                                            </div>

                                        </div>

                                    </label>

                                    <div
                                        class="new-cv-box active"
                                        id="newCvBox">

                                        <label for="new_cv">
                                            Chọn CV
                                            <span class="required">*</span>
                                        </label>

                                        <input
                                            type="file"
                                            id="new_cv"
                                            name="new_cv"
                                            accept=".pdf,.doc,.docx"
                                            required>

                                        <div class="file-note">
                                            Chấp nhận PDF, DOC, DOCX. Dung lượng tối đa 10 MB.
                                        </div>

                                    </div>

                                <?php endif; ?>

                            </div>

                            <div class="form-group">

                                <label for="cover_letter">
                                    Thư giới thiệu
                                </label>

                                <textarea
                                    id="cover_letter"
                                    name="cover_letter"
                                    placeholder="Giới thiệu ngắn gọn về bản thân và lý do bạn phù hợp với công việc..."></textarea>

                                <div class="note">
                                    Bạn có thể giới thiệu kinh nghiệm, kỹ năng và lý do muốn ứng tuyển.
                                </div>

                            </div>

                            <div class="buttons">

                                <button
                                    type="submit"
                                    class="btn btn-success">
                                    Gửi đơn ứng tuyển
                                </button>

                                <a
                                    href="job_detail.php?id=<?= $job_id ?>"
                                    class="btn btn-secondary">
                                    Quay lại
                                </a>

                            </div>

                        </form>

                    <?php else: ?>

                        <div class="buttons">

                            <a
                                href="job_detail.php?id=<?= $job_id ?>"
                                class="btn btn-secondary">
                                Quay lại công việc
                            </a>

                        </div>

                    <?php endif; ?>

                <?php endif; ?>

            </div>
        </div>
    </main>

    <script>
        const cvOptionNew = document.getElementById("cvOptionNew");
        const newCvBox = document.getElementById("newCvBox");
        const newCvInput = document.getElementById("new_cv");

        function updateCvSelection() {
            if (!cvOptionNew || !newCvBox || !newCvInput) {
                return;
            }

            if (cvOptionNew.checked) {
                newCvBox.classList.add("active");
                newCvInput.required = true;
            } else {
                newCvBox.classList.remove("active");
                newCvInput.required = false;
                newCvInput.value = "";
            }
        }

        document.querySelectorAll('input[name="cv_option"]').forEach(function(radio) {
            radio.addEventListener("change", updateCvSelection);
        });

        updateCvSelection();
    </script>

</body>

</html>
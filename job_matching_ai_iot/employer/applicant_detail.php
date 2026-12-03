<?php

session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "employer") {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: applicants.php");
    exit();
}

$application_id = (int) $_GET["id"];

$sqlEmployer = "
    SELECT id, company_name
    FROM employer_profiles
    WHERE user_id = ?
";

$stmtEmployer = $conn->prepare($sqlEmployer);
$stmtEmployer->execute([$user_id]);

$employer = $stmtEmployer->fetch(PDO::FETCH_ASSOC);

if (!$employer) {
    header("Location: profile.php");
    exit();
}

$employer_id = $employer["id"];

$sql = "
    SELECT
        a.id AS application_id,
        a.status AS application_status,
        a.cover_letter,
        a.cv_file AS application_cv,

        j.id AS job_id,
        j.title AS job_title,

        u.id AS candidate_user_id,
        u.full_name,
        u.email,
        u.phone,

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
        cp.cv_file AS profile_cv,
        cp.introduction

    FROM applications a

    INNER JOIN jobs j
        ON a.job_id = j.id

    INNER JOIN users u
        ON a.candidate_id = u.id

    LEFT JOIN candidate_profiles cp
        ON u.id = cp.user_id

    WHERE a.id = ?
      AND j.employer_id = ?
";

$stmt = $conn->prepare($sql);

$stmt->execute([
    $application_id,
    $employer_id
]);

$applicant = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$applicant) {
    echo "Không tìm thấy hồ sơ ứng viên.";
    exit();
}


$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $new_status = $_POST["status"] ?? "";

    $allowed_status = [
        "pending",
        "reviewing",
        "interview",
        "accepted",
        "rejected"
    ];

    $statusTextList = [
        "pending" => "Chờ xem xét",
        "reviewing" => "Đang xem xét",
        "interview" => "Mời phỏng vấn",
        "accepted" => "Đã nhận",
        "rejected" => "Từ chối"
    ];

    if (!in_array($new_status, $allowed_status, true)) {
        $message = "Trạng thái không hợp lệ.";
    } else {
        $interviewDate = trim($_POST["interview_date"] ?? "");
        $interviewType = trim($_POST["interview_type"] ?? "");
        $location = trim($_POST["location"] ?? "");
        $notes = trim($_POST["notes"] ?? "");

        // Nếu chọn mời phỏng vấn, phải nhập đủ thông tin lịch.
        if (
            $new_status === "interview" &&
            (
                $interviewDate === "" ||
                $interviewType === "" ||
                $location === ""
            )
        ) {
            $message = "Vui lòng nhập ngày giờ, hình thức và địa điểm phỏng vấn.";
        } else {
            try {
                $conn->beginTransaction();

                $stmtCheck = $conn->prepare("
                    SELECT TOP 1 a.id, a.status
                    FROM applications a
                    INNER JOIN jobs j ON a.job_id = j.id
                    WHERE a.id = ? AND j.employer_id = ?
                    FOR UPDATE
                ");
                $stmtCheck->execute([$application_id, $employer_id]);
                $currentApplication = $stmtCheck->fetch(PDO::FETCH_ASSOC);

                if (!$currentApplication) {
                    throw new RuntimeException("Không tìm thấy hồ sơ ứng tuyển hợp lệ.");
                }

                if ($new_status === "interview") {
                    $dateObject = DateTime::createFromFormat(
                        "Y-m-d\TH:i",
                        $interviewDate
                    );

                    if (
                        !$dateObject ||
                        $dateObject->format("Y-m-d\TH:i") !== $interviewDate
                    ) {
                        throw new RuntimeException("Ngày giờ phỏng vấn không hợp lệ.");
                    }

                    if ($dateObject <= new DateTime()) {
                        throw new RuntimeException("Vui lòng chọn ngày giờ phỏng vấn trong tương lai.");
                    }

                    $stmtExisting = $conn->prepare("
                        SELECT TOP 1 id
                        FROM interviews
                        WHERE application_id = ?
                        FOR UPDATE
                    ");
                    $stmtExisting->execute([$application_id]);
                    $existingInterview = $stmtExisting->fetch(PDO::FETCH_ASSOC);

                    if ($existingInterview) {
                        $stmtInterview = $conn->prepare("
                            UPDATE interviews
                            SET interview_date = ?,
                                location = ?,
                                interview_type = ?,
                                notes = ?,
                                status = 'scheduled'
                            WHERE id = ?
                        ");
                        $stmtInterview->execute([
                            $dateObject->format("Y-m-d H:i:s"),
                            $location,
                            $interviewType,
                            $notes,
                            $existingInterview["id"]
                        ]);
                    } else {
                        // Chưa có lịch thì tạo lịch mới.
                        $stmtInterview = $conn->prepare("
                            INSERT INTO interviews (
                                application_id,
                                interview_date,
                                location,
                                interview_type,
                                notes,
                                status
                            )
                            VALUES (?, ?, ?, ?, ?, 'scheduled')
                        ");
                        $stmtInterview->execute([
                            $application_id,
                            $dateObject->format("Y-m-d H:i:s"),
                            $location,
                            $interviewType,
                            $notes
                        ]);
                    }
                }

                // Cập nhật trạng thái đơn ứng tuyển.
                $stmtUpdate = $conn->prepare("
                    UPDATE applications
                    SET status = ?
                    WHERE id = ?
                ");
                $stmtUpdate->execute([$new_status, $application_id]);

                // Lưu lịch sử trạng thái.
                $note = "Nhà tuyển dụng cập nhật trạng thái: "
                    . $statusTextList[$new_status];

                if ($new_status === "interview") {
                    $note .= ". Lịch phỏng vấn: "
                        . $dateObject->format("d/m/Y H:i")
                        . "; Hình thức: " . $interviewType
                        . "; Địa điểm: " . $location;
                }

                $stmtHistory = $conn->prepare("
                    INSERT INTO application_status_history (
                        application_id,
                        status,
                        note
                    )
                    VALUES (?, ?, ?)
                ");
                $stmtHistory->execute([
                    $application_id,
                    $new_status,
                    $note
                ]);

                // Gửi thông báo đến tài khoản ứng viên.
                $notificationMessage = "Hồ sơ ứng tuyển vị trí '"
                    . $applicant["job_title"]
                    . "' đã được cập nhật trạng thái: "
                    . $statusTextList[$new_status]
                    . ".";

                if ($new_status === "interview") {
                    $notificationMessage .=
                        " Lịch phỏng vấn: "
                        . $dateObject->format("d/m/Y H:i")
                        . ". Hình thức: " . $interviewType
                        . ". Địa điểm/đường dẫn: " . $location;

                    if ($notes !== "") {
                        $notificationMessage .= ". Ghi chú: " . $notes;
                    }
                }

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

                $notificationTitle = $new_status === "interview"
                    ? "Bạn được mời phỏng vấn"
                    : "Cập nhật hồ sơ ứng tuyển";

                $stmtNotification->execute([
                    $applicant["candidate_user_id"],
                    $notificationTitle,
                    $notificationMessage
                ]);

                $conn->commit();

                $applicant["application_status"] = $new_status;

                $message = $new_status === "interview"
                    ? "Đã lưu lịch và gửi thông tin phỏng vấn cho ứng viên."
                    : "Đã cập nhật trạng thái hồ sơ.";
            } catch (Throwable $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                $message = $e instanceof RuntimeException
                    ? $e->getMessage()
                    : "Không thể lưu thông tin. Vui lòng kiểm tra cấu trúc bảng interviews và thử lại.";
            }
        }
    }
}


$sqlSkills = "
    SELECT
        s.skill_name,
        cs.level

    FROM candidate_skills cs

    INNER JOIN skills s
        ON cs.skill_id = s.id

    WHERE cs.candidate_id = ?
";

$stmtSkills = $conn->prepare($sqlSkills);

$stmtSkills->execute([
    $applicant["candidate_user_id"]
]);

$skills = $stmtSkills->fetchAll(PDO::FETCH_ASSOC);

function statusText($status)
{
    $list = [
        "pending" => "Chờ xem xét",
        "reviewing" => "Đang xem xét",
        "interview" => "Mời phỏng vấn",
        "accepted" => "Đã nhận",
        "rejected" => "Từ chối"
    ];

    return $list[$status] ?? $status;
}

?>

<!DOCTYPE html>

<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Hồ sơ ứng viên</title>


    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f7fb;
            color: #333;
        }

        .main {
            margin-left: 240px;
            min-height: 100vh;
            padding: 35px 20px;
        }

        .container {
            width: 94%;
            max-width: 1000px;
            margin: 0 auto;
        }

        .header {
            background: #2563eb;
            color: white;

            padding: 28px 30px;

            border-radius: 12px 12px 0 0;
        }

        .header h1 {
            font-size: 27px;
            margin-bottom: 8px;
        }

        .header p {
            margin-top: 5px;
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

            padding: 14px;

            border-radius: 8px;

            margin-bottom: 20px;
        }

        .section {
            margin-bottom: 30px;
        }

        .section h2 {
            font-size: 20px;

            color: #1f2937;

            border-bottom: 2px solid #2563eb;

            padding-bottom: 8px;

            margin-bottom: 15px;
        }

        .info-grid {
            display: grid;

            grid-template-columns: repeat(2, 1fr);

            gap: 12px;
        }

        .info-item {
            background: #f8fafc;

            padding: 14px;

            border-radius: 7px;
        }

        .label {
            color: #6b7280;

            font-size: 13px;

            margin-bottom: 5px;
        }

        .value {
            color: #1f2937;

            line-height: 1.5;
        }

        .text-box {
            background: #f8fafc;

            padding: 18px;

            border-radius: 8px;

            line-height: 1.7;

            white-space: pre-line;

            color: #4b5563;
        }

        .skill-list {
            display: flex;

            flex-wrap: wrap;

            gap: 10px;
        }

        .skill {
            background: #eff6ff;

            color: #1d4ed8;

            padding: 8px 13px;

            border-radius: 20px;

            font-size: 14px;
        }

        .cv-box {
            background: #f8fafc;

            padding: 18px;

            border-radius: 8px;
        }

        .cv-box a {
            display: inline-block;

            margin-top: 10px;

            background: #2563eb;

            color: white;

            padding: 10px 16px;

            border-radius: 7px;

            text-decoration: none;
        }

        .cv-box a:hover {
            background: #1d4ed8;
        }

        .status-box {
            background: #eff6ff;

            border: 1px solid #bfdbfe;

            padding: 22px;

            border-radius: 9px;
        }

        select {
            width: 100%;

            padding: 12px;

            border: 1px solid #d1d5db;

            border-radius: 7px;

            margin: 10px 0 15px;

            font-size: 15px;
        }

        button {
            background: #2563eb;

            color: white;

            border: none;

            padding: 11px 20px;

            border-radius: 7px;

            cursor: pointer;

            font-size: 15px;
        }

        button:hover {
            background: #1d4ed8;
        }

        .back {
            display: inline-block;

            margin-top: 20px;

            background: #e5e7eb;

            color: #374151;

            padding: 11px 18px;

            border-radius: 7px;

            text-decoration: none;
        }

        .back:hover {
            background: #d1d5db;
        }

        @media (max-width: 900px) {

            .main {
                margin-left: 240px;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

        }


        .interview-fields {
            margin-top: 18px;
            padding: 20px;
            background: #ffffff;
            border: 1px solid #bfdbfe;
            border-radius: 9px;
        }

        .interview-fields h3 {
            margin-bottom: 15px;
            color: #1d4ed8;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 7px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #d1d5db;
            border-radius: 7px;
            font-size: 14px;
        }

        .form-group textarea {
            min-height: 90px;
            resize: vertical;
        }

        .required {
            color: #dc2626;
        }
    </style>

</head>


<body>

    <?php include "sidebar.php"; ?>

    <div class="main">

        <div class="container">

            <div class="header">

                <h1>
                    Hồ sơ ứng viên
                </h1>

                <p>
                    <?= htmlspecialchars($applicant["full_name"]) ?>
                </p>

                <p>
                    Ứng tuyển:
                    <?= htmlspecialchars($applicant["job_title"]) ?>
                </p>

            </div>

            <div class="content">

                <?php if ($message): ?>

                    <div class="message">
                        <?= htmlspecialchars($message) ?>
                    </div>

                <?php endif; ?>

                <div class="section">

                    <h2>
                        Thông tin cá nhân
                    </h2>


                    <div class="info-grid">


                        <div class="info-item">

                            <div class="label">
                                Họ tên
                            </div>

                            <div class="value">
                                <?= htmlspecialchars(
                                    $applicant["full_name"]
                                ) ?>
                            </div>

                        </div>


                        <div class="info-item">

                            <div class="label">
                                Email
                            </div>

                            <div class="value">
                                <?= htmlspecialchars(
                                    $applicant["email"]
                                ) ?>
                            </div>

                        </div>


                        <div class="info-item">

                            <div class="label">
                                Số điện thoại
                            </div>

                            <div class="value">
                                <?= htmlspecialchars(
                                    $applicant["phone"]
                                    ?: "Chưa cập nhật"
                                ) ?>
                            </div>

                        </div>


                        <div class="info-item">

                            <div class="label">
                                Giới tính
                            </div>

                            <div class="value">
                                <?= htmlspecialchars(
                                    $applicant["gender"]
                                    ?: "Chưa cập nhật"
                                ) ?>
                            </div>

                        </div>


                        <div class="info-item">

                            <div class="label">
                                Thành phố
                            </div>

                            <div class="value">
                                <?= htmlspecialchars(
                                    $applicant["city"]
                                    ?: "Chưa cập nhật"
                                ) ?>
                            </div>

                        </div>


                        <div class="info-item">

                            <div class="label">
                                Địa chỉ
                            </div>

                            <div class="value">
                                <?= htmlspecialchars(
                                    $applicant["address"]
                                    ?: "Chưa cập nhật"
                                ) ?>
                            </div>

                        </div>


                    </div>

                </div>

                <div class="section">

                    <h2>
                        Thông tin nghề nghiệp
                    </h2>


                    <div class="info-grid">


                        <div class="info-item">

                            <div class="label">
                                Vị trí mong muốn
                            </div>

                            <div class="value">
                                <?= htmlspecialchars(
                                    $applicant["desired_position"]
                                    ?: "Chưa cập nhật"
                                ) ?>
                            </div>

                        </div>


                        <div class="info-item">

                            <div class="label">
                                Ngành mong muốn
                            </div>

                            <div class="value">
                                <?= htmlspecialchars(
                                    $applicant["desired_industry"]
                                    ?: "Chưa cập nhật"
                                ) ?>
                            </div>

                        </div>


                        <div class="info-item">

                            <div class="label">
                                Khu vực mong muốn
                            </div>

                            <div class="value">
                                <?= htmlspecialchars(
                                    $applicant["desired_location"]
                                    ?: "Chưa cập nhật"
                                ) ?>
                            </div>

                        </div>


                        <div class="info-item">

                            <div class="label">
                                Mức lương mong muốn
                            </div>

                            <div class="value">

                                <?php if (!empty($applicant["desired_salary"])): ?>

                                    <?= number_format(
                                        (float) $applicant["desired_salary"],
                                        0,
                                        ",",
                                        "."
                                    ) ?> VNĐ

                                <?php else: ?>

                                    Chưa cập nhật

                                <?php endif; ?>

                            </div>

                        </div>


                        <div class="info-item">

                            <div class="label">
                                Học vấn
                            </div>

                            <div class="value">
                                <?= htmlspecialchars(
                                    $applicant["education"]
                                    ?: "Chưa cập nhật"
                                ) ?>
                            </div>

                        </div>


                        <div class="info-item">

                            <div class="label">
                                Kinh nghiệm
                            </div>

                            <div class="value">
                                <?= htmlspecialchars(
                                    $applicant["experience"]
                                    ?: "Chưa cập nhật"
                                ) ?>
                            </div>

                        </div>


                    </div>

                </div>

                <div class="section">

                    <h2>
                        Giới thiệu bản thân
                    </h2>

                    <div class="text-box">

                        <?= htmlspecialchars(
                            $applicant["introduction"]
                            ?: "Ứng viên chưa cập nhật phần giới thiệu."
                        ) ?>

                    </div>

                </div>

                <div class="section">

                    <h2>
                        Kỹ năng
                    </h2>


                    <?php if (count($skills) > 0): ?>

                        <div class="skill-list">

                            <?php foreach ($skills as $skill): ?>

                                <div class="skill">

                                    <?= htmlspecialchars(
                                        $skill["skill_name"]
                                    ) ?>

                                    -

                                    <?= htmlspecialchars(
                                        $skill["level"]
                                    ) ?>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="text-box">
                            Ứng viên chưa cập nhật kỹ năng.
                        </div>

                    <?php endif; ?>

                </div>

                <div class="section">

                    <h2>
                        Thư giới thiệu khi ứng tuyển
                    </h2>

                    <div class="text-box">

                        <?= htmlspecialchars(
                            $applicant["cover_letter"]
                            ?: "Ứng viên không nhập thư giới thiệu."
                        ) ?>

                    </div>

                </div>

                <div class="section">

                    <h2>
                        CV
                    </h2>


                    <div class="cv-box">

                        <?php

                        $cv = $applicant["application_cv"]
                            ?: $applicant["profile_cv"];

                        ?>


                        <?php if (!empty($cv)): ?>

                            <p>
                                Ứng viên đã cung cấp CV.
                            </p>

                            <a href="../<?= htmlspecialchars($cv) ?>" target="_blank">
                                Xem CV
                            </a>

                        <?php else: ?>

                            <p>
                                Ứng viên chưa tải CV lên hệ thống.
                            </p>

                        <?php endif; ?>

                    </div>

                </div>

                <div class="section">

                    <h2>
                        Trạng thái hồ sơ
                    </h2>


                    <div class="status-box">

                        <p>

                            Trạng thái hiện tại:

                            <strong>

                                <?= htmlspecialchars(
                                    statusText(
                                        $applicant["application_status"]
                                    )
                                ) ?>

                            </strong>

                        </p>



                        <form method="POST" id="statusForm">

                            <label for="status">Chọn trạng thái hồ sơ</label>

                            <select name="status" id="status" required>
                                <option value="pending" <?= $applicant["application_status"] === "pending" ? "selected" : "" ?>>
                                    Chờ xem xét
                                </option>

                                <option value="reviewing" <?= $applicant["application_status"] === "reviewing" ? "selected" : "" ?>>
                                    Đang xem xét
                                </option>

                                <option value="interview" <?= $applicant["application_status"] === "interview" ? "selected" : "" ?>>
                                    Mời phỏng vấn
                                </option>

                                <option value="accepted" <?= $applicant["application_status"] === "accepted" ? "selected" : "" ?>>
                                    Đã nhận
                                </option>

                                <option value="rejected" <?= $applicant["application_status"] === "rejected" ? "selected" : "" ?>>
                                    Từ chối
                                </option>
                            </select>

                            <div id="interviewFields" class="interview-fields" hidden>

                                <h3>Thông tin lịch phỏng vấn</h3>

                                <div class="form-group">
                                    <label for="interview_date">
                                        Ngày và giờ phỏng vấn <span class="required">*</span>
                                    </label>
                                    <input type="datetime-local" id="interview_date" name="interview_date"
                                        value="<?= htmlspecialchars($_POST["interview_date"] ?? "", ENT_QUOTES, "UTF-8") ?>">
                                </div>

                                <div class="form-group">
                                    <label for="interview_type">
                                        Hình thức phỏng vấn <span class="required">*</span>
                                    </label>
                                    <select id="interview_type" name="interview_type">
                                        <option value="">-- Chọn hình thức --</option>
                                        <option value="Trực tiếp" <?= ($_POST["interview_type"] ?? "") === "Trực tiếp" ? "selected" : "" ?>>
                                            Trực tiếp
                                        </option>
                                        <option value="Trực tuyến" <?= ($_POST["interview_type"] ?? "") === "Trực tuyến" ? "selected" : "" ?>>
                                            Trực tuyến
                                        </option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="location">
                                        Địa điểm hoặc đường dẫn họp <span class="required">*</span>
                                    </label>
                                    <input type="text" id="location" name="location" maxlength="500"
                                        placeholder="Ví dụ: Văn phòng công ty hoặc link Google Meet"
                                        value="<?= htmlspecialchars($_POST["location"] ?? "", ENT_QUOTES, "UTF-8") ?>">
                                </div>

                                <div class="form-group">
                                    <label for="notes">Ghi chú cho ứng viên</label>
                                    <textarea id="notes" name="notes" maxlength="2000"
                                        placeholder="Ví dụ: Mang theo CV bản in, đến trước 10 phút..."><?= htmlspecialchars($_POST["notes"] ?? "", ENT_QUOTES, "UTF-8") ?></textarea>
                                </div>

                                <p style="color:#6b7280; font-size:13px; margin-bottom:15px;">
                                    Vui lòng kiểm tra kỹ thông tin trước khi gửi lời mời.
                                </p>

                            </div>

                            <button type="submit">
                                Cập nhật trạng thái
                            </button>

                        </form>

                        <script>
                            (function () {
                                const statusSelect = document.getElementById("status");
                                const fields = document.getElementById("interviewFields");

                                const dateInput = document.getElementById("interview_date");
                                const typeInput = document.getElementById("interview_type");
                                const locationInput = document.getElementById("location");

                                function toggleInterviewFields() {
                                    const show = statusSelect.value === "interview";

                                    fields.hidden = !show;

                                    dateInput.required = show;
                                    typeInput.required = show;
                                    locationInput.required = show;
                                }

                                statusSelect.addEventListener("change", toggleInterviewFields);
                                toggleInterviewFields();
                            })();
                        </script>


                    </div>

                </div>

                <a href="applicants.php" class="back">
                    ← Quay lại danh sách ứng viên
                </a>


            </div>

        </div>

    </div>


</body>

</html>
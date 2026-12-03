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
    SELECT id, company_name
    FROM employer_profiles
    WHERE user_id = ?
";

$stmtEmployer = $conn->prepare($sqlEmployer);

$stmtEmployer->execute([
    $user_id
]);

$employer = $stmtEmployer->fetch(PDO::FETCH_ASSOC);


if (!$employer) {

    header("Location: profile.php");

    exit();
}


$employer_id = $employer["id"];

$sqlApplicants = "
    SELECT
        a.id AS application_id,
        a.status AS application_status,

        u.id AS candidate_id,
        u.full_name,
        u.email,

        j.id AS job_id,
        j.title AS job_title

    FROM applications a

    INNER JOIN users u
        ON a.candidate_id = u.id

    INNER JOIN jobs j
        ON a.job_id = j.id

    WHERE j.employer_id = ?

      AND a.status IN (
          'reviewing',
          'interview'
      )

    ORDER BY a.id DESC
";

$stmtApplicants = $conn->prepare($sqlApplicants);

$stmtApplicants->execute([
    $employer_id
]);

$applicants = $stmtApplicants->fetchAll(PDO::FETCH_ASSOC);

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $application_id = $_POST["application_id"] ?? "";
    $interview_date = $_POST["interview_date"] ?? "";
    $location = trim($_POST["location"] ?? "");
    $interview_type = $_POST["interview_type"] ?? "";
    $notes = trim($_POST["notes"] ?? "");

    if (
        empty($application_id) ||
        empty($interview_date) ||
        empty($interview_type)
    ) {

        $error = "Vui lòng nhập đầy đủ thông tin bắt buộc.";

    } else {

        $sqlCheck = "
            SELECT
                a.id,
                a.candidate_id,
                a.job_id,
                a.status,
                j.title AS job_title,
                u.full_name

            FROM applications a

            INNER JOIN jobs j
                ON a.job_id = j.id

            INNER JOIN users u
                ON a.candidate_id = u.id

            WHERE a.id = ?
              AND j.employer_id = ?
        ";

        $stmtCheck = $conn->prepare($sqlCheck);

        $stmtCheck->execute([
            $application_id,
            $employer_id
        ]);

        $application = $stmtCheck->fetch(PDO::FETCH_ASSOC);


        if (!$application) {

            $error = "Không tìm thấy hồ sơ ứng viên.";

        } else {

            $sqlExisting = "
                SELECT id
                FROM interviews
                WHERE application_id = ?
                  AND status IN ('scheduled', 'attended')
            ";

            $stmtExisting = $conn->prepare($sqlExisting);

            $stmtExisting->execute([
                $application_id
            ]);

            $existingInterview = $stmtExisting->fetch(PDO::FETCH_ASSOC);


            if ($existingInterview) {

                $error = "Ứng viên này đã có lịch phỏng vấn.";

            } else {

                $sqlInsert = "
                    INSERT INTO interviews (
                        application_id,
                        interview_date,
                        location,
                        interview_type,
                        notes,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, 'scheduled')
                ";

                $stmtInsert = $conn->prepare($sqlInsert);

                $stmtInsert->execute([
                    $application_id,
                    $interview_date,
                    $location,
                    $interview_type,
                    $notes
                ]);

                $sqlUpdateApplication = "
                    UPDATE applications
                    SET status = 'interview'
                    WHERE id = ?
                ";

                $stmtUpdateApplication =
                    $conn->prepare($sqlUpdateApplication);

                $stmtUpdateApplication->execute([
                    $application_id
                ]);

                $sqlHistory = "
                    INSERT INTO application_status_history (
                        application_id,
                        status,
                        note
                    )
                    VALUES (?, 'interview', ?)
                ";

                $stmtHistory = $conn->prepare($sqlHistory);

                $stmtHistory->execute([
                    $application_id,
                    "Nhà tuyển dụng đã tạo lịch phỏng vấn."
                ]);

                $sqlNotification = "
                    INSERT INTO notifications (
                        user_id,
                        title,
                        message,
                        type,
                        is_read
                    )
                    VALUES (?, ?, ?, 'interview', 0)
                ";

                $stmtNotification =
                    $conn->prepare($sqlNotification);


                $notificationMessage =
                    "Bạn được mời phỏng vấn vị trí '"
                    . $application["job_title"]
                    . "'. Vui lòng kiểm tra lịch phỏng vấn trên hệ thống.";


                $stmtNotification->execute([
                    $application["candidate_id"],
                    "Lịch phỏng vấn mới",
                    $notificationMessage
                ]);


                $message =
                    "Đã tạo lịch phỏng vấn cho ứng viên "
                    . $application["full_name"]
                    . " thành công.";
            }
        }
    }
}

?>

<!DOCTYPE html>

<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tạo lịch phỏng vấn</title>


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


        .container {
            width: 94%;
            max-width: 900px;
            margin: 40px auto;
        }


        .header {
            background: #2563eb;
            color: white;
            padding: 28px 30px;
            border-radius: 12px 12px 0 0;
        }


        .header h1 {
            font-size: 28px;
            margin-bottom: 8px;
        }


        .header p {
            font-size: 16px;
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
            padding: 14px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }


        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 14px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }


        .form-group {
            margin-bottom: 20px;
        }


        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
            color: #374151;
        }


        .required {
            color: red;
        }


        input,
        select,
        textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 15px;
            outline: none;
        }


        input:focus,
        select:focus,
        textarea:focus {
            border-color: #2563eb;
        }


        textarea {
            min-height: 120px;
            resize: vertical;
        }


        button {
            background: #2563eb;
            color: white;
            border: none;
            padding: 13px 24px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
        }


        button:hover {
            background: #1d4ed8;
        }


        .back {
            display: inline-block;
            margin-top: 20px;
            padding: 11px 18px;
            background: #e5e7eb;
            color: #374151;
            text-decoration: none;
            border-radius: 8px;
        }


        .back:hover {
            background: #d1d5db;
        }


        .no-applicant {
            background: #f8fafc;
            padding: 20px;
            border-radius: 8px;
            color: #6b7280;
        }
    </style>

</head>


<body>


    <div class="container">


        <div class="header">

            <h1>
                Tạo lịch phỏng vấn
            </h1>

            <p>
                <?= htmlspecialchars(
                    $employer["company_name"]
                ) ?>
            </p>

        </div>


        <div class="content">


            <?php if ($message): ?>

                <div class="message">

                    <?= htmlspecialchars($message) ?>

                </div>

            <?php endif; ?>


            <?php if ($error): ?>

                <div class="error">

                    <?= htmlspecialchars($error) ?>

                </div>

            <?php endif; ?>


            <?php if (count($applicants) === 0): ?>

                <div class="no-applicant">

                    Hiện chưa có ứng viên phù hợp để tạo lịch
                    phỏng vấn.

                </div>

            <?php else: ?>


                <form method="POST">

                    <div class="form-group">

                        <label>

                            Ứng viên
                            <span class="required">*</span>

                        </label>


                        <select name="application_id" required>

                            <option value="">

                                -- Chọn ứng viên --

                            </option>


                            <?php foreach (
                                $applicants
                                as $applicant
                            ): ?>

                                <option value="<?= $applicant["application_id"] ?>">

                                    <?= htmlspecialchars(
                                        $applicant["full_name"]
                                    ) ?>

                                    -
                                    <?= htmlspecialchars(
                                        $applicant["job_title"]
                                    ) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label>

                            Ngày và giờ phỏng vấn
                            <span class="required">*</span>

                        </label>


                        <input type="datetime-local" name="interview_date" required>

                    </div>

                    <div class="form-group">

                        <label>

                            Hình thức phỏng vấn
                            <span class="required">*</span>

                        </label>


                        <select name="interview_type" required>

                            <option value="">

                                -- Chọn hình thức --

                            </option>


                            <option value="offline">

                                Trực tiếp

                            </option>


                            <option value="online">

                                Trực tuyến

                            </option>

                        </select>

                    </div>

                    <div class="form-group">

                        <label>

                            Địa điểm / Link phỏng vấn

                        </label>


                        <input type="text" name="location" placeholder="Ví dụ: Văn phòng công ty hoặc link Google Meet">

                    </div>

                    <div class="form-group">

                        <label>

                            Ghi chú

                        </label>


                        <textarea name="notes" placeholder="Nhập nội dung cần lưu ý cho buổi phỏng vấn..."></textarea>

                    </div>


                    <button type="submit">

                        Tạo lịch phỏng vấn

                    </button>


                </form>


            <?php endif; ?>


            <a href="applicants.php" class="back">

                ← Quay lại danh sách ứng viên

            </a>


        </div>

    </div>


</body>

</html>
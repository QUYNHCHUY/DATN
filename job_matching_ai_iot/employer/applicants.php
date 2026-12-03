<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "employer") {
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
$stmtEmployer->execute([$user_id]);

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
        a.cover_letter,
        a.cv_file,

        j.id AS job_id,
        j.title AS job_title,

        u.id AS candidate_user_id,
        u.full_name,
        u.email,
        u.phone,

        cp.desired_position,
        cp.desired_salary,
        cp.desired_industry,
        cp.desired_location,
        cp.education,
        cp.experience,
        cp.cv_file AS profile_cv

    FROM applications a

    INNER JOIN jobs j
        ON a.job_id = j.id

    INNER JOIN users u
        ON a.candidate_id = u.id

    LEFT JOIN candidate_profiles cp
        ON u.id = cp.user_id

    WHERE j.employer_id = ?

    ORDER BY a.id DESC
";

$stmtApplicants = $conn->prepare($sqlApplicants);
$stmtApplicants->execute([$employer_id]);

$applicants = $stmtApplicants->fetchAll(PDO::FETCH_ASSOC);

function getApplicationStatusText($status)
{
    switch ($status) {

        case "pending":
            return "Chờ xem xét";

        case "reviewing":
            return "Đang xem xét";

        case "interview":
            return "Phỏng vấn";

        case "accepted":
            return "Đã nhận";

        case "rejected":
            return "Từ chối";

        default:
            return $status;
    }
}


function getApplicationStatusClass($status)
{
    switch ($status) {

        case "pending":
            return "status-pending";

        case "reviewing":
            return "status-reviewing";

        case "interview":
            return "status-interview";

        case "accepted":
            return "status-accepted";

        case "rejected":
            return "status-rejected";

        default:
            return "";
    }
}

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Ứng viên</title>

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
            max-width: 1200px;
            margin: 35px auto;
        }

        .header {
            background: #2563eb;
            color: white;
            padding: 25px 30px;
            border-radius: 12px 12px 0 0;
        }

        .header h1 {
            font-size: 26px;
            margin-bottom: 8px;
        }

        .header p {
            font-size: 14px;
        }

        .content {
            background: white;
            padding: 25px;
            border-radius: 0 0 12px 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .top-bar h2 {
            font-size: 21px;
        }

        .count {
            color: #6b7280;
        }

        .empty {
            text-align: center;
            padding: 60px 20px;
            border: 1px dashed #d1d5db;
            border-radius: 10px;
            color: #6b7280;
        }

        .empty h3 {
            margin-bottom: 10px;
            color: #374151;
        }

        .applicant-card {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 22px;
            margin-bottom: 18px;
        }

        .applicant-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.07);
        }

        .applicant-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 18px;
        }

        .candidate-name {
            font-size: 20px;
            font-weight: bold;
            color: #1f2937;
            margin-bottom: 7px;
        }

        .job-title {
            color: #2563eb;
            font-size: 14px;
        }

        .status {
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            white-space: nowrap;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-reviewing {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-interview {
            background: #ede9fe;
            color: #6d28d9;
        }

        .status-accepted {
            background: #dcfce7;
            color: #166534;
        }

        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 18px;
        }

        .info-item {
            background: #f8fafc;
            padding: 12px;
            border-radius: 7px;
        }

        .info-label {
            color: #6b7280;
            font-size: 12px;
            margin-bottom: 5px;
        }

        .info-value {
            color: #374151;
            font-size: 14px;
        }

        .cover-letter {
            background: #f9fafb;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .cover-letter-title {
            font-weight: bold;
            margin-bottom: 8px;
        }

        .cover-letter-content {
            color: #4b5563;
            line-height: 1.6;
            white-space: pre-line;
        }

        .card-footer {
            border-top: 1px solid #e5e7eb;
            padding-top: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .applied-date {
            color: #6b7280;
            font-size: 13px;
        }

        .btn {
            display: inline-block;
            padding: 10px 18px;
            border-radius: 7px;
            text-decoration: none;
            font-size: 14px;
            border: none;
            cursor: pointer;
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
            margin-top: 20px;
        }

        @media (max-width: 800px) {

            .info-grid {
                grid-template-columns: 1fr;
            }

            .applicant-header {
                flex-direction: column;
            }

            .card-footer {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }

        }
    </style>

</head>

<body>

    <div class="container">

        <div class="header">

            <h1>
                Quản lý ứng viên
            </h1>

            <p>
                Công ty:
                <strong>
                    <?= htmlspecialchars($employer["company_name"]) ?>
                </strong>
            </p>

        </div>


        <div class="content">

            <div class="top-bar">

                <h2>
                    Danh sách ứng viên
                </h2>

                <div class="count">

                    <?= count($applicants) ?> ứng viên

                </div>

            </div>


            <?php if (count($applicants) === 0): ?>

                <div class="empty">

                    <h3>
                        Chưa có ứng viên
                    </h3>

                    <p>
                        Hiện tại chưa có ứng viên nào ứng tuyển vào các vị trí của công ty.
                    </p>

                </div>

            <?php else: ?>


                <?php foreach ($applicants as $applicant): ?>

                    <div class="applicant-card">

                        <div class="applicant-header">

                            <div>

                                <div class="candidate-name">

                                    <?= htmlspecialchars(
                                        $applicant["full_name"]
                                    ) ?>

                                </div>

                                <div class="job-title">

                                    Ứng tuyển:

                                    <?= htmlspecialchars(
                                        $applicant["job_title"]
                                    ) ?>

                                </div>

                            </div>


                            <span class="status <?= getApplicationStatusClass(
                                $applicant["application_status"]
                            ) ?>">

                                <?= getApplicationStatusText(
                                    $applicant["application_status"]
                                ) ?>

                            </span>

                        </div>

                        <div class="info-grid">

                            <div class="info-item">

                                <div class="info-label">
                                    Email
                                </div>

                                <div class="info-value">

                                    <?= htmlspecialchars(
                                        $applicant["email"]
                                    ) ?>

                                </div>

                            </div>


                            <div class="info-item">

                                <div class="info-label">
                                    Số điện thoại
                                </div>

                                <div class="info-value">

                                    <?= htmlspecialchars(
                                        $applicant["phone"]
                                        ?: "Chưa cập nhật"
                                    ) ?>

                                </div>

                            </div>


                            <div class="info-item">

                                <div class="info-label">
                                    Vị trí mong muốn
                                </div>

                                <div class="info-value">

                                    <?= htmlspecialchars(
                                        $applicant["desired_position"]
                                        ?: "Chưa cập nhật"
                                    ) ?>

                                </div>

                            </div>


                            <div class="info-item">

                                <div class="info-label">
                                    Học vấn
                                </div>

                                <div class="info-value">

                                    <?= htmlspecialchars(
                                        $applicant["education"]
                                        ?: "Chưa cập nhật"
                                    ) ?>

                                </div>

                            </div>


                            <div class="info-item">

                                <div class="info-label">
                                    Kinh nghiệm
                                </div>

                                <div class="info-value">

                                    <?= htmlspecialchars(
                                        $applicant["experience"]
                                        ?: "Chưa cập nhật"
                                    ) ?>

                                </div>

                            </div>


                            <div class="info-item">

                                <div class="info-label">
                                    Khu vực mong muốn
                                </div>

                                <div class="info-value">

                                    <?= htmlspecialchars(
                                        $applicant["desired_location"]
                                        ?: "Chưa cập nhật"
                                    ) ?>

                                </div>

                            </div>

                        </div>

                        <?php if (!empty($applicant["cover_letter"])): ?>

                            <div class="cover-letter">

                                <div class="cover-letter-title">

                                    Thư giới thiệu

                                </div>

                                <div class="cover-letter-content">

                                    <?= htmlspecialchars(
                                        $applicant["cover_letter"]
                                    ) ?>

                                </div>

                            </div>

                        <?php endif; ?>

                        <div class="card-footer">

                            <div class="applied-date">

                                Mã đơn ứng tuyển:

                                <?= htmlspecialchars(
                                    $applicant["application_id"]
                                ) ?>
                            </div>


                            <a href="applicant_detail.php?id=<?= $applicant["application_id"] ?>" class="btn btn-primary">
                                Xem hồ sơ
                            </a>

                        </div>

                    </div>

                <?php endforeach; ?>


            <?php endif; ?>


            <a href="dashboard.php" class="btn btn-secondary">
                ← Quay lại Dashboard
            </a>

        </div>

    </div>

</body>

</html>
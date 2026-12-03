<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "employer") {
    header("Location: ../login.php");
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

$sqlJobs = "
    SELECT
        j.id,
        j.title,
        j.description,
        j.location,
        j.salary_min,
        j.salary_max,
        j.employment_type,
        j.experience_required,
        j.deadline,
        j.status,
        j.created_at,
        c.category_name,

        (
            SELECT COUNT(*)
            FROM applications a
            WHERE a.job_id = j.id
        ) AS application_count

    FROM jobs j

    LEFT JOIN job_categories c
        ON j.category_id = c.id

    WHERE j.employer_id = ?

    ORDER BY j.created_at DESC
";

$stmtJobs = $conn->prepare($sqlJobs);
$stmtJobs->execute([$employer_id]);
$jobs = $stmtJobs->fetchAll(PDO::FETCH_ASSOC);

function getEmploymentType($type)
{
    switch ($type) {
        case "full_time":
            return "Toàn thời gian";

        case "part_time":
            return "Bán thời gian";

        case "internship":
            return "Thực tập";

        case "freelance":
            return "Freelance";

        default:
            return $type;
    }
}

function getStatusText($status)
{
    switch ($status) {
        case "draft":
            return "Bản nháp";

        case "published":
            return "Đang tuyển";

        case "closed":
            return "Đã đóng";

        default:
            return $status;
    }
}

function getStatusClass($status)
{
    switch ($status) {
        case "draft":
            return "status-draft";

        case "published":
            return "status-published";

        case "closed":
            return "status-closed";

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

    <title>Quản lý tin tuyển dụng</title>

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
            gap: 15px;
        }

        .top-bar h2 {
            font-size: 21px;
        }

        .btn {
            display: inline-block;
            padding: 11px 18px;
            border-radius: 7px;
            text-decoration: none;
            border: none;
            cursor: pointer;
            font-size: 14px;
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

        .job-card {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 22px;
            margin-bottom: 18px;
            background: white;
        }

        .job-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .job-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 15px;
        }

        .job-title {
            font-size: 20px;
            font-weight: bold;
            color: #1f2937;
            margin-bottom: 7px;
        }

        .category {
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

        .status-published {
            background: #dcfce7;
            color: #166534;
        }

        .status-draft {
            background: #fef3c7;
            color: #92400e;
        }

        .status-closed {
            background: #fee2e2;
            color: #991b1b;
        }

        .job-info {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin: 15px 0;
        }

        .info-item {
            background: #f9fafb;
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
            font-weight: 500;
        }

        .job-footer {
            border-top: 1px solid #e5e7eb;
            padding-top: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .applications {
            color: #2563eb;
            font-weight: bold;
            font-size: 14px;
        }

        .created-date {
            color: #6b7280;
            font-size: 13px;
        }

        @media (max-width: 800px) {

            .job-info {
                grid-template-columns: 1fr;
            }

            .job-header {
                flex-direction: column;
            }

            .top-bar {
                flex-direction: column;
                align-items: flex-start;
            }

            .job-footer {
                flex-direction: column;
                align-items: flex-start;
            }

        }
    </style>

</head>

<body>

    <div class="container">

        <div class="header">

            <h1>
                Quản lý tin tuyển dụng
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
                    Danh sách tin tuyển dụng
                </h2>

                <a href="create_job.php" class="btn btn-primary">
                    + Đăng tin mới
                </a>

            </div>


            <?php if (count($jobs) === 0): ?>

                <div class="empty">

                    <h3>
                        Chưa có tin tuyển dụng
                    </h3>

                    <p>
                        Bạn chưa đăng tin tuyển dụng nào.
                    </p>

                    <br>

                    <a href="create_job.php" class="btn btn-primary">
                        Đăng tin tuyển dụng
                    </a>

                </div>

            <?php else: ?>


                <?php foreach ($jobs as $job): ?>

                    <div class="job-card">

                        <div class="job-header">

                            <div>

                                <div class="job-title">

                                    <?= htmlspecialchars($job["title"]) ?>

                                </div>

                                <div class="category">

                                    <?= htmlspecialchars($job["category_name"] ?? "Chưa phân loại") ?>

                                </div>

                            </div>


                            <span class="status <?= getStatusClass($job["status"]) ?>">

                                <?= getStatusText($job["status"]) ?>

                            </span>

                        </div>

                        <div class="job-info">

                            <div class="info-item">

                                <div class="info-label">
                                    Địa điểm
                                </div>

                                <div class="info-value">
                                    <?= htmlspecialchars($job["location"]) ?>
                                </div>

                            </div>


                            <div class="info-item">

                                <div class="info-label">
                                    Mức lương
                                </div>

                                <div class="info-value">

                                    <?php if ($job["salary_min"] !== null && $job["salary_max"] !== null): ?>

                                        <?= number_format($job["salary_min"], 0, ",", ".") ?>
                                        -
                                        <?= number_format($job["salary_max"], 0, ",", ".") ?>
                                        VNĐ

                                    <?php elseif ($job["salary_min"] !== null): ?>

                                        Từ
                                        <?= number_format($job["salary_min"], 0, ",", ".") ?>
                                        VNĐ

                                    <?php elseif ($job["salary_max"] !== null): ?>

                                        Đến
                                        <?= number_format($job["salary_max"], 0, ",", ".") ?>
                                        VNĐ

                                    <?php else: ?>

                                        Thỏa thuận

                                    <?php endif; ?>

                                </div>

                            </div>


                            <div class="info-item">

                                <div class="info-label">
                                    Hình thức
                                </div>

                                <div class="info-value">

                                    <?= getEmploymentType($job["employment_type"]) ?>

                                </div>

                            </div>


                            <div class="info-item">

                                <div class="info-label">
                                    Kinh nghiệm
                                </div>

                                <div class="info-value">

                                    <?= htmlspecialchars($job["experience_required"] ?: "Không yêu cầu") ?>

                                </div>

                            </div>


                            <div class="info-item">

                                <div class="info-label">
                                    Hạn nộp hồ sơ
                                </div>

                                <div class="info-value">

                                    <?= date("d/m/Y", strtotime($job["deadline"])) ?>

                                </div>

                            </div>


                            <div class="info-item">

                                <div class="info-label">
                                    Mã tin
                                </div>

                                <div class="info-value">

                                    #<?= $job["id"] ?>

                                </div>

                            </div>

                        </div>

                        <div class="job-footer">

                            <div class="applications">

                                <?= $job["application_count"] ?>

                                ứng viên

                            </div>


                            <div class="created-date">

                                Đăng ngày:

                                <?= date("d/m/Y H:i", strtotime($job["created_at"])) ?>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>


            <?php endif; ?>


            <br>

            <a href="dashboard.php" class="btn btn-secondary">
                ← Quay lại Dashboard
            </a>

        </div>

    </div>

</body>

</html>
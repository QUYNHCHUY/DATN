<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "candidate") {
    header("Location: ../auth/login.php");
    exit;
}

$perPage = 10;

$currentPage = filter_input(
    INPUT_GET,
    "page",
    FILTER_VALIDATE_INT
);

$currentPage = ($currentPage !== false && $currentPage !== null)
    ? max(1, $currentPage)
    : 1;

$countSql = "
    SELECT COUNT(*)
    FROM jobs j
    INNER JOIN employer_profiles e ON j.employer_id = e.id
    WHERE j.status = 'published'
      AND (j.deadline IS NULL OR j.deadline >= CAST(GETDATE() AS DATE))
";

$countStmt = $conn->prepare($countSql);
$countStmt->execute();

$totalJobs = (int) $countStmt->fetchColumn();

$totalPages = (int) ceil($totalJobs / $perPage);

$totalPages = max(1, $totalPages);
$currentPage = min($currentPage, $totalPages);

$offset = ($currentPage - 1) * $perPage;

$sql = "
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
        j.created_at,
        c.category_name,
        e.company_name
    FROM jobs j
    LEFT JOIN job_categories c ON j.category_id = c.id
    INNER JOIN employer_profiles e ON j.employer_id = e.id
    WHERE j.status = 'published'
      AND (j.deadline IS NULL OR j.deadline >= CAST(GETDATE() AS DATE))
    ORDER BY j.created_at DESC, j.id DESC
    OFFSET :offset ROWS
    FETCH NEXT :limit ROWS ONLY
";

$stmt = $conn->prepare($sql);
$stmt->bindValue(":limit", $perPage, PDO::PARAM_INT);
$stmt->bindValue(":offset", $offset, PDO::PARAM_INT);
$stmt->execute();

$jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
            return $type ?: "Chưa cập nhật";
    }
}

function e($value)
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

function formatSalary($min, $max)
{
    if ($min !== null && $max !== null) {
        return number_format((float) $min, 0, ",", ".") . " - "
            . number_format((float) $max, 0, ",", ".") . " VNĐ";
    }

    if ($min !== null) {
        return "Từ " . number_format((float) $min, 0, ",", ".") . " VNĐ";
    }

    if ($max !== null) {
        return "Đến " . number_format((float) $max, 0, ",", ".") . " VNĐ";
    }

    return "Thỏa thuận";
}

function shortDescription($description, $length = 250)
{
    $description = (string) ($description ?? "");

    if (function_exists("mb_strlen") && function_exists("mb_substr")) {
        if (mb_strlen($description, "UTF-8") > $length) {
            return mb_substr($description, 0, $length, "UTF-8") . "...";
        }

        return $description;
    }

    if (strlen($description) > $length) {
        return substr($description, 0, $length) . "...";
    }

    return $description;
}

function formatDate($date)
{
    if (empty($date)) {
        return "Chưa cập nhật";
    }

    $timestamp = strtotime($date);

    if ($timestamp === false) {
        return "Chưa cập nhật";
    }

    return date("d/m/Y", $timestamp);
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tìm việc làm</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            color: #333;
        }

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 240px;
            height: 100vh;
            background: #1565c0;
            color: white;
            padding: 25px 15px;
            overflow-y: auto;
            z-index: 1000;
        }

        .logo {
            text-align: center;
            font-size: 21px;
            font-weight: bold;
            margin-bottom: 35px;
        }

        .menu {
            list-style: none;
        }

        .menu li {
            margin-bottom: 8px;
        }

        .menu a {
            display: block;
            padding: 13px 15px;
            color: white;
            text-decoration: none;
            border-radius: 7px;
            font-size: 15px;
        }

        .menu a:hover {
            background: rgba(255, 255, 255, 0.15);
        }

        .menu a.active {
            background: rgba(255, 255, 255, 0.2);
        }

        .main {
            margin-left: 240px;
            padding: 30px;
            min-height: 100vh;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            background: #2563eb;
            color: white;
            padding: 28px 30px;
            border-radius: 12px 12px 0 0;
        }

        .header h1 {
            font-size: 26px;
            margin-bottom: 8px;
        }

        .header p {
            font-size: 14px;
            line-height: 1.6;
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
            gap: 12px;
            margin-bottom: 25px;
        }

        .top-bar h2 {
            font-size: 21px;
        }

        .job-count {
            color: #6b7280;
            font-size: 14px;
            white-space: nowrap;
        }

        .job-card {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 22px;
            margin-bottom: 18px;
            background: white;
            transition: box-shadow 0.2s;
        }

        .job-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .job-title {
            font-size: 20px;
            font-weight: bold;
            color: #1f2937;
            margin-bottom: 8px;
            overflow-wrap: anywhere;
        }

        .company {
            font-size: 15px;
            color: #2563eb;
            font-weight: 500;
            margin-bottom: 15px;
        }

        .category {
            display: inline-block;
            background: #eff6ff;
            color: #2563eb;
            padding: 6px 10px;
            border-radius: 5px;
            font-size: 13px;
            margin-bottom: 15px;
        }

        .job-info {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 15px;
        }

        .info-item {
            background: #f9fafb;
            padding: 12px;
            border-radius: 7px;
            min-width: 0;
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
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .description {
            color: #4b5563;
            font-size: 14px;
            line-height: 1.7;
            margin: 15px 0;
            white-space: pre-line;
            overflow-wrap: anywhere;
        }

        .job-footer {
            border-top: 1px solid #e5e7eb;
            padding-top: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .deadline {
            color: #dc2626;
            font-size: 13px;
        }

        .btn {
            display: inline-block;
            padding: 10px 18px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 7px;
            font-size: 14px;
            text-align: center;
            white-space: nowrap;
        }

        .btn:hover {
            background: #1d4ed8;
        }

        .btn-back {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 18px;
            background: #e5e7eb;
            color: #374151;
            text-decoration: none;
            border-radius: 7px;
            font-size: 14px;
        }

        .btn-back:hover {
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

        .empty p {
            line-height: 1.6;
        }

        @media (max-width: 1000px) {
            .main {
                margin-left: 240px;
                padding: 20px;
            }

            .job-info {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 700px) {
            .sidebar {
                width: 240px;
            }

            .main {
                margin-left: 240px;
                padding: 12px;
            }

            .job-info {
                grid-template-columns: 1fr;
            }

            .job-footer {
                flex-direction: column;
                align-items: flex-start;
            }

            .top-bar {
                align-items: flex-start;
                flex-direction: column;
            }

            .header {
                padding: 22px;
            }

            .content {
                padding: 18px;
            }

            .job-card {
                padding: 16px;
            }
        }

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin: 28px 0 10px;
        }

        .pagination a,
        .pagination span {
            min-width: 40px;
            padding: 10px 13px;
            border: 1px solid #d1d5db;
            border-radius: 7px;
            text-align: center;
            text-decoration: none;
            font-size: 14px;
            color: #374151;
            background: white;
        }

        .pagination a:hover {
            background: #eff6ff;
            border-color: #2563eb;
            color: #2563eb;
        }

        .pagination .current {
            color: white;
            background: #2563eb;
            border-color: #2563eb;
            font-weight: bold;
        }

        .pagination .disabled {
            color: #9ca3af;
            background: #f3f4f6;
        }
    </style>
</head>

<body>

    <?php require_once __DIR__ . "/sidebar.php"; ?>

    <div class="main">
        <div class="container">

            <div class="header">
                <h1>Tìm việc làm</h1>
                <p>Tìm kiếm công việc phù hợp với nhu cầu của bạn</p>
            </div>

            <div class="content">

                <div class="top-bar">
                    <h2>Việc làm đang tuyển</h2>

                    <div class="job-count">
                        <?php if ($totalJobs > 0): ?>
                            Hiển thị <?= $offset + 1 ?>–<?= $offset + count($jobs) ?>
                            trong tổng số <?= $totalJobs ?> việc làm
                        <?php else: ?>
                            0 việc làm
                        <?php endif; ?>
                    </div>

                </div>

                <?php if (count($jobs) === 0): ?>

                    <div class="empty">
                        <h3>Chưa có việc làm phù hợp</h3>
                        <p>Hiện tại chưa có tin tuyển dụng đang mở.</p>
                    </div>

                <?php else: ?>

                    <?php foreach ($jobs as $job): ?>

                        <div class="job-card">

                            <div class="job-title">
                                <?= e($job["title"]) ?>
                            </div>

                            <div class="company">
                                <?= e($job["company_name"]) ?>
                            </div>

                            <div class="category">
                                <?= e($job["category_name"] ?? "Chưa phân loại") ?>
                            </div>

                            <div class="job-info">

                                <div class="info-item">
                                    <div class="info-label">Địa điểm</div>
                                    <div class="info-value">
                                        <?= e($job["location"] ?: "Chưa cập nhật") ?>
                                    </div>
                                </div>

                                <div class="info-item">
                                    <div class="info-label">Mức lương</div>
                                    <div class="info-value">
                                        <?= e(formatSalary($job["salary_min"], $job["salary_max"])) ?>
                                    </div>
                                </div>

                                <div class="info-item">
                                    <div class="info-label">Hình thức</div>
                                    <div class="info-value">
                                        <?= e(getEmploymentType($job["employment_type"])) ?>
                                    </div>
                                </div>

                                <div class="info-item">
                                    <div class="info-label">Kinh nghiệm</div>
                                    <div class="info-value">
                                        <?= e($job["experience_required"] ?: "Không yêu cầu") ?>
                                    </div>
                                </div>

                                <div class="info-item">
                                    <div class="info-label">Hạn nộp</div>
                                    <div class="info-value">
                                        <?= e(formatDate($job["deadline"])) ?>
                                    </div>
                                </div>

                                <div class="info-item">
                                    <div class="info-label">Ngày đăng</div>
                                    <div class="info-value">
                                        <?= e(formatDate($job["created_at"])) ?>
                                    </div>
                                </div>

                            </div>

                            <div class="description">
                                <?= e(shortDescription($job["description"])) ?>
                            </div>

                            <div class="job-footer">
                                <div class="deadline">
                                    Hạn nộp:
                                    <?= e(formatDate($job["deadline"])) ?>
                                </div>

                                <a href="job_detail.php?id=<?= (int) $job["id"] ?>" class="btn">
                                    Xem chi tiết
                                </a>
                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

                <?php if ($totalPages > 1): ?>
                    <nav class="pagination" aria-label="Phân trang việc làm">

                        <?php if ($currentPage > 1): ?>
                            <a href="?page=<?= $currentPage - 1 ?>">« Trước</a>
                        <?php else: ?>
                            <span class="disabled">« Trước</span>
                        <?php endif; ?>

                        <?php
                        $startPage = max(1, $currentPage - 2);
                        $endPage = min($totalPages, $currentPage + 2);

                        if ($currentPage <= 3) {
                            $endPage = min($totalPages, 5);
                        }

                        if ($currentPage >= $totalPages - 2) {
                            $startPage = max(1, $totalPages - 4);
                        }
                        ?>

                        <?php if ($startPage > 1): ?>
                            <a href="?page=1">1</a>
                            <?php if ($startPage > 2): ?>
                                <span>...</span>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                            <?php if ($i === $currentPage): ?>
                                <span class="current" aria-current="page">
                                    <?= $i ?>
                                </span>
                            <?php else: ?>
                                <a href="?page=<?= $i ?>">
                                    <?= $i ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($endPage < $totalPages): ?>
                            <?php if ($endPage < $totalPages - 1): ?>
                                <span>...</span>
                            <?php endif; ?>
                            <a href="?page=<?= $totalPages ?>">
                                <?= $totalPages ?>
                            </a>
                        <?php endif; ?>

                        <?php if ($currentPage < $totalPages): ?>
                            <a href="?page=<?= $currentPage + 1 ?>">Tiếp »</a>
                        <?php else: ?>
                            <span class="disabled">Tiếp »</span>
                        <?php endif; ?>

                    </nav>
                <?php endif; ?>

                <a href="dashboard.php" class="btn-back">
                    ← Quay lại Tổng quan
                </a>

            </div>
        </div>
    </div>

</body>

</html>
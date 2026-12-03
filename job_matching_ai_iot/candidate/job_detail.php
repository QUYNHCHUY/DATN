<?php
session_start();
require_once "../config/database.php";

// Kiểm tra đăng nhập
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "candidate"
) {
    header("Location: ../auth/login.php");
    exit();
}

// Kiểm tra ID công việc
if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: jobs.php");
    exit();
}

$job_id = (int) $_GET["id"];
$user_id = (int) $_SESSION["user_id"];

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$interviewMessage = $_SESSION["interview_message"] ?? "";
unset($_SESSION["interview_message"]);

$stmtProfile = $conn->prepare("
    SELECT id
    FROM candidate_profiles
    WHERE user_id = ?
");
$stmtProfile->execute([$user_id]);
$candidate = $stmtProfile->fetch(PDO::FETCH_ASSOC);

$sql = "
    SELECT
        j.id,
        j.title,
        j.description,
        j.requirements,
        j.benefits,
        j.location,
        j.salary_min,
        j.salary_max,
        j.employment_type,
        j.experience_required,
        j.deadline,
        j.created_at,
        c.category_name,
        e.company_name,
        e.company_address,
        e.city,
        e.company_phone,
        e.company_email,
        e.website,
        e.company_description
    FROM jobs j
    LEFT JOIN job_categories c ON j.category_id = c.id
    INNER JOIN employer_profiles e ON j.employer_id = e.id
    WHERE j.id = ?
      AND j.status = 'published'
";

$stmt = $conn->prepare($sql);
$stmt->execute([$job_id]);
$job = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$job) {
    header("Location: jobs.php");
    exit();
}

$application = false;
$interview = false;

if ($candidate) {
    $stmtApplication = $conn->prepare("
        SELECT id, status, interview_response
        FROM applications
        WHERE candidate_id = ?
          AND job_id = ?
    ");

    $stmtApplication->execute([
        (int) $candidate["id"],
        $job_id
    ]);

    $application = $stmtApplication->fetch(PDO::FETCH_ASSOC);

    if ($application && $application["status"] === "interview") {
        $stmtInterview = $conn->prepare("
            SELECT
                interview_date,
                location,
                interview_type,
                notes,
                status
            FROM interviews
            WHERE application_id = ?
        ");

        $stmtInterview->execute([
            (int) $application["id"]
        ]);

        $interview = $stmtInterview->fetch(PDO::FETCH_ASSOC);
    }
}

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

// Bảo vệ dữ liệu khi hiển thị HTML
function e($value)
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

// Định dạng mức lương
function formatSalary($min, $max)
{
    $minExists = $min !== null && $min !== "";
    $maxExists = $max !== null && $max !== "";

    if ($minExists && $maxExists) {
        return number_format((float) $min, 0, ",", ".")
            . " - "
            . number_format((float) $max, 0, ",", ".")
            . " VNĐ";
    }

    if ($minExists) {
        return "Từ "
            . number_format((float) $min, 0, ",", ".")
            . " VNĐ";
    }

    if ($maxExists) {
        return "Đến "
            . number_format((float) $max, 0, ",", ".")
            . " VNĐ";
    }

    return "Thỏa thuận";
}

// Định dạng ngày tháng
function formatDate($date)
{
    if (empty($date)) {
        return "Chưa cập nhật";
    }

    $timestamp = strtotime($date);

    return $timestamp
        ? date("d/m/Y", $timestamp)
        : "Chưa cập nhật";
}

// Kiểm tra đường dẫn họp trực tuyến
function isSafeMeetingUrl($url)
{
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }

    $scheme = strtolower(
        (string) parse_url($url, PHP_URL_SCHEME)
    );

    return in_array($scheme, ["http", "https"], true);
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($job["title"]) ?> - Chi tiết việc làm</title>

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
            width: 100%;
            min-height: 100vh;
            padding: 35px 24px;
        }

        .container {
            width: 100%;
            max-width: 1100px;
            margin: 0 auto;
        }

        .top-actions {
            margin-bottom: 20px;
        }

        .bottom-actions {
            margin-top: 24px;
        }

        .btn-back {
            display: inline-block;
            padding: 11px 18px;
            background: #e5e7eb;
            color: #374151;
            text-decoration: none;
            border-radius: 7px;
        }

        .btn-back:hover {
            background: #d1d5db;
        }

        .header {
            background: #2563eb;
            color: white;
            padding: 30px;
            border-radius: 12px 12px 0 0;
            overflow-wrap: anywhere;
        }

        .header h1 {
            font-size: 28px;
            line-height: 1.4;
            margin-bottom: 12px;
        }

        .company {
            font-size: 17px;
            margin-bottom: 12px;
        }

        .category {
            display: inline-block;
            background: rgba(255, 255, 255, 0.18);
            padding: 7px 12px;
            border-radius: 6px;
            font-size: 14px;
        }

        .content {
            background: white;
            padding: 30px;
            border-radius: 0 0 12px 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .job-info {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .info-item {
            background: #f8fafc;
            padding: 16px;
            border-radius: 8px;
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .info-label {
            color: #6b7280;
            font-size: 13px;
            margin-bottom: 7px;
        }

        .info-value {
            color: #1f2937;
            font-weight: 500;
            line-height: 1.6;
        }

        .section {
            margin-bottom: 30px;
        }

        .section h2 {
            font-size: 21px;
            color: #1f2937;
            margin-bottom: 14px;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 9px;
        }

        .section-content {
            color: #4b5563;
            line-height: 1.8;
            white-space: pre-line;
            overflow-wrap: anywhere;
        }

        .company-box {
            background: #f8fafc;
            border-radius: 8px;
            padding: 22px;
            overflow-wrap: anywhere;
        }

        .company-box p {
            margin-bottom: 12px;
            line-height: 1.7;
        }

        .company-box p:last-child {
            margin-bottom: 0;
        }

        .company-box a,
        .interview-box a {
            color: #2563eb;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .apply-box {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 10px;
            padding: 28px;
            text-align: center;
            margin-top: 30px;
        }

        .apply-box h2 {
            color: #1d4ed8;
            margin-bottom: 12px;
            font-size: 22px;
        }

        .apply-box>p {
            color: #4b5563;
            margin-bottom: 18px;
            line-height: 1.7;
        }

        .btn {
            display: inline-block;
            padding: 12px 24px;
            border-radius: 7px;
            text-decoration: none;
            font-size: 15px;
            border: none;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-primary {
            background: #2563eb;
            color: white;
        }

        .btn-primary:hover {
            background: #1d4ed8;
        }

        .status {
            display: inline-block;
            padding: 9px 15px;
            background: #dcfce7;
            color: #166534;
            border-radius: 20px;
            font-weight: bold;
            line-height: 1.5;
        }

        .status-declined {
            background: #fee2e2;
            color: #991b1b;
        }

        .interview-box {
            margin-top: 24px;
            padding: 20px;
            background: #fff;
            border: 1px solid #bfdbfe;
            border-radius: 10px;
            text-align: left;
            overflow-wrap: anywhere;
        }

        .interview-box h3 {
            color: #1d4ed8;
            margin-bottom: 14px;
            font-size: 19px;
        }

        .interview-box p {
            margin-bottom: 10px;
            line-height: 1.7;
            overflow-wrap: anywhere;
        }

        .interview-response-actions {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 18px;
        }

        .btn-decline {
            background: #dc2626;
            color: white;
        }

        .btn-decline:hover {
            background: #b91c1c;
        }

        .message {
            margin: 18px 0;
            padding: 12px 15px;
            border-radius: 7px;
            background: #fef3c7;
            color: #92400e;
            overflow-wrap: anywhere;
        }

        @media (max-width: 900px) {
            .main {
                padding: 24px 18px;
            }

            .job-info {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .header,
            .content {
                padding: 25px;
            }
        }

        @media (max-width: 600px) {
            .main {
                padding: 15px 12px;
            }

            .job-info {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .header {
                padding: 21px;
            }

            .header h1 {
                font-size: 23px;
            }

            .company {
                font-size: 15px;
            }

            .content {
                padding: 20px;
            }

            .section h2 {
                font-size: 19px;
            }

            .apply-box {
                padding: 20px 15px;
            }

            .interview-box {
                padding: 16px;
            }

            .interview-response-actions {
                flex-direction: column;
            }

            .interview-response-actions .btn {
                width: 100%;
            }
        }
    </style>
</head>

<body>

    <main class="main">
        <div class="container">

            <div class="top-actions">
                <a href="jobs.php" class="btn-back">
                    ← Quay lại danh sách việc làm
                </a>
            </div>

            <header class="header">
                <h1><?= e($job["title"]) ?></h1>

                <div class="company">
                    <?= e($job["company_name"]) ?>
                </div>

                <div class="category">
                    <?= e($job["category_name"] ?? "Chưa phân loại") ?>
                </div>
            </header>

            <div class="content">

                <!-- Thông tin tổng quan -->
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
                        <div class="info-label">Hạn nộp hồ sơ</div>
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

                <!-- Mô tả công việc -->
                <section class="section">
                    <h2>Mô tả công việc</h2>
                    <div class="section-content">
                        <?= e($job["description"] ?: "Chưa cập nhật") ?>
                    </div>
                </section>

                <!-- Yêu cầu công việc -->
                <section class="section">
                    <h2>Yêu cầu công việc</h2>
                    <div class="section-content">
                        <?= e($job["requirements"] ?: "Chưa cập nhật") ?>
                    </div>
                </section>

                <!-- Quyền lợi -->
                <section class="section">
                    <h2>Quyền lợi</h2>
                    <div class="section-content">
                        <?= e($job["benefits"] ?: "Chưa cập nhật") ?>
                    </div>
                </section>

                <!-- Thông tin nhà tuyển dụng -->
                <section class="section">
                    <h2>Thông tin nhà tuyển dụng</h2>

                    <div class="company-box">

                        <p>
                            <strong>Công ty:</strong>
                            <?= e($job["company_name"]) ?>
                        </p>

                        <p>
                            <strong>Địa chỉ:</strong>
                            <?= e($job["company_address"] ?: "Chưa cập nhật") ?>
                        </p>

                        <p>
                            <strong>Thành phố:</strong>
                            <?= e($job["city"] ?: "Chưa cập nhật") ?>
                        </p>

                        <p>
                            <strong>Điện thoại:</strong>
                            <?= e($job["company_phone"] ?: "Chưa cập nhật") ?>
                        </p>

                        <p>
                            <strong>Email:</strong>

                            <?php if (!empty($job["company_email"])): ?>
                                <a href="mailto:<?= e($job["company_email"]) ?>">
                                    <?= e($job["company_email"]) ?>
                                </a>
                            <?php else: ?>
                                Chưa cập nhật
                            <?php endif; ?>
                        </p>

                        <?php if (!empty($job["website"])): ?>
                            <p>
                                <strong>Website:</strong>
                                <a href="<?= e($job["website"]) ?>" target="_blank" rel="noopener noreferrer">
                                    <?= e($job["website"]) ?>
                                </a>
                            </p>
                        <?php endif; ?>

                        <?php if (!empty($job["company_description"])): ?>
                            <p>
                                <strong>Giới thiệu:</strong><br>
                                <?= nl2br(e($job["company_description"])) ?>
                            </p>
                        <?php endif; ?>

                    </div>
                </section>

                <!-- Khu vực ứng tuyển -->
                <section class="apply-box">

                    <?php if (!$candidate): ?>

                        <h2>Hoàn thiện hồ sơ trước khi ứng tuyển</h2>

                        <p>
                            Bạn cần tạo hồ sơ ứng viên trước khi gửi hồ sơ ứng tuyển.
                        </p>

                        <a href="profile.php" class="btn btn-primary">
                            Cập nhật hồ sơ
                        </a>

                    <?php elseif ($application): ?>

                        <h2>Bạn đã ứng tuyển</h2>

                        <p>Bạn đã gửi hồ sơ cho công việc này.</p>

                        <span class="status">
                            Trạng thái: <?= e($application["status"]) ?>
                        </span>

                        <?php if ($interviewMessage !== ""): ?>
                            <p class="message">
                                <?= e($interviewMessage) ?>
                            </p>
                        <?php endif; ?>

                        <?php if ($application["status"] === "interview"): ?>

                            <div class="interview-box">

                                <h3>Thông tin lịch phỏng vấn</h3>

                                <?php if ($interview): ?>

                                    <p>
                                        <strong>Ngày giờ:</strong>

                                        <?php
                                        if (!empty($interview["interview_date"])) {
                                            $timestamp = strtotime($interview["interview_date"]);

                                            echo e(
                                                $timestamp
                                                ? date("d/m/Y H:i", $timestamp)
                                                : $interview["interview_date"]
                                            );
                                        } else {
                                            echo "Chưa cập nhật";
                                        }
                                        ?>
                                    </p>

                                    <p>
                                        <strong>Hình thức:</strong>
                                        <?= e($interview["interview_type"] ?: "Chưa cập nhật") ?>
                                    </p>

                                    <p>
                                        <strong>Địa điểm / đường dẫn họp:</strong>

                                        <?php
                                        $meetingLocation = trim(
                                            (string) ($interview["location"] ?? "")
                                        );
                                        ?>

                                        <?php if (isSafeMeetingUrl($meetingLocation)): ?>
                                            <a href="<?= e($meetingLocation) ?>" target="_blank" rel="noopener noreferrer">
                                                <?= e($meetingLocation) ?>
                                            </a>
                                        <?php else: ?>
                                            <?= e($meetingLocation ?: "Chưa cập nhật") ?>
                                        <?php endif; ?>
                                    </p>

                                    <?php if (!empty($interview["notes"])): ?>
                                        <p>
                                            <strong>Ghi chú:</strong><br>
                                            <?= nl2br(e($interview["notes"])) ?>
                                        </p>
                                    <?php endif; ?>

                                    <?php
                                    $interviewStatusText = [
                                        "scheduled" => "Đã lên lịch",
                                        "attended" => "Đã tham dự",
                                        "absent" => "Vắng mặt",
                                        "cancelled" => "Đã hủy"
                                    ];
                                    ?>

                                    <p>
                                        <strong>Trạng thái lịch:</strong>
                                        <?= e(
                                            $interviewStatusText[$interview["status"]]
                                            ?? $interview["status"]
                                            ?? "Chưa cập nhật"
                                        ) ?>
                                    </p>

                                <?php else: ?>

                                    <p>
                                        Nhà tuyển dụng đã chuyển trạng thái hồ sơ sang
                                        “Mời phỏng vấn” nhưng chưa có lịch phỏng vấn được lưu.
                                        Vui lòng chờ nhà tuyển dụng cập nhật lịch.
                                    </p>

                                <?php endif; ?>

                                <hr style="margin: 18px 0; border: 0; border-top: 1px solid #dbeafe;">

                                <h3>Phản hồi lời mời</h3>

                                <?php if ($interview && ($interview["status"] ?? "") === "cancelled"): ?>

                                    <p>
                                        Lịch phỏng vấn đã bị hủy. Vui lòng liên hệ nhà tuyển dụng
                                        để biết lịch mới.
                                    </p>

                                <?php elseif (($application["interview_response"] ?? "pending") === "pending"): ?>

                                    <p>
                                        Vui lòng xác nhận tham gia hoặc từ chối lời mời phỏng vấn.
                                    </p>

                                    <form method="POST" action="respond_interview.php" class="interview-response-actions">

                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">

                                        <input type="hidden" name="job_id" value="<?= (int) $job["id"] ?>">

                                        <button type="submit" name="interview_response" value="confirmed" class="btn btn-primary">
                                            Xác nhận tham gia
                                        </button>

                                        <button type="submit" name="interview_response" value="declined" class="btn btn-decline"
                                            onclick="return confirm('Bạn có chắc muốn từ chối phỏng vấn không?');">
                                            Từ chối phỏng vấn
                                        </button>

                                    </form>

                                <?php elseif (($application["interview_response"] ?? "") === "confirmed"): ?>

                                    <span class="status">
                                        Bạn đã xác nhận tham gia phỏng vấn
                                    </span>

                                <?php elseif (($application["interview_response"] ?? "") === "declined"): ?>

                                    <span class="status status-declined">
                                        Bạn đã từ chối phỏng vấn
                                    </span>

                                <?php else: ?>

                                    <p>Chưa có phản hồi hợp lệ cho lời mời phỏng vấn.</p>

                                <?php endif; ?>

                            </div>

                        <?php endif; ?>

                    <?php else: ?>

                        <h2>Bạn quan tâm đến công việc này?</h2>

                        <p>
                            Hãy gửi hồ sơ ứng tuyển đến nhà tuyển dụng.
                        </p>

                        <a href="apply.php?job_id=<?= (int) $job["id"] ?>" class="btn btn-primary">
                            Ứng tuyển ngay
                        </a>

                    <?php endif; ?>

                </section>

                <div class="bottom-actions">
                    <a href="jobs.php" class="btn-back">
                        ← Quay lại danh sách việc làm
                    </a>
                </div>

            </div>
        </div>
    </main>

</body>

</html>
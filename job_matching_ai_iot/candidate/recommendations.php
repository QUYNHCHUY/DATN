<?php
session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

if (($_SESSION["role"] ?? "") !== "candidate") {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];
$full_name = $_SESSION["full_name"] ?? "Người dùng";

function lowerText($value)
{
    $value = trim((string) $value);

    return function_exists("mb_strtolower")
        ? mb_strtolower($value, "UTF-8")
        : strtolower($value);
}

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function levelNumber($level)
{
    $levels = [
        "basic" => 1,
        "intermediate" => 2,
        "advanced" => 3
    ];

    return $levels[strtolower((string) $level)] ?? 0;
}

function extractYears($value)
{
    $text = lowerText($value);

    if (
        preg_match(
            '/không yêu cầu kinh nghiệm|khong yeu cau kinh nghiem|không cần kinh nghiệm|khong can kinh nghiem|chưa có kinh nghiệm|chua co kinh nghiem|không có kinh nghiệm|khong co kinh nghiem|fresher|thực tập sinh|thuc tap sinh/u',
            $text
        )
    ) {
        return 0;
    }

    if (
        preg_match_all(
            '/(\d+(?:[.,]\d+)?)\s*(?:năm|nam|years?|yrs?)(?!\w)/u',
            $text,
            $matches
        )
    ) {
        $years = array_map(
            function ($number) {
                return (float) str_replace(",", ".", $number);
            },
            $matches[1]
        );

        return max($years);
    }

    return null;
}

$stmt = $conn->prepare("
    SELECT TOP 1
    id,
    desired_position,
    desired_salary,
    desired_industry,
    desired_location,
    city,
    experience
    FROM candidate_profiles
    WHERE user_id = ?
");

$stmt->execute([$user_id]);
$profile = $stmt->fetch();

$recommendations = [];
$error_message = "";
$success_message = "";

if (!$profile) {
    $error_message = "Bạn chưa tạo hồ sơ ứng viên. Hãy cập nhật hồ sơ trước khi sử dụng chức năng gợi ý.";
} else {
    $candidate_id = (int) $profile["id"];

    $stmt = $conn->prepare("
        SELECT s.skill_name, cs.level
        FROM candidate_skills cs
        JOIN skills s ON s.id = cs.skill_id
        WHERE cs.candidate_id = ?
    ");

    $stmt->execute([$candidate_id]);
    $candidateSkillRows = $stmt->fetchAll();

    $candidateSkills = [];

    foreach ($candidateSkillRows as $row) {
        $skillName = lowerText($row["skill_name"]);

        $candidateSkills[$skillName] = [
            "name" => $row["skill_name"],
            "level" => $row["level"],
            "level_number" => levelNumber($row["level"])
        ];
    }
    $hasCandidateSkills = !empty($candidateSkills);

    $stmt = $conn->query("
        SELECT
            id,
            title,
            location,
            salary_min,
            salary_max,
            experience_required
        FROM jobs
        WHERE status = 'published'
        ORDER BY id DESC
    ");

    $jobs = $stmt->fetchAll();

    $stmt = $conn->query("
        SELECT
            js.job_id,
            s.skill_name,
            js.required_level
        FROM job_skills js
        JOIN skills s ON s.id = js.skill_id
        JOIN jobs j ON j.id = js.job_id
        WHERE j.status = 'published'
    ");

    $jobSkillRows = $stmt->fetchAll();
    $jobSkills = [];

    foreach ($jobSkillRows as $row) {
        $jobId = (int) $row["job_id"];

        $jobSkills[$jobId][] = [
            "name" => $row["skill_name"],
            "key" => lowerText($row["skill_name"]),
            "level" => $row["required_level"],
            "level_number" => levelNumber($row["required_level"])
        ];
    }

    $scoredJobs = [];

    foreach ($jobs as $job) {
        if (!$hasCandidateSkills) {
            continue;
        }

        $jobId = (int) $job["id"];
        $score = 0;
        $reasons = [];

        $requiredSkills = $jobSkills[$jobId] ?? [];
        $skillPoints = 0;
        $matchedSkills = [];

        if (count($requiredSkills) > 0) {
            foreach ($requiredSkills as $required) {
                $key = $required["key"];

                if (isset($candidateSkills[$key])) {
                    $candidateLevel = $candidateSkills[$key]["level_number"];

                    if ($candidateLevel >= $required["level_number"]) {
                        $skillPoints += 1;
                    } else {
                        $skillPoints += 0.5;
                    }

                    $matchedSkills[] = $required["name"];
                }
            }

            $skillScore = ($skillPoints / count($requiredSkills)) * 40;
            $score += $skillScore;

            if (count($matchedSkills) > 0) {
                $reasons[] = "Kỹ năng phù hợp: " . implode(", ", $matchedSkills);
            } else {
                $reasons[] = "Chưa khớp kỹ năng yêu cầu";
            }
        } else {
            $reasons[] = "Việc làm chưa khai báo kỹ năng yêu cầu";
        }

        $desiredPosition = lowerText($profile["desired_position"] ?? "");
        $jobTitle = lowerText($job["title"] ?? "");
        $positionScore = 0;

        if ($desiredPosition !== "") {
            if (
                strpos($jobTitle, $desiredPosition) !== false ||
                strpos($desiredPosition, $jobTitle) !== false
            ) {
                $positionScore = 25;
                $reasons[] = "Vị trí phù hợp với mong muốn";
            } else {
                $positionWords = preg_split(
                    '/[^\p{L}\p{N}]+/u',
                    $desiredPosition,
                    -1,
                    PREG_SPLIT_NO_EMPTY
                );

                $jobWords = preg_split(
                    '/[^\p{L}\p{N}]+/u',
                    $jobTitle,
                    -1,
                    PREG_SPLIT_NO_EMPTY
                );

                $stopWords = [
                    "nhân",
                    "viên",
                    "chuyên",
                    "vị",
                    "trí",
                    "lập",
                    "trình",
                    "thực",
                    "tập",
                    "sinh",
                    "của",
                    "và",
                    "cho"
                ];

                $positionWords = array_values(array_diff(
                    $positionWords ?: [],
                    $stopWords
                ));

                $jobWords = array_values(array_diff(
                    $jobWords ?: [],
                    $stopWords
                ));

                $commonWords = array_intersect($positionWords, $jobWords);

                if (count($positionWords) > 0 && count($commonWords) > 0) {
                    $positionScore = 12.5;
                    $reasons[] = "Có một phần từ khóa vị trí trùng khớp";
                }
            }
        } else {
            $reasons[] = "Chưa cập nhật vị trí mong muốn";
        }

        $score += $positionScore;

        $candidateYears = extractYears($profile["experience"] ?? "");
        $requiredYears = extractYears($job["experience_required"] ?? "");

        if ($requiredYears === 0) {
            $score += 15;
            $reasons[] = "Vị trí không yêu cầu kinh nghiệm";
        } elseif ($candidateYears !== null && $requiredYears !== null) {
            if ($candidateYears >= $requiredYears) {
                $score += 15;
                $reasons[] = "Đáp ứng số năm kinh nghiệm yêu cầu";
            } elseif ($candidateYears > 0) {
                $score += 7.5;
                $reasons[] = "Kinh nghiệm hiện có thấp hơn yêu cầu";
            } else {
                $reasons[] = "Chưa đáp ứng số năm kinh nghiệm yêu cầu";
            }
        } else {
            $reasons[] = "Chưa đủ dữ liệu để đối chiếu kinh nghiệm";
        }

        $desiredLocation = lowerText(
            $profile["desired_location"] ?: ($profile["city"] ?? "")
        );

        $jobLocation = lowerText($job["location"] ?? "");

        if ($desiredLocation !== "" && $jobLocation !== "") {
            if (
                strpos($jobLocation, $desiredLocation) !== false ||
                strpos($desiredLocation, $jobLocation) !== false
            ) {
                $score += 10;
                $reasons[] = "Địa điểm phù hợp";
            } else {
                $reasons[] = "Địa điểm có thể chưa phù hợp";
            }
        } else {
            $reasons[] = "Chưa đủ dữ liệu địa điểm";
        }

        $desiredSalary = (float) ($profile["desired_salary"] ?? 0);

        $salaryMin = $job["salary_min"] !== null
            ? (float) $job["salary_min"]
            : null;

        $salaryMax = $job["salary_max"] !== null
            ? (float) $job["salary_max"]
            : null;

        if ($desiredSalary > 0) {
            if (
                $salaryMin !== null &&
                $salaryMax !== null &&
                $desiredSalary >= $salaryMin &&
                $desiredSalary <= $salaryMax
            ) {
                $score += 10;
                $reasons[] = "Mức lương nằm trong khoảng mong muốn";
            } elseif (
                $salaryMin !== null &&
                $salaryMax === null &&
                $desiredSalary >= $salaryMin
            ) {
                $score += 10;
                $reasons[] = "Mức lương đáp ứng mức tối thiểu";
            } elseif (
                $salaryMin === null &&
                $salaryMax !== null &&
                $desiredSalary <= $salaryMax
            ) {
                $score += 10;
                $reasons[] = "Mức lương nằm dưới giới hạn công việc";
            } else {
                $reasons[] = "Mức lương chưa khớp hoàn toàn";
            }
        } else {
            $reasons[] = "Chưa cập nhật mức lương mong muốn";
        }

        $score = round(min(100, $score), 2);

        if (!empty($candidateSkills) && count($matchedSkills) === 0) {
            continue;
        }

        $scoredJobs[] = [
            "job_id" => $jobId,
            "title" => $job["title"],
            "location" => $job["location"],
            "salary_min" => $salaryMin,
            "salary_max" => $salaryMax,
            "score" => $score,
            "reason" => implode("; ", $reasons)
        ];
    }

    usort($scoredJobs, function ($a, $b) {
        return $b["score"] <=> $a["score"];
    });

    try {
        $conn->beginTransaction();

        $stmt = $conn->prepare("
            DELETE FROM ai_recommendations
            WHERE candidate_id = ?
        ");
        $stmt->execute([$candidate_id]);

        $insert = $conn->prepare("
            INSERT INTO ai_recommendations
                (candidate_id, job_id, matching_score, reason)
            VALUES (?, ?, ?, ?)
        ");

        foreach ($scoredJobs as $item) {
            $insert->execute([
                $candidate_id,
                $item["job_id"],
                $item["score"],
                $item["reason"]
            ]);
        }

        $conn->commit();

        $recommendations = $scoredJobs;
        $success_message = "Đã tính điểm và cập nhật danh sách gợi ý.";
    } catch (PDOException $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        $error_message = "Không thể lưu kết quả gợi ý. Vui lòng kiểm tra cấu trúc bảng ai_recommendations.";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Việc làm gợi ý</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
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

        .menu a:hover,
        .menu a.active {
            background: rgba(255, 255, 255, 0.2);
        }

        .main {
            margin-left: 240px;
            min-height: 100vh;
        }

        .header {
            min-height: 70px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            padding: 15px 30px;
            border-bottom: 1px solid #e5e5e5;
        }

        .header h2 {
            font-size: 22px;
        }

        .content {
            padding: 30px;
        }

        .intro,
        .job-card {
            background: white;
            padding: 24px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .intro h1 {
            color: #1565c0;
            margin-bottom: 10px;
        }

        .intro p {
            color: #666;
            line-height: 1.6;
        }

        .intro-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 18px;
        }

        .btn-change-skills,
        .btn-change-profile {
            display: inline-block;
            padding: 11px 18px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
        }

        .btn-change-skills {
            background: #1565c0;
            color: white;
        }

        .btn-change-skills:hover {
            background: #0d47a1;
        }

        .btn-change-profile {
            background: #e8eef7;
            color: #1e40af;
        }

        .btn-change-profile:hover {
            background: #dbe5f5;
        }

        .notice {
            padding: 14px 16px;
            border-radius: 7px;
            margin-bottom: 18px;
            line-height: 1.5;
        }

        .notice.success {
            background: #e8f5e9;
            color: #256029;
        }

        .notice.error {
            background: #ffebee;
            color: #b71c1c;
        }

        .job-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
        }

        .job-card h2 {
            color: #1565c0;
            font-size: 20px;
            margin-bottom: 12px;
        }

        .score {
            min-width: 95px;
            text-align: center;
            background: #e3f2fd;
            color: #0d47a1;
            padding: 12px;
            border-radius: 8px;
            font-size: 21px;
            font-weight: bold;
        }

        .score small {
            display: block;
            font-size: 11px;
            margin-top: 5px;
            font-weight: normal;
        }

        .job-info {
            color: #666;
            line-height: 1.8;
            margin-bottom: 12px;
        }

        .reason {
            line-height: 1.7;
            overflow-wrap: anywhere;
        }

        .btn {
            display: inline-block;
            padding: 10px 16px;
            background: #1565c0;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            margin-top: 15px;
        }

        .btn:hover {
            background: #0d47a1;
        }

        .btn-view-detail {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 16px;
            background: #16a34a;
            color: white;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
        }

        .btn-view-detail:hover {
            background: #15803d;
        }

        .empty {
            background: white;
            padding: 24px;
            border-radius: 10px;
            line-height: 1.7;
        }

        @media (max-width: 700px) {
            .sidebar {
                width: 190px;
                overflow-y: auto;
            }

            .main {
                margin-left: 190px;
            }

            .header,
            .content {
                padding: 15px;
            }

            .job-top {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>
    <?php require_once __DIR__ . "/sidebar.php"; ?>

    <div class="main">
        <div class="header">
            <h2>Việc làm gợi ý</h2>
            <span>Xin chào,
                <?= h($full_name) ?>
            </span>
        </div>

        <div class="content">
            <div class="intro">
                <h1>🤖 Việc làm phù hợp với bạn</h1>
                <p>
                    Hệ thống đối chiếu kỹ năng, vị trí mong muốn,
                    kinh nghiệm, địa điểm và mức lương để tính điểm
                    phù hợp cho từng việc làm đang tuyển dụng.
                </p>
                <p style="margin-top: 8px;">
                    Điểm phù hợp được tính theo quy tắc, tối đa 100 điểm.
                </p>

                <div class="intro-actions">
                    <a href="skills.php" class="btn-change-skills">
                        ⚙️ Thay đổi kỹ năng
                    </a>

                    <a href="profile.php" class="btn-change-profile">
                        ✏️ Cập nhật hồ sơ
                    </a>
                </div>
            </div>

            <?php if ($success_message !== ""): ?>
                <div class="notice success">
                    <?= h($success_message) ?>
                </div>
            <?php endif; ?>

            <?php if ($error_message !== ""): ?>
                <div class="notice error">
                    <?= h($error_message) ?>
                </div>

                <?php if (!$profile): ?>
                    <a href="profile.php" class="btn">Cập nhật hồ sơ</a>
                <?php endif; ?>

            <?php elseif (empty($candidateSkills)): ?>
                <div class="empty">
                    Bạn chưa có kỹ năng nào trong hồ sơ nên hệ thống chưa thể tính điểm gợi ý việc làm.
                    Vui lòng bổ sung kỹ năng để nhận kết quả phù hợp hơn.
                    <br>
                    <a href="skills.php" class="btn">Thay đổi kỹ năng</a>
                </div>

            <?php elseif (count($recommendations) === 0): ?>
                <div class="empty">
                    Hiện chưa có việc làm nào đang tuyển dụng để gợi ý.
                    Bạn có thể quay lại sau khi có thêm việc làm mới.
                    <br>
                    <a href="jobs.php" class="btn">Tìm kiếm việc làm</a>
                </div>

            <?php else: ?>
                <p style="margin-bottom: 18px; color: #555;">
                    Tìm thấy
                    <?= count($recommendations) ?> việc làm.
                    Danh sách được sắp xếp từ điểm phù hợp cao xuống thấp.
                </p>

                <?php foreach ($recommendations as $item): ?>
                    <div class="job-card">
                        <div class="job-top">
                            <div>
                                <h2>
                                    <?= h($item["title"]) ?>
                                </h2>

                                <div class="job-info">
                                    <div>
                                        📍 Địa điểm:
                                        <?= h($item["location"] ?: "Chưa cập nhật") ?>
                                    </div>

                                    <div>
                                        💰 Mức lương:
                                        <?php if (
                                            $item["salary_min"] !== null ||
                                            $item["salary_max"] !== null
                                        ): ?>
                                            <?php
                                            echo $item["salary_min"] !== null
                                                ? number_format($item["salary_min"], 0, ",", ".") . " VNĐ"
                                                : "Thỏa thuận";
                                            ?>

                                            -

                                            <?php
                                            echo $item["salary_max"] !== null
                                                ? number_format($item["salary_max"], 0, ",", ".") . " VNĐ"
                                                : "Thỏa thuận";
                                            ?>
                                        <?php else: ?>
                                            Thỏa thuận
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="score">
                                <?= number_format($item["score"], 2) ?>%
                                <small>Điểm phù hợp</small>
                            </div>
                        </div>

                        <p class="reason">
                            <strong>Vì sao được gợi ý?</strong><br>
                            <?= h($item["reason"]) ?>
                        </p>

                        <a href="job_detail.php?id=<?= (int) $item['job_id'] ?>" class="btn-view-detail">
                            Xem chi tiết việc làm
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>
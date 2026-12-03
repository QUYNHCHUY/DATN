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
$full_name = $_SESSION["full_name"] ?? "Ứng viên";

function e($value)
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

function normalizeText($value)
{
    $value = trim((string) ($value ?? ""));

    if (function_exists("mb_strtolower")) {
        return mb_strtolower($value, "UTF-8");
    }

    return strtolower($value);
}

function formatSalary($min, $max)
{
    $min = (float) ($min ?? 0);
    $max = (float) ($max ?? 0);

    if ($min <= 0 && $max <= 0) {
        return "Thỏa thuận";
    }

    if ($min > 0 && $max > 0) {
        return number_format($min, 0, ",", ".")
            . " - "
            . number_format($max, 0, ",", ".")
            . " VNĐ";
    }

    if ($min > 0) {
        return "Từ " . number_format($min, 0, ",", ".") . " VNĐ";
    }

    return "Đến " . number_format($max, 0, ",", ".") . " VNĐ";
}

function formatEmploymentType($type)
{
    $types = [
        "full_time" => "Toàn thời gian",
        "part_time" => "Bán thời gian",
        "contract" => "Hợp đồng",
        "internship" => "Thực tập",
        "freelance" => "Freelance",
        "remote" => "Làm việc từ xa",
    ];

    return $types[$type] ?? ($type ?: "Chưa cập nhật");
}

function shortDescription($text, $limit = 150)
{
    $text = trim(strip_tags((string) ($text ?? "")));

    if ($text === "") {
        return "Nhà tuyển dụng chưa cập nhật mô tả công việc.";
    }

    if (function_exists("mb_strlen") && function_exists("mb_substr")) {
        if (mb_strlen($text, "UTF-8") > $limit) {
            return mb_substr($text, 0, $limit, "UTF-8") . "...";
        }

        return $text;
    }

    if (strlen($text) > $limit) {
        return substr($text, 0, $limit) . "...";
    }

    return $text;
}

function jobIsAvailable($job)
{
    if (($job["status"] ?? "") !== "published") {
        return false;
    }

    if (!empty($job["deadline"])) {
        return strtotime($job["deadline"]) >= strtotime(date("Y-m-d"));
    }

    return true;
}

$error = "";
$profile = null;
$jobs = [];
$recommendedJobs = [];
$candidateSkills = [];
$appliedJobIds = [];
$savedJobIds = [];
$applicationCount = 0;
$unreadCount = 0;
$totalJobs = 0;
$totalFilteredJobs = 0;

try {
    $stmtProfile = $conn->prepare("
        SELECT *
        FROM candidate_profiles
        WHERE user_id = ?
    ");
    $stmtProfile->execute([$user_id]);
    $profile = $stmtProfile->fetch(PDO::FETCH_ASSOC);

    if ($profile) {
        $candidate_id = (int) $profile["id"];

        $stmtSkills = $conn->prepare("
            SELECT
                s.id,
                s.skill_name,
                cs.level
            FROM candidate_skills cs
            INNER JOIN skills s ON s.id = cs.skill_id
            WHERE cs.candidate_id = ?
        ");
        $stmtSkills->execute([$candidate_id]);
        $candidateSkills = $stmtSkills->fetchAll(PDO::FETCH_ASSOC);

        $stmtApplications = $conn->prepare("
            SELECT COUNT(*)
            FROM applications
            WHERE candidate_id = ?
        ");
        $stmtApplications->execute([$candidate_id]);
        $applicationCount = (int) $stmtApplications->fetchColumn();

        // Lấy các việc đã ứng tuyển
        $stmtApplied = $conn->prepare("
            SELECT job_id
            FROM applications
            WHERE candidate_id = ?
        ");
        $stmtApplied->execute([$candidate_id]);

        $appliedJobIds = array_map(
            "intval",
            $stmtApplied->fetchAll(PDO::FETCH_COLUMN)
        );

        // Lấy các việc đã lưu
        try {
            $stmtSaved = $conn->prepare("
                SELECT job_id
                FROM saved_jobs
                WHERE candidate_id = ?
            ");
            $stmtSaved->execute([$candidate_id]);

            $savedJobIds = array_map(
                "intval",
                $stmtSaved->fetchAll(PDO::FETCH_COLUMN)
            );
        } catch (PDOException $ex) {
            $savedJobIds = [];
        }
    }

    // Đếm thông báo chưa đọc
    try {
        $stmtUnread = $conn->prepare("
            SELECT COUNT(*)
            FROM notifications
            WHERE user_id = ?
              AND is_read = 0
        ");
        $stmtUnread->execute([$user_id]);
        $unreadCount = (int) $stmtUnread->fetchColumn();
    } catch (PDOException $ex) {
        $unreadCount = 0;
    }

} catch (PDOException $ex) {
    $error = "Không thể tải đầy đủ thông tin. Vui lòng kiểm tra lại cơ sở dữ liệu.";
}

// Nhận dữ liệu tìm kiếm và bộ lọc
$keyword = trim($_GET["q"] ?? "");
$locationFilter = trim($_GET["location"] ?? "");
$typeFilter = trim($_GET["type"] ?? "");
$salaryFilter = trim($_GET["salary"] ?? "");

// Lấy danh sách việc làm đang tuyển
if ($error === "") {
    try {
        $stmtJobs = $conn->prepare("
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
                j.category_id,
                j.employer_id,
                j.status,
                c.category_name,
                e.company_name
            FROM jobs j
            LEFT JOIN job_categories c
                ON c.id = j.category_id
            LEFT JOIN employer_profiles e
                ON e.id = j.employer_id
            WHERE j.status = 'published'
              AND (
                    j.deadline IS NULL
                    OR j.deadline = ''
                    OR j.deadline >= CAST(GETDATE() AS DATE)
              )
            ORDER BY j.created_at DESC
        ");

        $stmtJobs->execute();
        $allJobs = $stmtJobs->fetchAll(PDO::FETCH_ASSOC);

        $jobSkillsMap = [];

        try {
            $stmtJobSkills = $conn->query("
                SELECT
                    js.job_id,
                    s.skill_name,
                    js.required_level
                FROM job_skills js
                INNER JOIN skills s ON s.id = js.skill_id
            ");

            $jobSkillRows = $stmtJobSkills->fetchAll(PDO::FETCH_ASSOC);

            foreach ($jobSkillRows as $skillRow) {
                $jobId = (int) $skillRow["job_id"];

                if (!isset($jobSkillsMap[$jobId])) {
                    $jobSkillsMap[$jobId] = [];
                }

                $jobSkillsMap[$jobId][] = $skillRow;
            }
        } catch (PDOException $ex) {
            $jobSkillsMap = [];
        }


        // Chuẩn hóa kỹ năng ứng viên, bao gồm cấp độ
        $candidateSkillMap = [];

        $levelMap = [
            "basic" => 1,
            "intermediate" => 2,
            "advanced" => 3,
            "cơ bản" => 1,
            "trung cấp" => 2,
            "nâng cao" => 3,
        ];

        foreach ($candidateSkills as $skill) {
            $skillName = normalizeText($skill["skill_name"] ?? "");
            $levelName = normalizeText($skill["level"] ?? "");

            if ($skillName === "") {
                continue;
            }

            $candidateSkillMap[$skillName] = [
                "level" => $levelMap[$levelName] ?? 1,
            ];
        }

        $desiredPosition = normalizeText(
            $profile["desired_position"] ?? ""
        );
        $desiredLocation = normalizeText(
            $profile["desired_location"] ?? ""
        );
        $desiredIndustry = normalizeText(
            $profile["desired_industry"] ?? ""
        );
        $desiredSalary = (float) ($profile["desired_salary"] ?? 0);

        $scoredJobs = [];

        foreach ($allJobs as $job) {
            $jobId = (int) $job["id"];

            if (!jobIsAvailable($job)) {
                continue;
            }

            $score = 0;
            $reasons = [];

            $jobTitle = normalizeText($job["title"] ?? "");
            $jobLocation = normalizeText($job["location"] ?? "");
            $jobCategory = normalizeText($job["category_name"] ?? "");

            // 1. Vị trí mong muốn: tối đa 25 điểm
            if ($desiredPosition !== "" && $jobTitle !== "") {
                if (
                    strpos($jobTitle, $desiredPosition) !== false ||
                    strpos($desiredPosition, $jobTitle) !== false
                ) {
                    $score += 25;
                    $reasons[] = "Phù hợp vị trí mong muốn";
                }
            }

            // 2. Kinh nghiệm: tối đa 15 điểm
            $experience = trim(
                (string) ($job["experience_required"] ?? "")
            );

            if (
                $experience === "" ||
                preg_match(
                    '/không yêu cầu kinh nghiệm|không cần kinh nghiệm|chưa có kinh nghiệm|không có kinh nghiệm|fresher|thực tập sinh/u',
                    normalizeText($experience)
                )
            ) {
                $score += 15;
                $reasons[] = "Vị trí không yêu cầu kinh nghiệm";
            } else {
                $reasons[] = "Chưa đủ dữ liệu để đối chiếu kinh nghiệm";
            }

            // 3. Địa điểm: tối đa 10 điểm
            if ($desiredLocation !== "" && $jobLocation !== "") {
                if (
                    strpos($jobLocation, $desiredLocation) !== false ||
                    strpos($desiredLocation, $jobLocation) !== false
                ) {
                    $score += 10;
                    $reasons[] = "Phù hợp địa điểm";
                } else {
                    $reasons[] = "Địa điểm có thể chưa phù hợp";
                }
            }

            // 4. Mức lương: tối đa 10 điểm
            $jobSalaryMin = (float) ($job["salary_min"] ?? 0);
            $jobSalaryMax = (float) ($job["salary_max"] ?? 0);

            if ($desiredSalary > 0) {
                if (
                    $jobSalaryMin > 0 &&
                    $jobSalaryMax > 0 &&
                    $desiredSalary >= $jobSalaryMin &&
                    $desiredSalary <= $jobSalaryMax
                ) {
                    $score += 10;
                    $reasons[] = "Mức lương nằm trong khoảng mong muốn";
                } elseif (
                    ($jobSalaryMin > 0 && $desiredSalary >= $jobSalaryMin &&
                        ($jobSalaryMax <= 0 || $desiredSalary <= $jobSalaryMax)) ||
                    ($jobSalaryMax > 0 && $desiredSalary <= $jobSalaryMax &&
                        $jobSalaryMin <= 0)
                ) {
                    $score += 5;
                    $reasons[] = "Mức lương gần với mong muốn";
                }
            }

            // 5. Kỹ năng: tối đa 40 điểm, xét cấp độ kỹ năng
            $jobSkills = $jobSkillsMap[$jobId] ?? [];
            $skillPoints = 0;
            $matchedSkills = [];

            foreach ($jobSkills as $jobSkill) {
                $requiredName = normalizeText(
                    $jobSkill["skill_name"] ?? ""
                );

                if ($requiredName === "") {
                    continue;
                }

                if (!isset($candidateSkillMap[$requiredName])) {
                    continue;
                }

                $candidateLevel = $candidateSkillMap[$requiredName]["level"];
                $requiredLevelName = normalizeText(
                    $jobSkill["required_level"] ?? ""
                );
                $requiredLevel = $levelMap[$requiredLevelName] ?? 1;

                if ($candidateLevel >= $requiredLevel) {
                    $skillPoints += 1;
                } else {
                    $skillPoints += 0.5;
                }

                $matchedSkills[] = $jobSkill["skill_name"];
            }

            if (!empty($jobSkills)) {
                $score += (
                    ($skillPoints / count($jobSkills)) * 40
                );
            }

            if (!empty($matchedSkills)) {
                $reasons[] = "Kỹ năng phù hợp: " .
                    implode(", ", array_unique($matchedSkills));
            }

            // Giữ nguyên điểm trong khoảng 0–100
            $score = round(min(100, $score), 2);
            $job["matching_score"] = $score;
            $job["matching_reason"] = !empty($reasons)
                ? implode(" · ", $reasons)
                : "Việc làm mới có thể tham khảo";

            $job["matched_skills"] = count(array_unique($matchedSkills));
            $job["required_skills_count"] = count($jobSkills);

            $scoredJobs[] = $job;
        }

        // Ưu tiên việc làm có kỹ năng khớp với hồ sơ ứng viên
        $recommendedJobs = array_values(array_filter(
            $scoredJobs,
            function ($job) {
                return (int) ($job["matched_skills"] ?? 0) > 0;
            }
        ));

        usort($recommendedJobs, function ($a, $b) {
            $scoreCompare =
                (float) $b["matching_score"] <=>
                (float) $a["matching_score"];

            if ($scoreCompare !== 0) {
                return $scoreCompare;
            }

            return strcmp(
                (string) ($b["created_at"] ?? ""),
                (string) ($a["created_at"] ?? "")
            );
        });

        // Chỉ lấy 6 việc làm gợi ý
        $recommendedJobs = array_slice($recommendedJobs, 0, 6);


        // Lọc danh sách tất cả việc làm
        $filteredJobs = [];

        foreach ($scoredJobs as $job) {
            $match = true;

            if ($keyword !== "") {
                $searchText = normalizeText(
                    ($job["title"] ?? "") . " " .
                    ($job["company_name"] ?? "") . " " .
                    ($job["description"] ?? "") . " " .
                    ($job["category_name"] ?? "")
                );

                if (
                    strpos($searchText, normalizeText($keyword)) === false
                ) {
                    $match = false;
                }
            }

            if ($locationFilter !== "") {
                if (
                    strpos(
                        normalizeText($job["location"] ?? ""),
                        normalizeText($locationFilter)
                    ) === false
                ) {
                    $match = false;
                }
            }

            if ($typeFilter !== "") {
                if (
                    normalizeText($job["employment_type"] ?? "") !==
                    normalizeText($typeFilter)
                ) {
                    $match = false;
                }
            }

            $salaryMin = (float) ($job["salary_min"] ?? 0);
            $salaryMax = (float) ($job["salary_max"] ?? 0);

            switch ($salaryFilter) {
                case "under10":

                    if ($salaryMin >= 10000000) {
                        $match = false;
                    }
                    break;

                case "10to15":

                    if (
                        ($salaryMax > 0 && $salaryMax < 10000000) ||
                        ($salaryMin > 0 && $salaryMin > 15000000)
                    ) {
                        $match = false;
                    }
                    break;

                case "15to20":

                    if (
                        ($salaryMax > 0 && $salaryMax < 15000000) ||
                        ($salaryMin > 0 && $salaryMin > 20000000)
                    ) {
                        $match = false;
                    }
                    break;

                case "over20":

                    if ($salaryMax > 0 && $salaryMax <= 20000000) {
                        $match = false;
                    } elseif ($salaryMax <= 0 && $salaryMin <= 20000000) {
                        $match = false;
                    }
                    break;
            }

            if ($match) {
                $filteredJobs[] = $job;
            }
        }

        $totalJobs = count($scoredJobs);
        $totalFilteredJobs = count($filteredJobs);

        // Việc làm mới nhất hiển thị trước trong danh sách kết quả
        usort($filteredJobs, function ($a, $b) {
            return strcmp(
                (string) ($b["created_at"] ?? ""),
                (string) ($a["created_at"] ?? "")
            );
        });

        $jobs = $filteredJobs;

    } catch (PDOException $ex) {
        $error = "Không thể tải danh sách việc làm. Vui lòng kiểm tra cấu trúc cơ sở dữ liệu.";
    }
}

// Lấy các loại hình công việc để tạo bộ lọc
$employmentTypes = [];

if ($error === "") {
    try {
        $stmtTypes = $conn->query("
            SELECT DISTINCT employment_type
            FROM jobs
            WHERE status = 'published'
              AND employment_type IS NOT NULL
              AND employment_type <> ''
            ORDER BY employment_type
        ");

        $employmentTypes = $stmtTypes->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $ex) {
        $employmentTypes = [];
    }
}

$profilePercent = 0;

if ($profile) {
    $profileFields = [
        "full_name",
        "email",
        "phone",
        "desired_position",
        "desired_location",
        "introduction",
        "cv_file"
    ];

    $filledFields = 0;
    $totalFields = count($profileFields);

    foreach ($profileFields as $field) {
        if ($field === "full_name" || $field === "email" || $field === "phone") {
            // Thông tin tài khoản lấy từ bảng users
            continue;
        }

        if (!empty($profile[$field])) {
            $filledFields++;
        }
    }

    $profilePercent = (int) round(
        ($filledFields / 4) * 100
    );

    $profilePercent = min(100, $profilePercent);
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tổng quan ứng viên</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f7fb;
            color: #1e293b;
        }

        /* Sidebar dùng chung */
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
            min-height: 100vh;
            min-width: 0;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
            padding: 22px 30px;
            background: white;
            border-bottom: 1px solid #e2e8f0;
        }

        .welcome h1 {
            font-size: 25px;
            margin-bottom: 7px;
        }

        .welcome p {
            color: #64748b;
            font-size: 14px;
            line-height: 1.6;
        }

        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .notification-link {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: #eff6ff;
            color: #2563eb;
            text-decoration: none;
            font-size: 21px;
        }

        .notification-count {
            position: absolute;
            top: -5px;
            right: -5px;
            min-width: 19px;
            height: 19px;
            padding: 2px 5px;
            border-radius: 20px;
            background: #ef4444;
            color: white;
            text-align: center;
            font-size: 11px;
        }

        .profile-button {
            display: inline-block;
            padding: 11px 16px;
            border-radius: 8px;
            background: #1565c0;
            color: white;
            text-decoration: none;
            font-size: 14px;
        }

        .page-content {
            padding: 25px 30px 40px;
        }

        .hero {
            padding: 28px;
            margin-bottom: 25px;
            border-radius: 15px;
            background: linear-gradient(120deg, #1565c0, #3b82f6);
            color: white;
        }

        .hero h2 {
            margin-bottom: 10px;
            font-size: 25px;
        }

        .hero p {
            margin-bottom: 20px;
            color: #eaf2ff;
            font-size: 14px;
            line-height: 1.7;
        }

        .search-form {
            display: grid;
            grid-template-columns: minmax(180px, 2fr) minmax(150px, 1fr) auto;
            gap: 10px;
            padding: 10px;
            background: white;
            border-radius: 10px;
        }

        .search-input,
        .filter-select {
            width: 100%;
            min-width: 0;
            padding: 13px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            background: white;
            color: #334155;
            outline: none;
            font-size: 14px;
        }

        .search-input:focus,
        .filter-select:focus {
            border-color: #60a5fa;
            box-shadow: 0 0 0 3px rgba(96, 165, 250, 0.15);
        }

        .search-button {
            border: none;
            padding: 13px 22px;
            border-radius: 7px;
            background: #1565c0;
            color: white;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
        }

        .search-button:hover {
            background: #0d47a1;
        }

        .filter-panel {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 15px;
            margin-top: 12px;
            padding: 15px;
            background: rgba(255, 255, 255, 0.97);
            border-radius: 10px;
        }

        .filter-field label {
            display: block;
            margin-bottom: 7px;
            color: #475569;
            font-size: 13px;
            font-weight: bold;
        }

        .filter-actions {
            display: flex;
            align-items: flex-end;
            gap: 10px;
            margin-top: 12px;
        }

        .filter-submit,
        .reset-button {
            display: inline-block;
            padding: 10px 16px;
            border-radius: 7px;
            text-decoration: none;
            font-size: 13px;
            cursor: pointer;
        }

        .filter-submit {
            border: none;
            background: #0f172a;
            color: white;
        }

        .reset-button {
            background: white;
            color: #334155;
            border: 1px solid #e2e8f0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 30px;
        }

        .stat-card {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 22px;
            border: 1px solid #e8edf5;
            border-radius: 12px;
            background: white;
            box-shadow: 0 3px 10px rgba(15, 23, 42, 0.03);
        }

        .stat-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            border-radius: 12px;
            background: #eff6ff;
            font-size: 23px;
        }

        .stat-card h3 {
            margin-bottom: 6px;
            color: #64748b;
            font-size: 13px;
            font-weight: normal;
        }

        .stat-card strong {
            color: #0f172a;
            font-size: 25px;
        }

        .section {
            margin-bottom: 32px;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 17px;
        }

        .section-header h2 {
            margin-bottom: 5px;
            font-size: 21px;
        }

        .section-header p {
            color: #64748b;
            font-size: 13px;
            line-height: 1.6;
        }

        .text-link {
            color: #2563eb;
            font-size: 14px;
            text-decoration: none;
            white-space: nowrap;
        }

        .text-link:hover {
            text-decoration: underline;
        }

        .job-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .job-card {
            display: flex;
            flex-direction: column;
            min-width: 0;
            padding: 21px;
            border: 1px solid #e5eaf2;
            border-radius: 12px;
            background: white;
            transition: box-shadow 0.2s, border-color 0.2s;
        }

        .job-card:hover {
            border-color: #bfdbfe;
            box-shadow: 0 7px 22px rgba(37, 99, 235, 0.08);
        }

        .job-top {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            margin-bottom: 14px;
        }

        .company-avatar {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            border-radius: 10px;
            background: #eff6ff;
            color: #2563eb;
            font-size: 22px;
            font-weight: bold;
        }

        .job-heading {
            min-width: 0;
            flex: 1;
        }

        .job-title {
            margin-bottom: 6px;
            color: #0f172a;
            font-size: 17px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .company-name {
            color: #64748b;
            font-size: 13px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .job-description {
            margin-bottom: 15px;
            color: #64748b;
            font-size: 13px;
            line-height: 1.7;
            overflow-wrap: anywhere;
        }

        .job-info {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 14px;
        }

        .job-tag {
            display: inline-block;
            padding: 7px 9px;
            border-radius: 6px;
            background: #f1f5f9;
            color: #475569;
            font-size: 12px;
            line-height: 1.4;
        }

        .job-tag.salary {
            background: #ecfdf5;
            color: #047857;
            font-weight: bold;
        }

        .job-tag.category {
            background: #eff6ff;
            color: #1d4ed8;
        }

        .job-reason {
            margin-bottom: 15px;
            color: #2563eb;
            font-size: 12px;
            line-height: 1.6;
        }

        .match-score {
            display: inline-block;
            align-self: flex-start;
            margin-bottom: 13px;
            padding: 5px 9px;
            border-radius: 20px;
            background: #dcfce7;
            color: #166534;
            font-size: 12px;
            font-weight: bold;
        }

        .job-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-top: auto;
            padding-top: 14px;
            border-top: 1px solid #f1f5f9;
        }

        .job-date {
            color: #94a3b8;
            font-size: 12px;
            line-height: 1.5;
        }

        .job-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .detail-button {
            display: inline-block;
            padding: 10px 13px;
            border-radius: 7px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            font-size: 12px;
            font-weight: bold;
            text-align: center;
            white-space: nowrap;
        }

        .detail-button:hover {
            background: #1d4ed8;
        }

        .save-button {
            display: inline-block;
            padding: 9px 11px;
            border: 1px solid #dbeafe;
            border-radius: 7px;
            background: white;
            color: #2563eb;
            text-decoration: none;
            font-size: 12px;
            white-space: nowrap;
        }

        .save-button:hover {
            background: #eff6ff;
        }

        .applied-label {
            color: #047857;
            font-size: 12px;
            font-weight: bold;
        }

        .empty-state {
            padding: 40px 20px;
            border: 1px dashed #cbd5e1;
            border-radius: 12px;
            background: white;
            color: #64748b;
            text-align: center;
            line-height: 1.7;
        }

        .empty-state .empty-icon {
            margin-bottom: 12px;
            font-size: 36px;
        }

        .empty-state h3 {
            margin-bottom: 8px;
            color: #334155;
            font-size: 18px;
        }

        .empty-state a {
            display: inline-block;
            margin-top: 14px;
            color: #2563eb;
            text-decoration: none;
        }

        .error-message {
            margin-bottom: 20px;
            padding: 15px;
            border-radius: 8px;
            background: #fee2e2;
            color: #b91c1c;
            line-height: 1.6;
        }

        .skills-summary {
            margin-bottom: 24px;
            padding: 18px 20px;
            border: 1px solid #dbeafe;
            border-radius: 12px;
            background: #eff6ff;
        }

        .skills-summary h3 {
            margin-bottom: 10px;
            color: #1e40af;
            font-size: 15px;
        }

        .skill-chip {
            display: inline-block;
            margin: 3px 5px 3px 0;
            padding: 6px 10px;
            border-radius: 20px;
            background: white;
            color: #1d4ed8;
            font-size: 12px;
        }

        .skills-summary a {
            display: inline-block;
            margin-top: 8px;
            color: #1d4ed8;
            font-size: 13px;
            text-decoration: none;
        }

        @media (max-width: 1100px) {
            .page-content {
                padding: 20px;
            }

            .topbar {
                padding: 20px;
            }

            .job-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 1000px) {
            .sidebar {
                width: 240px;
            }

            .main {
                margin-left: 240px;
            }

            .search-form {
                grid-template-columns: 1fr;
            }

            .filter-panel {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 700px) {
            .sidebar {
                width: 240px;
            }

            .main {
                margin-left: 240px;
            }

            .page-content {
                padding: 12px;
            }

            .topbar {
                padding: 16px;
            }

            .welcome h1 {
                font-size: 21px;
            }

            .hero {
                padding: 18px;
            }

            .hero h2 {
                font-size: 21px;
            }

            .section-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .job-card {
                padding: 16px;
            }

            .job-footer {
                align-items: flex-start;
                flex-direction: column;
            }

            .job-actions {
                width: 100%;
                flex-wrap: wrap;
            }
        }
    </style>
</head>

<body>

    <?php require_once __DIR__ . "/sidebar.php"; ?>

    <main class="main">

        <header class="topbar">
            <div class="welcome">
                <h1>Xin chào, <?= e($full_name) ?>! 👋</h1>
                <p>
                    Tìm kiếm công việc phù hợp và khám phá cơ hội nghề nghiệp dành cho bạn.
                </p>
            </div>

            <div class="topbar-actions">
                <a href="notifications.php" class="notification-link" title="Thông báo">
                    ♧
                    <?php if ($unreadCount > 0): ?>
                        <span class="notification-count">
                            <?= $unreadCount > 99 ? "99+" : $unreadCount ?>
                        </span>
                    <?php endif; ?>
                </a>

                <a href="profile.php" class="profile-button">
                    Hồ sơ của tôi
                </a>
            </div>
        </header>

        <div class="page-content">

            <?php if ($error !== ""): ?>
                <div class="error-message">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <section class="hero">
                <h2>Tìm công việc phù hợp với bạn</h2>

                <p>
                    Khám phá các cơ hội việc làm mới, tìm kiếm theo từ khóa
                    và sử dụng bộ lọc để thu hẹp kết quả.
                </p>

                <form action="dashboard.php" method="GET" id="searchForm">

                    <div class="search-form">
                        <input type="text" name="q" class="search-input"
                            placeholder="Nhập vị trí, tên công ty hoặc từ khóa..." value="<?= e($keyword) ?>">

                        <input type="text" name="location" class="search-input" placeholder="Địa điểm làm việc"
                            value="<?= e($locationFilter) ?>">

                        <button type="submit" class="search-button">
                            🔍 Tìm việc
                        </button>
                    </div>

                    <div class="filter-panel">

                        <div class="filter-field">
                            <label for="type">Loại hình công việc</label>

                            <select name="type" id="type" class="filter-select">
                                <option value="">Tất cả loại hình</option>

                                <?php foreach ($employmentTypes as $type): ?>
                                    <option value="<?= e($type) ?>" <?= $typeFilter === $type ? "selected" : "" ?>>
                                        <?= e(formatEmploymentType($type)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-field">
                            <label for="salary">Mức lương</label>

                            <select name="salary" id="salary" class="filter-select">
                                <option value="">Tất cả mức lương</option>
                                <option value="under10" <?= $salaryFilter === "under10" ? "selected" : "" ?>>
                                    Dưới 10 triệu
                                </option>
                                <option value="10to15" <?= $salaryFilter === "10to15" ? "selected" : "" ?>>
                                    10 - 15 triệu
                                </option>
                                <option value="15to20" <?= $salaryFilter === "15to20" ? "selected" : "" ?>>
                                    15 - 20 triệu
                                </option>
                                <option value="over20" <?= $salaryFilter === "over20" ? "selected" : "" ?>>
                                    Trên 20 triệu
                                </option>
                            </select>
                        </div>

                        <div class="filter-field">
                            <label>Kết quả tìm kiếm</label>

                            <div style="padding: 12px 0; color: #475569; font-size: 14px;">
                                Tìm thấy
                                <strong><?= $totalFilteredJobs ?></strong>
                                việc làm
                            </div>
                        </div>

                    </div>

                    <div class="filter-actions">
                        <button type="submit" class="filter-submit">
                            Áp dụng bộ lọc
                        </button>

                        <a href="dashboard.php" class="reset-button">
                            Xóa bộ lọc
                        </a>
                    </div>

                </form>
            </section>

            <section class="stats-grid">

                <div class="stat-card">
                    <div class="stat-icon">💼</div>
                    <div>
                        <h3>Việc làm đang tuyển</h3>
                        <strong><?= $totalJobs ?></strong>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">📄</div>
                    <div>
                        <h3>Việc làm đã ứng tuyển</h3>
                        <strong><?= $applicationCount ?></strong>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">⭐</div>
                    <div>
                        <h3>Việc làm gợi ý</h3>
                        <strong><?= count($recommendedJobs) ?></strong>
                    </div>
                </div>

            </section>

            <?php if ($profile && !empty($candidateSkills)): ?>
                <section class="skills-summary">
                    <h3>🎯 Kỹ năng được dùng để gợi ý việc làm</h3>

                    <?php foreach ($candidateSkills as $skill): ?>
                        <span class="skill-chip">
                            <?= e($skill["skill_name"]) ?>
                        </span>
                    <?php endforeach; ?>

                    <br>

                    <a href="skills.php">
                        Cập nhật kỹ năng của tôi →
                    </a>
                </section>
            <?php elseif ($profile): ?>
                <section class="skills-summary">
                    <h3>💡 Hoàn thiện kỹ năng để nhận gợi ý tốt hơn</h3>
                    <p style="font-size: 13px; color: #475569; line-height: 1.7;">
                        Bạn chưa khai báo kỹ năng. Hãy bổ sung kỹ năng trong hồ sơ
                        để hệ thống có thêm thông tin đối chiếu với yêu cầu công việc.
                    </p>
                    <a href="skills.php">Thêm kỹ năng ngay →</a>
                </section>
            <?php endif; ?>

            <section class="section">
                <div class="section-header">
                    <div>
                        <h2>✨ Việc làm gợi ý cho bạn</h2>
                        <p>
                            Các công việc được sắp xếp theo mức độ phù hợp với hồ sơ của bạn.
                        </p>
                    </div>

                    <a href="recommendations.php" class="text-link">
                        Xem trang gợi ý →
                    </a>
                </div>

                <?php if (empty($recommendedJobs)): ?>

                    <div class="empty-state">
                        <div class="empty-icon">🔎</div>
                        <h3>Chưa có việc làm gợi ý</h3>
                        <p>
                            Hiện chưa có công việc phù hợp để hiển thị.
                            Bạn có thể cập nhật hồ sơ, kỹ năng hoặc xem tất cả việc làm bên dưới.
                        </p>
                        <a href="profile.php">Cập nhật hồ sơ ứng viên →</a>
                    </div>

                <?php else: ?>

                    <div class="job-grid">

                        <?php foreach ($recommendedJobs as $job): ?>
                            <?php
                            $jobId = (int) $job["id"];
                            $isApplied = in_array($jobId, $appliedJobIds, true);
                            $isSaved = in_array($jobId, $savedJobIds, true);
                            ?>

                            <article class="job-card">

                                <span class="match-score">
                                    <?= number_format((float) $job["matching_score"], 1, ',', '.') ?>% phù hợp
                                </span>

                                <div class="job-top">
                                    <div class="company-avatar">
                                        <?= e(
                                            function_exists("mb_substr")
                                            ? mb_substr(
                                                $job["company_name"] ?: "C",
                                                0,
                                                1,
                                                "UTF-8"
                                            )
                                            : substr($job["company_name"] ?: "C", 0, 1)
                                        ) ?>
                                    </div>

                                    <div class="job-heading">
                                        <h3 class="job-title">
                                            <?= e($job["title"]) ?>
                                        </h3>

                                        <div class="company-name">
                                            <?= e($job["company_name"] ?: "Nhà tuyển dụng") ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="job-info">
                                    <span class="job-tag salary">
                                        💰 <?= e(formatSalary($job["salary_min"], $job["salary_max"])) ?>
                                    </span>

                                    <span class="job-tag">
                                        📍 <?= e($job["location"] ?: "Chưa cập nhật") ?>
                                    </span>

                                    <span class="job-tag">
                                        🕒 <?= e(formatEmploymentType($job["employment_type"])) ?>
                                    </span>

                                    <?php if (!empty($job["category_name"])): ?>
                                        <span class="job-tag category">
                                            <?= e($job["category_name"]) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <p class="job-description">
                                    <?= e(shortDescription($job["description"])) ?>
                                </p>

                                <p class="job-reason">
                                    🎯 <?= e($job["matching_reason"]) ?>
                                </p>

                                <div class="job-footer">
                                    <span class="job-date">
                                        <?php if (!empty($job["created_at"])): ?>
                                            Đăng ngày <?= e(date("d/m/Y", strtotime($job["created_at"]))) ?>
                                        <?php else: ?>
                                            Việc làm đang tuyển
                                        <?php endif; ?>
                                    </span>

                                    <div class="job-actions">
                                        <?php if ($isApplied): ?>
                                            <span class="applied-label">
                                                Đã ứng tuyển
                                            </span>
                                        <?php endif; ?>

                                        <?php if ($isSaved): ?>
                                            <a href="saved_jobs.php" class="save-button">
                                                ♥ Đã lưu
                                            </a>
                                        <?php endif; ?>

                                        <a href="job_detail.php?id=<?= $jobId ?>" class="detail-button">
                                            Xem chi tiết
                                        </a>
                                    </div>
                                </div>

                            </article>
                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>
            </section>

            <section class="section">
                <div class="section-header">
                    <div>
                        <h2>💼 Tất cả việc làm</h2>
                        <p>
                            <?php if ($keyword !== "" || $locationFilter !== "" || $typeFilter !== "" || $salaryFilter !== ""): ?>
                                Kết quả theo từ khóa và bộ lọc bạn đã chọn.
                            <?php else: ?>
                                Danh sách các công việc đang được tuyển dụng.
                            <?php endif; ?>
                        </p>
                    </div>

                    <span class="text-link">
                        <?= $totalFilteredJobs ?> kết quả
                    </span>
                </div>

                <?php if (empty($jobs)): ?>

                    <div class="empty-state">
                        <div class="empty-icon">📭</div>
                        <h3>Không tìm thấy việc làm</h3>
                        <p>
                            Không có công việc phù hợp với điều kiện tìm kiếm hiện tại.
                            Hãy thử từ khóa khác hoặc xóa bộ lọc.
                        </p>
                        <a href="dashboard.php">Xem tất cả việc làm →</a>
                    </div>

                <?php else: ?>

                    <div class="job-grid">

                        <?php foreach ($jobs as $job): ?>
                            <?php
                            $jobId = (int) $job["id"];
                            $isApplied = in_array($jobId, $appliedJobIds, true);
                            $isSaved = in_array($jobId, $savedJobIds, true);
                            ?>

                            <article class="job-card">

                                <div class="job-top">
                                    <div class="company-avatar">
                                        <?= e(
                                            function_exists("mb_substr")
                                            ? mb_substr(
                                                $job["company_name"] ?: "C",
                                                0,
                                                1,
                                                "UTF-8"
                                            )
                                            : substr($job["company_name"] ?: "C", 0, 1)
                                        ) ?>
                                    </div>

                                    <div class="job-heading">
                                        <h3 class="job-title">
                                            <?= e($job["title"]) ?>
                                        </h3>

                                        <div class="company-name">
                                            <?= e($job["company_name"] ?: "Nhà tuyển dụng") ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="job-info">
                                    <span class="job-tag salary">
                                        💰 <?= e(formatSalary($job["salary_min"], $job["salary_max"])) ?>
                                    </span>

                                    <span class="job-tag">
                                        📍 <?= e($job["location"] ?: "Chưa cập nhật") ?>
                                    </span>

                                    <span class="job-tag">
                                        🕒 <?= e(formatEmploymentType($job["employment_type"])) ?>
                                    </span>

                                    <?php if (!empty($job["category_name"])): ?>
                                        <span class="job-tag category">
                                            <?= e($job["category_name"]) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <p class="job-description">
                                    <?= e(shortDescription($job["description"])) ?>
                                </p>

                                <div class="job-footer">
                                    <span class="job-date">
                                        <?php if (!empty($job["created_at"])): ?>
                                            Đăng ngày <?= e(date("d/m/Y", strtotime($job["created_at"]))) ?>
                                        <?php else: ?>
                                            Việc làm đang tuyển
                                        <?php endif; ?>
                                    </span>

                                    <div class="job-actions">
                                        <?php if ($isApplied): ?>
                                            <span class="applied-label">
                                                Đã ứng tuyển
                                            </span>
                                        <?php endif; ?>

                                        <?php if ($isSaved): ?>
                                            <a href="saved_jobs.php" class="save-button">
                                                ♥ Đã lưu
                                            </a>
                                        <?php endif; ?>

                                        <a href="job_detail.php?id=<?= $jobId ?>" class="detail-button">
                                            Xem chi tiết
                                        </a>
                                    </div>
                                </div>

                            </article>
                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>
            </section>

        </div>
    </main>

</body>

</html>
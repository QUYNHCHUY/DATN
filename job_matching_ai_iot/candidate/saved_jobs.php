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
$full_name = $_SESSION["full_name"] ?? "Người tìm việc";

function escape_html($value)
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

$stmt = $conn->prepare("
    SELECT TOP 1 id
    FROM candidate_profiles
    WHERE user_id = ?
");
$stmt->execute([$user_id]);

$candidate_id = $stmt->fetchColumn();

if (empty($_SESSION["saved_jobs_token"])) {
    $_SESSION["saved_jobs_token"] = bin2hex(random_bytes(32));
}

$error = "";
$success = isset($_GET["removed"])
    ? "Đã bỏ lưu việc làm thành công!"
    : "";

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["remove_job"])
) {

    $token = $_POST["csrf_token"] ?? "";
    $job_id = filter_input(
        INPUT_POST,
        "job_id",
        FILTER_VALIDATE_INT
    );

    if (!hash_equals($_SESSION["saved_jobs_token"], $token)) {
        $error = "Yêu cầu không hợp lệ.";
    } elseif (!$candidate_id || !$job_id) {
        $error = "Thông tin ứng viên hoặc việc làm không hợp lệ.";
    } else {
        try {
            $stmt = $conn->prepare("
                DELETE FROM saved_jobs
                WHERE candidate_id = ?
                  AND job_id = ?
            ");

            $stmt->execute([$candidate_id, $job_id]);

            header("Location: saved_jobs.php?removed=1");
            exit;

        } catch (PDOException $e) {
            $error = "Có lỗi khi bỏ lưu việc làm.";
        }
    }
}

$saved_jobs = [];

if ($candidate_id) {
    try {
        $stmt = $conn->prepare("
            SELECT
                sj.id AS saved_id,
                sj.job_id,
                sj.created_at
            FROM saved_jobs sj
            WHERE sj.candidate_id = ?
            ORDER BY sj.created_at DESC, sj.id DESC
        ");

        $stmt->execute([$candidate_id]);
        $saved_jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        $error = "Không thể tải danh sách việc làm đã lưu.";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Việc làm đã lưu - Job Matching</title>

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
            top: 0;
            left: 0;
            width: 240px;
            height: 100vh;
            background: #1565c0;
            padding: 25px 15px;
            color: white;
            overflow-y: auto;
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
            padding: 15px 30px;
            border-bottom: 1px solid #e5e5e5;
        }

        .header h2 {
            font-size: 22px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .avatar {
            width: 40px;
            height: 40px;
            background: #1565c0;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .content {
            padding: 30px;
        }

        .welcome {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .welcome h1 {
            color: #1565c0;
            margin-bottom: 10px;
        }

        .welcome p {
            color: #777;
        }

        .job-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 18px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .job-card h3 {
            color: #1565c0;
            margin-bottom: 15px;
        }

        .job-card p {
            margin-bottom: 12px;
            color: #555;
        }

        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 18px;
        }

        .btn {
            display: inline-block;
            padding: 11px 16px;
            border: none;
            border-radius: 6px;
            background: #1565c0;
            color: white;
            text-decoration: none;
            font-size: 14px;
            cursor: pointer;
        }

        .btn:hover {
            background: #0d47a1;
        }

        .btn-danger {
            background: #dc3545;
        }

        .btn-danger:hover {
            background: #b02a37;
        }

        .empty {
            background: white;
            border-radius: 10px;
            padding: 45px 25px;
            text-align: center;
            color: #777;
        }

        .empty h3 {
            margin-bottom: 12px;
            color: #333;
        }

        .empty p {
            margin-bottom: 18px;
        }

        .notice {
            padding: 14px 18px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .success {
            background: #e8f5e9;
            color: #256029;
        }

        .error {
            background: #ffebee;
            color: #b71c1c;
        }

        @media (max-width: 800px) {
            .sidebar {
                width: 190px;
            }

            .main {
                margin-left: 190px;
            }

            .content {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

    <?php require_once __DIR__ . "/sidebar.php"; ?>

    <div class="main">

        <div class="header">

            <h2>Việc làm đã lưu</h2>

            <div class="user-info">
                <div class="avatar">
                    <?= escape_html(
                        function_exists("mb_substr")
                        ? mb_substr($full_name, 0, 1, "UTF-8")
                        : substr($full_name, 0, 1)
                    ) ?>
                </div>

                <span><?= escape_html($full_name) ?></span>
            </div>

        </div>

        <div class="content">

            <div class="welcome">
                <h1>💼 Việc làm đã lưu</h1>
                <p>
                    Danh sách những công việc bạn đã lưu
                    để xem lại và ứng tuyển.
                </p>
            </div>

            <?php if ($success): ?>
                <div class="notice success">
                    <?= escape_html($success) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="notice error">
                    <?= escape_html($error) ?>
                </div>
            <?php endif; ?>

            <?php if (!$candidate_id): ?>

                <div class="empty">
                    <h3>Bạn chưa có hồ sơ ứng viên</h3>
                    <p>Vui lòng tạo hồ sơ để sử dụng chức năng lưu việc làm.</p>

                    <a href="profile.php" class="btn">
                        Tạo hồ sơ
                    </a>
                </div>

            <?php elseif (empty($saved_jobs)): ?>

                <div class="empty">
                    <h3>Chưa có việc làm nào được lưu</h3>

                    <p>
                        Hãy tìm kiếm và lưu những việc làm
                        bạn quan tâm.
                    </p>

                    <a href="jobs.php" class="btn">
                        🔎 Tìm kiếm việc làm
                    </a>
                </div>

            <?php else: ?>

                <?php foreach ($saved_jobs as $job): ?>

                    <div class="job-card">

                        <h3>
                            Việc làm #<?= (int) $job["job_id"] ?>
                        </h3>

                        <p>
                            <strong>Mã việc làm:</strong>
                            <?= (int) $job["job_id"] ?>
                        </p>

                        <p>
                            <strong>Ngày lưu:</strong>
                            <?= escape_html($job["created_at"]) ?>
                        </p>

                        <div class="actions">

                            <a href="job_detail.php?id=<?= (int) $job["job_id"] ?>" class="btn">
                                Xem chi tiết
                            </a>

                            <form method="POST" onsubmit="return confirm('Bạn có chắc muốn bỏ lưu việc làm này?');">

                                <input type="hidden" name="csrf_token"
                                    value="<?= escape_html($_SESSION["saved_jobs_token"]) ?>">

                                <input type="hidden" name="job_id" value="<?= (int) $job["job_id"] ?>">

                                <button type="submit" name="remove_job" value="1" class="btn btn-danger">
                                    Bỏ lưu
                                </button>

                            </form>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>
    </div>

</body>

</html>
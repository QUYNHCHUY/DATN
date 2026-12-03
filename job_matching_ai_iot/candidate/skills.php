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

$message = "";
$message_type = "";


$stmt = $conn->prepare("
    SELECT TOP 1 id
    FROM candidate_profiles
    WHERE user_id = ?
    
");
$stmt->execute([$user_id]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profile) {
    die("
        <h2>Bạn chưa tạo hồ sơ ứng viên.</h2>
        <p>Vui lòng tạo hồ sơ trước khi thêm kỹ năng.</p>
        <a href='profile.php'>Tạo hồ sơ</a>
    ");
}

$candidate_id = (int) $profile["id"];

// Xử lý thêm hoặc cập nhật kỹ năng
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $skill_id = filter_input(INPUT_POST, "skill_id", FILTER_VALIDATE_INT);
    $level = $_POST["level"] ?? "basic";

    $allowed_levels = ["basic", "intermediate", "advanced"];

    if (!$skill_id || $skill_id < 1) {
        $message = "Vui lòng chọn kỹ năng.";
        $message_type = "error";
    } elseif (!in_array($level, $allowed_levels, true)) {
        $message = "Mức độ kỹ năng không hợp lệ.";
        $message_type = "error";
    } else {
        $stmt = $conn->prepare("
            SELECT TOP 1 id
            FROM skills
            WHERE id = ?
        ");
        $stmt->execute([$skill_id]);
        $valid_skill = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$valid_skill) {
            $message = "Kỹ năng được chọn không tồn tại.";
            $message_type = "error";
        } else {
            $stmt = $conn->prepare("
                SELECT TOP 1 id
                FROM candidate_skills
                WHERE candidate_id = ?
                  AND skill_id = ?
            ");
            $stmt->execute([$candidate_id, $skill_id]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $stmt = $conn->prepare("
                    UPDATE candidate_skills
                    SET level = ?
                    WHERE candidate_id = ?
                      AND skill_id = ?
                ");
                $stmt->execute([
                    $level,
                    $candidate_id,
                    $skill_id
                ]);

                $message = "Đã cập nhật mức độ kỹ năng.";
                $message_type = "success";
            } else {
                $stmt = $conn->prepare("
                    INSERT INTO candidate_skills (
                        candidate_id,
                        skill_id,
                        level
                    )
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([
                    $candidate_id,
                    $skill_id,
                    $level
                ]);

                $message = "Đã thêm kỹ năng thành công.";
                $message_type = "success";
            }
        }
    }
}

// Xử lý xóa kỹ năng
if (isset($_GET["delete"])) {
    $candidate_skill_id = filter_input(
        INPUT_GET,
        "delete",
        FILTER_VALIDATE_INT
    );

    if ($candidate_skill_id && $candidate_skill_id > 0) {
        $stmt = $conn->prepare("
            DELETE FROM candidate_skills
            WHERE id = ?
              AND candidate_id = ?
        ");
        $stmt->execute([
            $candidate_skill_id,
            $candidate_id
        ]);
    }

    header("Location: skills.php");
    exit;
}

// Lấy danh sách kỹ năng có trong hệ thống
$stmt = $conn->query("
    SELECT id, skill_name
    FROM skills
    ORDER BY skill_name ASC
");
$skills = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy danh sách kỹ năng của ứng viên
$stmt = $conn->prepare("
    SELECT
        cs.id,
        s.skill_name,
        cs.level
    FROM candidate_skills cs
    INNER JOIN skills s ON cs.skill_id = s.id
    WHERE cs.candidate_id = ?
    ORDER BY s.skill_name ASC
");
$stmt->execute([$candidate_id]);
$candidate_skills = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->prepare("
    SELECT Top 1 full_name
    FROM users
    WHERE id = ?
");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$full_name = $user["full_name"] ?? "Người dùng";

if (function_exists("mb_substr")) {
    $initial = mb_substr($full_name, 0, 1, "UTF-8");
    $initial = function_exists("mb_strtoupper")
        ? mb_strtoupper($initial, "UTF-8")
        : strtoupper($initial);
} else {
    $initial = strtoupper(substr($full_name, 0, 1));
}

// Hàm hiển thị dữ liệu an toàn
function e($value)
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kỹ năng của tôi</title>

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

        /* Menu bên trái dùng chung */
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

        /* Nội dung chính */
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
            flex-shrink: 0;
        }

        .content {
            padding: 30px;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .card h1 {
            color: #1565c0;
            margin-bottom: 8px;
        }

        .card h2 {
            margin-bottom: 20px;
        }

        .description {
            color: #666;
            margin-bottom: 25px;
            line-height: 1.6;
        }

        .message {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .success {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .error {
            background: #ffebee;
            color: #c62828;
        }

        .form-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto;
            gap: 15px;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .form-group label {
            font-weight: bold;
            margin-bottom: 7px;
        }

        select {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
            background: white;
        }

        .btn {
            padding: 11px 20px;
            background: #1565c0;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn:hover {
            background: #0d47a1;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 14px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        th {
            background: #f5f7fa;
        }

        .delete {
            color: #c62828;
            text-decoration: none;
        }

        .delete:hover {
            text-decoration: underline;
        }

        .empty {
            color: #777;
            padding: 10px 0;
        }

        .back {
            color: #1565c0;
            text-decoration: none;
        }

        .back:hover {
            text-decoration: underline;
        }

        @media (max-width: 1000px) {
            .form-row {
                grid-template-columns: 1fr 1fr;
            }

            .form-row .btn {
                grid-column: 1 / -1;
            }
        }

        /* Giữ menu cố định cùng chiều rộng với Dashboard */
        @media (max-width: 700px) {
            .sidebar {
                width: 240px;
            }

            .main {
                margin-left: 240px;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .form-row .btn {
                grid-column: auto;
            }

            .header {
                padding: 15px;
            }

            .header h2 {
                font-size: 18px;
            }

            .content {
                padding: 15px;
            }

            .card {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

    <?php require_once __DIR__ . "/sidebar.php"; ?>

    <div class="main">

        <div class="header">
            <h2>Kỹ năng của tôi</h2>

            <div class="user-info">
                <div class="avatar">
                    <?= e($initial) ?>
                </div>

                <span><?= e($full_name) ?></span>
            </div>
        </div>

        <div class="content">

            <div class="card">
                <h1>Kỹ năng của tôi</h1>

                <p class="description">
                    Thêm các kỹ năng bạn đang có để hệ thống
                    có thể đánh giá và gợi ý việc làm phù hợp.
                </p>

                <?php if ($message !== ""): ?>
                    <div class="message <?= e($message_type) ?>">
                        <?= e($message) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="skills.php">
                    <div class="form-row">

                        <div class="form-group">
                            <label for="skill_id">Kỹ năng</label>

                            <select name="skill_id" id="skill_id" required>
                                <option value="">-- Chọn kỹ năng --</option>

                                <?php foreach ($skills as $skill): ?>
                                    <option value="<?= (int) $skill["id"] ?>">
                                        <?= e($skill["skill_name"]) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="level">Mức độ</label>

                            <select name="level" id="level">
                                <option value="basic">Cơ bản</option>
                                <option value="intermediate">Trung bình</option>
                                <option value="advanced">Nâng cao</option>
                            </select>
                        </div>

                        <button type="submit" class="btn">
                            + Thêm kỹ năng
                        </button>

                    </div>
                </form>
            </div>

            <div class="card">
                <h2>Kỹ năng đã thêm</h2>

                <?php if (count($candidate_skills) === 0): ?>

                    <p class="empty">
                        Bạn chưa thêm kỹ năng nào.
                    </p>

                <?php else: ?>

                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>STT</th>
                                    <th>Kỹ năng</th>
                                    <th>Mức độ</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php $stt = 1; ?>

                                <?php foreach ($candidate_skills as $item): ?>
                                    <tr>
                                        <td><?= $stt++ ?></td>

                                        <td>
                                            <?= e($item["skill_name"]) ?>
                                        </td>

                                        <td>
                                            <?php
                                            switch ($item["level"]) {
                                                case "basic":
                                                    echo "Cơ bản";
                                                    break;

                                                case "intermediate":
                                                    echo "Trung bình";
                                                    break;

                                                case "advanced":
                                                    echo "Nâng cao";
                                                    break;

                                                default:
                                                    echo "Chưa xác định";
                                                    break;
                                            }
                                            ?>
                                        </td>

                                        <td>
                                            <a class="delete" href="skills.php?delete=<?= (int) $item["id"] ?>"
                                                onclick="return confirm('Bạn có chắc muốn xóa kỹ năng này?');">
                                                Xóa
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                <?php endif; ?>

                <br>

                <a href="dashboard.php" class="back">
                    ← Quay lại Dashboard
                </a>
            </div>

        </div>
    </div>

</body>

</html>
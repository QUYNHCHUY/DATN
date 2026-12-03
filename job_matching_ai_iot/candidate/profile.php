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

// CSRF token dùng cho form tải ảnh và CV
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Nhận thông báo từ chức năng tải ảnh/CV
$uploadMessages = $_SESSION["upload_messages"] ?? [];
$uploadErrors = $_SESSION["upload_errors"] ?? [];

unset(
    $_SESSION["upload_messages"],
    $_SESSION["upload_errors"]
);

$stmt = $conn->prepare("
    SELECT TOP 1 full_name, email, phone
    FROM users
    WHERE id = ?
");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

$stmt = $conn->prepare("
    SELECT TOP 1 *
    FROM candidate_profiles
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $date_of_birth = $_POST["date_of_birth"] ?? null;
    $gender = $_POST["gender"] ?? null;
    $address = trim($_POST["address"] ?? "");
    $city = trim($_POST["city"] ?? "");
    $education = trim($_POST["education"] ?? "");
    $experience = trim($_POST["experience"] ?? "");
    $desired_position = trim($_POST["desired_position"] ?? "");
    $desired_salary = ($_POST["desired_salary"] ?? "") !== ""
        ? $_POST["desired_salary"]
        : null;
    $desired_industry = trim($_POST["desired_industry"] ?? "");
    $desired_location = trim($_POST["desired_location"] ?? "");
    $introduction = trim($_POST["introduction"] ?? "");

    if ($desired_position === "") {
        $message = "Vui lòng nhập vị trí công việc mong muốn.";
        $message_type = "error";
    } else {

        $stmt = $conn->prepare("
            SELECT TOP 1 id
            FROM candidate_profiles
            WHERE user_id = ?
        ");
        $stmt->execute([$user_id]);
        $existing_profile = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing_profile) {

            $profile_id = $existing_profile["id"];

            $sql = "
                UPDATE candidate_profiles
                SET
                    date_of_birth = ?,
                    gender = ?,
                    address = ?,
                    city = ?,
                    education = ?,
                    experience = ?,
                    desired_position = ?,
                    desired_salary = ?,
                    desired_industry = ?,
                    desired_location = ?,
                    introduction = ?
                WHERE id = ?
            ";

            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $date_of_birth,
                $gender,
                $address,
                $city,
                $education,
                $experience,
                $desired_position,
                $desired_salary,
                $desired_industry,
                $desired_location,
                $introduction,
                $profile_id
            ]);

        } else {

            $sql = "
                INSERT INTO candidate_profiles (
                    user_id,
                    date_of_birth,
                    gender,
                    address,
                    city,
                    education,
                    experience,
                    desired_position,
                    desired_salary,
                    desired_industry,
                    desired_location,
                    introduction
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";

            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $user_id,
                $date_of_birth,
                $gender,
                $address,
                $city,
                $education,
                $experience,
                $desired_position,
                $desired_salary,
                $desired_industry,
                $desired_location,
                $introduction
            ]);
        }

        $message = "Lưu hồ sơ thành công!";
        $message_type = "success";

        $stmt = $conn->prepare("
            SELECT TOP 1 *
            FROM candidate_profiles
            WHERE user_id = ?
        ");
        $stmt->execute([$user_id]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }
}

$avatarPath = $profile["avatar"] ?? "";
$avatarUrl = "";

if (
    $avatarPath !== "" &&
    strpos($avatarPath, "uploads/avatars/") === 0 &&
    basename($avatarPath) === substr(
        $avatarPath,
        strlen("uploads/avatars/")
    )
) {
    $avatarUrl = "../" . $avatarPath;
}

// Đường dẫn CV đã lưu
$cvPath = $profile["cv_file"] ?? "";
$cvUrl = "";

if (
    $cvPath !== "" &&
    strpos($cvPath, "uploads/cv/") === 0 &&
    basename($cvPath) === substr(
        $cvPath,
        strlen("uploads/cv/")
    )
) {
    $cvUrl = "../" . $cvPath;
}

$initial = function_exists("mb_substr")
    ? mb_substr($user["full_name"], 0, 1, "UTF-8")
    : substr($user["full_name"], 0, 1);

?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hồ sơ của tôi</title>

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

        /* SIDEBAR */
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

        .menu a:hover {
            background: rgba(255, 255, 255, 0.15);
        }

        .menu a.active {
            background: rgba(255, 255, 255, 0.2);
        }

        /* MAIN */
        .main {
            margin-left: 240px;
            min-height: 100vh;
        }

        /* HEADER */
        .header {
            min-height: 70px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 30px;
            border-bottom: 1px solid #e5e5e5;
            gap: 15px;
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
            width: 42px;
            height: 42px;
            background: #1565c0;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            overflow: hidden;
            flex-shrink: 0;
        }

        .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* CONTENT */
        .content {
            padding: 30px;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .card h1 {
            color: #1565c0;
            margin-bottom: 8px;
        }

        .description {
            color: #666;
            margin-bottom: 25px;
            line-height: 1.6;
        }

        /* MESSAGE */
        .message {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .message.success {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .message.error {
            background: #ffebee;
            color: #c62828;
        }

        /* AVATAR AND CV */
        .profile-files {
            border: 1px solid #e0e7ef;
            border-radius: 10px;
            padding: 22px;
            margin-bottom: 28px;
            background: #fbfdff;
        }

        .profile-files h2 {
            color: #1565c0;
            font-size: 20px;
            margin-bottom: 8px;
        }

        .files-description {
            color: #666;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .file-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }

        .file-box {
            min-width: 0;
        }

        .file-box label {
            display: block;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #dbeafe;
            display: block;
            margin-bottom: 12px;
        }

        .no-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: #1565c0;
            color: white;
            font-size: 34px;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 12px;
        }

        .file-input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            background: white;
            margin-bottom: 10px;
        }

        .file-help {
            font-size: 13px;
            color: #666;
            line-height: 1.5;
        }

        .cv-status {
            padding: 12px;
            background: white;
            border: 1px solid #e0e7ef;
            border-radius: 6px;
            margin-bottom: 12px;
            overflow-wrap: anywhere;
        }

        .cv-status a {
            color: #1565c0;
            font-weight: bold;
        }

        .btn-upload {
            margin-top: 20px;
            padding: 12px 22px;
            background: #16834a;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 15px;
            cursor: pointer;
        }

        .btn-upload:hover {
            background: #116738;
        }

        /* FORM */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-group label {
            font-weight: bold;
            margin-bottom: 7px;
            color: #444;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
            font-family: Arial, sans-serif;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #1565c0;
        }

        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }

        .required {
            color: red;
        }

        .btn-save {
            margin-top: 25px;
            padding: 12px 25px;
            background: #1565c0;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
        }

        .btn-save:hover {
            background: #0d47a1;
        }

        .back {
            display: inline-block;
            margin-top: 15px;
            color: #1565c0;
            text-decoration: none;
        }

        @media (max-width: 1000px) {
            .file-grid {
                grid-template-columns: 1fr;
            }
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

            .card {
                padding: 20px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }

            .header {
                padding: 12px 15px;
            }

            .header h2 {
                font-size: 18px;
            }
        }

        @media (max-width: 550px) {
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
            }

            .main {
                margin-left: 0;
            }
        }

        .btn-change-avatar {
            display: inline-block;
            padding: 10px 16px;
            background: #1565c0;
            color: white !important;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .btn-change-avatar:hover {
            background: #0d47a1;
        }
    </style>
</head>


<script>
    document.getElementById("avatar").addEventListener("change", function () {
        const filename = document.getElementById("avatar-filename");

        if (this.files.length > 0) {
            filename.textContent = "Ảnh mới: " + this.files[0].name;
        } else {
            filename.textContent = "Chưa chọn ảnh mới";
        }
    });
</script>


<body>

    <?php require_once __DIR__ . "/sidebar.php"; ?>

    <div class="main">

        <div class="header">
            <h2>Hồ sơ của tôi</h2>

            <div class="user-info">
                <div class="avatar">
                    <?php if ($avatarUrl !== ""): ?>
                        <img src="<?php echo htmlspecialchars($avatarUrl); ?>" alt="Ảnh đại diện">
                    <?php else: ?>
                        <?php echo htmlspecialchars($initial); ?>
                    <?php endif; ?>
                </div>

                <span>
                    <?php echo htmlspecialchars($user["full_name"]); ?>
                </span>
            </div>
        </div>

        <div class="content">
            <div class="card">

                <h1>Hồ sơ ứng viên</h1>

                <p class="description">
                    Cập nhật thông tin hồ sơ để hệ thống có thể tìm kiếm
                    và gợi ý việc làm phù hợp.
                </p>

                <?php if ($message !== ""): ?>
                    <div class="message <?php echo htmlspecialchars($message_type); ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <?php foreach ($uploadMessages as $uploadMessage): ?>
                    <div class="message success">
                        <?php echo htmlspecialchars($uploadMessage); ?>
                    </div>
                <?php endforeach; ?>

                <?php foreach ($uploadErrors as $uploadError): ?>
                    <div class="message error">
                        <?php echo htmlspecialchars($uploadError); ?>
                    </div>
                <?php endforeach; ?>

                <!-- FORM TẢI ẢNH ĐẠI DIỆN VÀ CV -->
                <div class="profile-files">

                    <h2>Ảnh đại diện và CV</h2>

                    <p class="files-description">
                        Cập nhật ảnh đại diện và tải CV để nhà tuyển dụng
                        có thêm thông tin về bạn.
                    </p>

                    <form method="POST" action="upload_profile_files.php" enctype="multipart/form-data">

                        <input type="hidden" name="csrf_token"
                            value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                        <div class="file-grid">

                            <div class="file-box">
                                <label>Ảnh đại diện hiện tại</label>

                                <?php if ($avatarUrl !== ""): ?>
                                    <img class="profile-avatar" src="<?php echo htmlspecialchars($avatarUrl); ?>"
                                        alt="Ảnh đại diện hiện tại">
                                <?php else: ?>
                                    <div class="no-avatar">
                                        <?php echo htmlspecialchars($initial); ?>
                                    </div>
                                <?php endif; ?>

                                <label for="avatar">Chọn ảnh mới</label>


                                <input class="file-input" type="file" id="avatar" name="avatar"
                                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" hidden>

                                <label for="avatar" class="btn-change-avatar">
                                    📷 Thay đổi ảnh đại diện
                                </label>

                                <p id="avatar-filename" class="file-help">
                                    Chưa chọn ảnh mới
                                </p>


                                <p class="file-help">
                                    Định dạng JPG, JPEG, PNG hoặc WEBP.
                                    Dung lượng tối đa 2 MB.
                                </p>
                            </div>

                            <div class="file-box">
                                <label>CV của bạn</label>

                                <div class="cv-status">
                                    <?php if ($cvPath !== ""): ?>
                                        <p>CV đã được tải lên.</p>
                                        <p>
                                            Tên file:
                                            <?php
                                            echo htmlspecialchars(
                                                basename($cvPath)
                                            );
                                            ?>
                                        </p>
                                        <p>

                                            <a href="<?php echo htmlspecialchars($cvUrl); ?>" target="_blank"
                                                rel="noopener noreferrer">
                                                Xem hoặc tải CV
                                            </a>

                                            <?php if ($cvUrl !== ""): ?>
                                                <button type="submit" formaction="delete_cv.php" formmethod="POST"
                                                    formnovalidate
                                                    onclick="return confirm('Bạn có chắc chắn muốn xóa CV hiện tại không?');"
                                                    style="
            display: block;
            margin-top: 12px;
            padding: 9px 14px;
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        ">
                                                    🗑️ Xóa CV
                                                </button>
                                            <?php endif; ?>

                                        </p>
                                    <?php else: ?>
                                        <p>Bạn chưa tải CV lên.</p>
                                    <?php endif; ?>
                                </div>

                                <label for="cv_file">Chọn CV mới</label>

                                <input class="file-input" type="file" id="cv_file" name="cv_file"
                                    accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document">

                                <p class="file-help">
                                    Định dạng PDF hoặc DOCX.
                                    Dung lượng tối đa 5 MB.
                                </p>
                            </div>

                        </div>

                        <button type="submit" class="btn-upload">
                            Tải ảnh và CV lên
                        </button>

                    </form>
                </div>

                <!-- FORM LƯU THÔNG TIN HỒ SƠ -->
                <h2 style="color:#1565c0; margin-bottom:20px;">
                    Thông tin cá nhân
                </h2>

                <form method="POST">

                    <div class="form-grid">

                        <div class="form-group">
                            <label>Ngày sinh</label>

                            <input type="date" name="date_of_birth" value="<?php
                            echo htmlspecialchars(
                                $profile["date_of_birth"] ?? ""
                            );
                            ?>">
                        </div>

                        <div class="form-group">
                            <label>Giới tính</label>


                            <select name="gender" id="gender">
                                <option value="">-- Chọn giới tính --</option>

                                <option value="Nam" <?= (($profile["gender"] ?? "") === "Nam") ? "selected" : "" ?>>
                                    Nam
                                </option>

                                <option value="Nữ" <?= (($profile["gender"] ?? "") === "Nữ") ? "selected" : "" ?>>
                                    Nữ
                                </option>

                                <option value="Khác" <?= (($profile["gender"] ?? "") === "Khác") ? "selected" : "" ?>>
                                    Khác
                                </option>
                            </select>

                        </div>

                        <div class="form-group">
                            <label>Địa chỉ</label>

                            <input type="text" name="address" placeholder="Nhập địa chỉ" value="<?php
                            echo htmlspecialchars(
                                $profile["address"] ?? ""
                            );
                            ?>">
                        </div>

                        <div class="form-group">
                            <label>Thành phố</label>

                            <input type="text" name="city" placeholder="Ví dụ: TP.HCM" value="<?php
                            echo htmlspecialchars(
                                $profile["city"] ?? ""
                            );
                            ?>">
                        </div>

                        <div class="form-group full">
                            <label>Trình độ học vấn</label>

                            <input type="text" name="education" placeholder="Ví dụ: Đại học - Công nghệ thông tin"
                                value="<?php
                                echo htmlspecialchars(
                                    $profile["education"] ?? ""
                                );
                                ?>">
                        </div>

                        <div class="form-group full">
                            <label>Kinh nghiệm làm việc</label>

                            <textarea name="experience" placeholder="Mô tả kinh nghiệm làm việc..."><?php
                            echo htmlspecialchars(
                                $profile["experience"] ?? ""
                            );
                            ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>
                                Vị trí công việc mong muốn
                                <span class="required">*</span>
                            </label>

                            <input type="text" name="desired_position" placeholder="Ví dụ: Lập trình viên PHP" value="<?php
                            echo htmlspecialchars(
                                $profile["desired_position"] ?? ""
                            );
                            ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Mức lương mong muốn</label>

                            <input type="number" name="desired_salary" placeholder="Ví dụ: 12000000" min="0" value="<?php
                            echo htmlspecialchars(
                                $profile["desired_salary"] ?? ""
                            );
                            ?>">
                        </div>

                        <div class="form-group">
                            <label>Ngành nghề mong muốn</label>

                            <input type="text" name="desired_industry" placeholder="Ví dụ: Công nghệ thông tin" value="<?php
                            echo htmlspecialchars(
                                $profile["desired_industry"] ?? ""
                            );
                            ?>">
                        </div>

                        <div class="form-group">
                            <label>Địa điểm làm việc mong muốn</label>

                            <input type="text" name="desired_location" placeholder="Ví dụ: TP.HCM" value="<?php
                            echo htmlspecialchars(
                                $profile["desired_location"] ?? ""
                            );
                            ?>">
                        </div>

                        <div class="form-group full">
                            <label>Giới thiệu bản thân</label>

                            <textarea name="introduction" placeholder="Giới thiệu ngắn gọn về bản thân..."><?php
                            echo htmlspecialchars(
                                $profile["introduction"] ?? ""
                            );
                            ?></textarea>
                        </div>

                    </div>

                    <button type="submit" class="btn-save">
                        💾 Lưu hồ sơ
                    </button>

                </form>

                <a href="dashboard.php" class="back">
                    ← Quay lại Dashboard
                </a>

            </div>
        </div>

    </div>

</body>

</html>
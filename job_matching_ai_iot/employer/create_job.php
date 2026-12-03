<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "employer") {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$message = "";
$error = "";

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

$sqlCategory = "
    SELECT id, category_name
    FROM job_categories
    WHERE status = 'active'
    ORDER BY category_name ASC
";

$stmtCategory = $conn->prepare($sqlCategory);
$stmtCategory->execute();
$categories = $stmtCategory->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $title = trim($_POST["title"] ?? "");
    $category_id = $_POST["category_id"] ?? "";
    $description = trim($_POST["description"] ?? "");
    $requirements = trim($_POST["requirements"] ?? "");
    $benefits = trim($_POST["benefits"] ?? "");
    $location = trim($_POST["location"] ?? "");
    $salary_min = $_POST["salary_min"] !== "" ? $_POST["salary_min"] : null;
    $salary_max = $_POST["salary_max"] !== "" ? $_POST["salary_max"] : null;
    $employment_type = $_POST["employment_type"] ?? "";
    $experience_required = trim($_POST["experience_required"] ?? "");
    $deadline = $_POST["deadline"] ?? "";

    if ($title === "") {
        $error = "Vui lòng nhập tên công việc.";
    } elseif ($category_id === "") {
        $error = "Vui lòng chọn danh mục công việc.";
    } elseif ($description === "") {
        $error = "Vui lòng nhập mô tả công việc.";
    } elseif ($requirements === "") {
        $error = "Vui lòng nhập yêu cầu công việc.";
    } elseif ($location === "") {
        $error = "Vui lòng nhập địa điểm làm việc.";
    } elseif ($employment_type === "") {
        $error = "Vui lòng chọn hình thức làm việc.";
    } elseif ($deadline === "") {
        $error = "Vui lòng chọn hạn nộp hồ sơ.";
    } elseif ($salary_min !== null && $salary_max !== null && $salary_min > $salary_max) {
        $error = "Mức lương tối thiểu không được lớn hơn mức lương tối đa.";
    } else {

        $sql = "
            INSERT INTO jobs (
                employer_id,
                category_id,
                title,
                description,
                requirements,
                benefits,
                location,
                salary_min,
                salary_max,
                employment_type,
                experience_required,
                deadline,
                status
            )
            VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'published'
            )
        ";

        try {

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                $employer_id,
                $category_id,
                $title,
                $description,
                $requirements,
                $benefits,
                $location,
                $salary_min,
                $salary_max,
                $employment_type,
                $experience_required,
                $deadline
            ]);

            $message = "Đăng tin tuyển dụng thành công!";

            $title = "";
            $category_id = "";
            $description = "";
            $requirements = "";
            $benefits = "";
            $location = "";
            $salary_min = "";
            $salary_max = "";
            $employment_type = "";
            $experience_required = "";
            $deadline = "";

        } catch (PDOException $e) {

            $error = "Có lỗi xảy ra khi đăng tin: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Đăng tin tuyển dụng</title>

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
            width: 90%;
            max-width: 1000px;
            margin: 40px auto;
        }

        .header {
            background: #2563eb;
            color: white;
            padding: 25px 30px;
            border-radius: 12px 12px 0 0;
        }

        .header h1 {
            margin-bottom: 8px;
            font-size: 25px;
        }

        .header p {
            font-size: 14px;
            opacity: 0.95;
        }

        .form-container {
            background: white;
            padding: 30px;
            border-radius: 0 0 12px 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .message {
            background: #dcfce7;
            color: #166534;
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 14px;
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
        }

        .required {
            color: red;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 7px;
            font-size: 14px;
            outline: none;
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: #2563eb;
        }

        textarea {
            min-height: 130px;
            resize: vertical;
        }

        .row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .salary-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .button-group {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }

        .btn {
            border: none;
            padding: 13px 22px;
            border-radius: 7px;
            cursor: pointer;
            font-size: 15px;
            text-decoration: none;
            display: inline-block;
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

        .note {
            font-size: 13px;
            color: #6b7280;
            margin-top: 6px;
        }

        @media (max-width: 700px) {
            .row,
            .salary-row {
                grid-template-columns: 1fr;
            }

            .container {
                width: 95%;
                margin: 20px auto;
            }

            .form-container {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Đăng tin tuyển dụng</h1>
        <p>
            Công ty:
            <strong>
                <?= htmlspecialchars($employer["company_name"]) ?>
            </strong>
        </p>
    </div>

    <div class="form-container">

        <?php if ($message !== ""): ?>
            <div class="message">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>
                    Tên công việc <span class="required">*</span>
                </label>

                <input
                    type="text"
                    name="title"
                    placeholder="Ví dụ: Nhân viên kinh doanh"
                    value="<?= htmlspecialchars($title ?? '') ?>"
                    required
                >
            </div>

            <div class="row">

                <div class="form-group">
                    <label>
                        Danh mục công việc <span class="required">*</span>
                    </label>

                    <select name="category_id" required>

                        <option value="">
                            -- Chọn danh mục --
                        </option>

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?= $category["id"] ?>"
                                <?= (($category_id ?? '') == $category["id"]) ? "selected" : "" ?>
                            >
                                <?= htmlspecialchars($category["category_name"]) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>


                <div class="form-group">
                    <label>
                        Hình thức làm việc <span class="required">*</span>
                    </label>

                    <select name="employment_type" required>

                        <option value="">
                            -- Chọn hình thức --
                        </option>

                        <option
                            value="full_time"
                            <?= (($employment_type ?? '') == "full_time") ? "selected" : "" ?>
                        >
                            Toàn thời gian
                        </option>

                        <option
                            value="part_time"
                            <?= (($employment_type ?? '') == "part_time") ? "selected" : "" ?>
                        >
                            Bán thời gian
                        </option>

                        <option
                            value="internship"
                            <?= (($employment_type ?? '') == "internship") ? "selected" : "" ?>
                        >
                            Thực tập
                        </option>

                        <option
                            value="freelance"
                            <?= (($employment_type ?? '') == "freelance") ? "selected" : "" ?>
                        >
                            Freelance
                        </option>

                    </select>
                </div>

            </div>

            <div class="form-group">

                <label>
                    Mô tả công việc <span class="required">*</span>
                </label>

                <textarea
                    name="description"
                    placeholder="Mô tả công việc, nhiệm vụ và trách nhiệm..."
                    required
                ><?= htmlspecialchars($description ?? '') ?></textarea>

            </div>

            <div class="form-group">

                <label>
                    Yêu cầu công việc <span class="required">*</span>
                </label>

                <textarea
                    name="requirements"
                    placeholder="Ví dụ: Tốt nghiệp đại học, có kỹ năng giao tiếp..."
                    required
                ><?= htmlspecialchars($requirements ?? '') ?></textarea>

            </div>

            <div class="form-group">

                <label>
                    Quyền lợi
                </label>

                <textarea
                    name="benefits"
                    placeholder="Ví dụ: Lương tháng 13, bảo hiểm, thưởng..."
                ><?= htmlspecialchars($benefits ?? '') ?></textarea>

            </div>

            <div class="form-group">

                <label>
                    Địa điểm làm việc <span class="required">*</span>
                </label>

                <input
                    type="text"
                    name="location"
                    placeholder="Ví dụ: TP. Hồ Chí Minh"
                    value="<?= htmlspecialchars($location ?? '') ?>"
                    required
                >

            </div>

            <div class="salary-row">

                <div class="form-group">

                    <label>
                        Lương tối thiểu
                    </label>

                    <input
                        type="number"
                        name="salary_min"
                        min="0"
                        placeholder="Ví dụ: 8000000"
                        value="<?= htmlspecialchars($salary_min ?? '') ?>"
                    >

                    <div class="note">
                        Đơn vị: VNĐ/tháng
                    </div>

                </div>


                <div class="form-group">

                    <label>
                        Lương tối đa
                    </label>

                    <input
                        type="number"
                        name="salary_max"
                        min="0"
                        placeholder="Ví dụ: 15000000"
                        value="<?= htmlspecialchars($salary_max ?? '') ?>"
                    >

                    <div class="note">
                        Đơn vị: VNĐ/tháng
                    </div>

                </div>

            </div>

            <div class="form-group">

                <label>
                    Kinh nghiệm yêu cầu
                </label>

                <input
                    type="text"
                    name="experience_required"
                    placeholder="Ví dụ: Không yêu cầu / 1 năm / 2 năm"
                    value="<?= htmlspecialchars($experience_required ?? '') ?>"
                >

            </div>

            <div class="form-group">

                <label>
                    Hạn nộp hồ sơ <span class="required">*</span>
                </label>

                <input
                    type="date"
                    name="deadline"
                    value="<?= htmlspecialchars($deadline ?? '') ?>"
                    required
                >

            </div>

            <div class="button-group">

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Đăng tin tuyển dụng
                </button>

                <a
                    href="dashboard.php"
                    class="btn btn-secondary"
                >
                    Quay lại
                </a>

            </div>

        </form>

    </div>

</div>

</body>
</html>
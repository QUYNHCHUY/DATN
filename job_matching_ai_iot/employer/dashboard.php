<?php

session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SESSION["role"] !== "employer") {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

$stmt = $conn->prepare("
    SELECT TOP 1 
        full_name,
        email
    FROM users
    WHERE id = ?
    
");

$stmt->execute([$user_id]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("Không tìm thấy thông tin người dùng.");
}

$stmt = $conn->prepare("
    SELECT TOP 1
        id,
        company_name,
        company_address,
        city,
        company_phone,
        company_email,
        website,
        company_description,
        company_logo
    FROM employer_profiles
    WHERE user_id = ?
");

$stmt->execute([$user_id]);

$company = $stmt->fetch(PDO::FETCH_ASSOC);

$total_jobs = 0;
$total_applications = 0;
$total_interviews = 0;
$total_accepted = 0;

if ($company) {

    $employer_id = $company["id"];

    $stmt = $conn->prepare("
        SELECT COUNT(*)
        FROM jobs
        WHERE employer_id = ?
    ");

    $stmt->execute([$employer_id]);

    $total_jobs = (int) $stmt->fetchColumn();

    $stmt = $conn->prepare("
        SELECT COUNT(*)
        FROM applications a
        INNER JOIN jobs j
            ON a.job_id = j.id
        WHERE j.employer_id = ?
    ");

    $stmt->execute([$employer_id]);

    $total_applications = (int) $stmt->fetchColumn();

    $stmt = $conn->prepare("
        SELECT COUNT(*)
        FROM interviews i
        INNER JOIN applications a
            ON i.application_id = a.id
        INNER JOIN jobs j
            ON a.job_id = j.id
        WHERE j.employer_id = ?
    ");

    $stmt->execute([$employer_id]);

    $total_interviews = (int) $stmt->fetchColumn();

    $stmt = $conn->prepare("
        SELECT COUNT(*)
        FROM applications a
        INNER JOIN jobs j
            ON a.job_id = j.id
        WHERE j.employer_id = ?
        AND a.status = 'accepted'
    ");

    $stmt->execute([$employer_id]);

    $total_accepted = (int) $stmt->fetchColumn();
}

$avatar = strtoupper(
    substr($user["full_name"], 0, 1)
);

?>

<!DOCTYPE html>

<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Trang nhà tuyển dụng</title>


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

        .main {
            margin-left: 240px;
            min-height: 100vh;
        }

        .header {
            height: 84px;
            background: white;

            display: flex;
            align-items: center;
            justify-content: space-between;

            padding: 0 38px;

            border-bottom: 1px solid #e5e5e5;
        }


        .header h2 {
            font-size: 25px;
            color: #222;
        }


        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 17px;
        }


        .avatar {
            width: 42px;
            height: 42px;

            background: #0d47a1;
            color: white;

            border-radius: 50%;

            display: flex;
            align-items: center;
            justify-content: center;

            font-weight: bold;
            font-size: 18px;
        }

        .content {
            padding: 35px;
        }

        .welcome {
            background: white;

            border-radius: 12px;

            padding: 30px;

            margin-bottom: 28px;

            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }


        .welcome h1 {
            color: #0d47a1;
            font-size: 34px;
            margin-bottom: 10px;
        }


        .welcome p {
            font-size: 18px;
            color: #666;
        }

        .stats {
            display: grid;

            grid-template-columns: repeat(4, 1fr);

            gap: 22px;

            margin-bottom: 28px;
        }


        .stat-card {
            background: white;

            border-radius: 12px;

            padding: 27px;

            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }


        .stat-card h3 {
            color: #666;

            font-size: 17px;

            margin-bottom: 15px;
        }


        .stat-number {
            color: #0d47a1;

            font-size: 40px;

            font-weight: bold;
        }

        .grid {
            display: grid;

            grid-template-columns: 1fr 1fr;

            gap: 28px;
        }

        .card {
            background: white;

            border-radius: 12px;

            padding: 30px;

            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }


        .card h2 {
            font-size: 25px;

            margin-bottom: 18px;

            color: #222;
        }


        .card p {
            color: #666;

            font-size: 17px;

            line-height: 1.6;

            margin-bottom: 20px;
        }

        .btn {
            display: inline-block;

            padding: 12px 20px;

            background: #0d47a1;

            color: white;

            text-decoration: none;

            border-radius: 7px;

            font-size: 16px;

            border: none;
        }


        .btn:hover {
            background: #083b88;
        }


        .btn-secondary {
            background: #eef3ff;

            color: #0d47a1;

            margin-left: 8px;
        }


        .btn-secondary:hover {
            background: #dce7ff;
        }

        .company-info {
            line-height: 1.8;

            color: #555;
        }


        .company-name {
            font-size: 24px;

            font-weight: bold;

            color: #0d47a1;

            margin-bottom: 10px;
        }

        .warning {
            background: #fff8e1;

            border-left: 4px solid #ffb300;

            padding: 15px;

            margin-bottom: 20px;

            color: #795548;

            border-radius: 5px;
        }

        @media (max-width: 1100px) {

            .stats {
                grid-template-columns: repeat(2, 1fr);
            }

        }


        @media (max-width: 800px) {

            .main {
                margin-left: 240px;
            }

            .grid {
                grid-template-columns: 1fr;
            }

        }
    </style>

</head>


<body>

    <?php include "sidebar.php"; ?>

    <div class="main">

        <div class="header">

            <h2>
                Trang nhà tuyển dụng
            </h2>


            <div class="user-info">

                <div class="avatar">

                    <?php

                    echo htmlspecialchars($avatar);

                    ?>

                </div>


                <span>

                    <?php

                    echo htmlspecialchars(
                        $user["full_name"]
                    );

                    ?>

                </span>

            </div>

        </div>

        <div class="content">

            <div class="welcome">

                <h1>

                    Xin chào,

                    <?php

                    echo htmlspecialchars(
                        $user["full_name"]
                    );

                    ?>!

                </h1>


                <p>

                    Chào mừng bạn đến với hệ thống
                    tìm kiếm và tuyển dụng nhân sự phù hợp.

                </p>

            </div>

            <div class="stats">

                <div class="stat-card">

                    <h3>
                        Tổng số việc làm
                    </h3>

                    <div class="stat-number">

                        <?php

                        echo $total_jobs;

                        ?>

                    </div>

                </div>

                <div class="stat-card">

                    <h3>
                        Tổng số ứng viên
                    </h3>

                    <div class="stat-number">

                        <?php

                        echo $total_applications;

                        ?>

                    </div>

                </div>

                <div class="stat-card">

                    <h3>
                        Lịch phỏng vấn
                    </h3>

                    <div class="stat-number">

                        <?php

                        echo $total_interviews;

                        ?>

                    </div>

                </div>

                <div class="stat-card">

                    <h3>
                        Đã tuyển
                    </h3>

                    <div class="stat-number">

                        <?php

                        echo $total_accepted;

                        ?>

                    </div>

                </div>


            </div>

            <div class="grid">

                <div class="card">

                    <h2>
                        🏢 Hồ sơ công ty
                    </h2>


                    <?php if (!$company): ?>


                        <div class="warning">

                            Bạn chưa tạo hồ sơ công ty.

                            <br>

                            Hãy tạo hồ sơ trước khi đăng việc làm.

                        </div>


                        <a href="profile.php" class="btn">

                            Tạo hồ sơ công ty

                        </a>


                    <?php else: ?>


                        <div class="company-info">


                            <div class="company-name">

                                <?php

                                echo htmlspecialchars(
                                    $company["company_name"]
                                );

                                ?>

                            </div>


                            <?php if (!empty($company["city"])): ?>

                                <div>

                                    📍

                                    <?php

                                    echo htmlspecialchars(
                                        $company["city"]
                                    );

                                    ?>

                                </div>

                            <?php endif; ?>


                            <?php if (!empty($company["company_phone"])): ?>

                                <div>

                                    ☎️

                                    <?php

                                    echo htmlspecialchars(
                                        $company["company_phone"]
                                    );

                                    ?>

                                </div>

                            <?php endif; ?>


                            <?php if (!empty($company["company_email"])): ?>

                                <div>

                                    ✉️

                                    <?php

                                    echo htmlspecialchars(
                                        $company["company_email"]
                                    );

                                    ?>

                                </div>

                            <?php endif; ?>


                        </div>


                        <br>


                        <a href="profile.php" class="btn">

                            Chỉnh sửa hồ sơ

                        </a>


                    <?php endif; ?>


                </div>

                <div class="card">

                    <h2>
                        💼 Đăng việc làm
                    </h2>


                    <?php if (!$company): ?>


                        <p>

                            Bạn cần tạo hồ sơ công ty
                            trước khi đăng việc làm.

                        </p>


                        <a href="profile.php" class="btn">

                            Tạo hồ sơ công ty

                        </a>


                    <?php else: ?>


                        <p>

                            Tạo tin tuyển dụng mới để tìm kiếm
                            ứng viên phù hợp với vị trí của công ty.

                        </p>


                        <a href="create_job.php" class="btn">

                            + Đăng việc làm

                        </a>


                        <a href="jobs.php" class="btn btn-secondary">

                            Xem việc làm

                        </a>


                    <?php endif; ?>


                </div>


            </div>


        </div>


    </div>


</body>

</html>
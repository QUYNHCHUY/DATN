<?php

session_start();

require_once "../config/database.php";

if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "employer"
) {
    header("Location: ../auth/login.php");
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

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $interview_id = $_POST["interview_id"] ?? "";
    $status = $_POST["status"] ?? "";

    $allowed_status = [
        "scheduled",
        "attended",
        "absent",
        "cancelled"
    ];

    if (
        !empty($interview_id) &&
        in_array($status, $allowed_status)
    ) {
        $sqlCheck = "
    SELECT
        i.id,
        a.candidate_id,
        a.id AS application_id,
        a.interview_response,
        j.title AS job_title
    FROM interviews i
    INNER JOIN applications a
        ON i.application_id = a.id
    INNER JOIN jobs j
        ON a.job_id = j.id
    WHERE i.id = ?
      AND j.employer_id = ?
";

        $stmtCheck = $conn->prepare($sqlCheck);

        $stmtCheck->execute([
            $interview_id,
            $employer_id
        ]);

        $interview = $stmtCheck->fetch(PDO::FETCH_ASSOC);


        if ($interview) {

            $sqlUpdate = "
                UPDATE interviews
                SET status = ?
                WHERE id = ?
            ";

            $stmtUpdate = $conn->prepare($sqlUpdate);

            $stmtUpdate->execute([
                $status,
                $interview_id
            ]);

            if ($status === "attended") {

                $sqlApplication = "
                    UPDATE applications
                    SET status = 'interview'
                    WHERE id = ?
                ";

                $stmtApplication =
                    $conn->prepare($sqlApplication);

                $stmtApplication->execute([
                    $interview["application_id"]
                ]);
            }

            if (
                $status === "absent" ||
                $status === "cancelled"
            ) {

                $sqlApplication = "
                    UPDATE applications
                    SET status = 'reviewing'
                    WHERE id = ?
                ";

                $stmtApplication =
                    $conn->prepare($sqlApplication);

                $stmtApplication->execute([
                    $interview["application_id"]
                ]);
            }
        }
    }
}

$sqlInterviews = "
    SELECT

        i.id,
        i.interview_date,
        i.location,
        i.interview_type,
        i.notes,
        i.status,

        a.id AS application_id,
a.interview_response,

u.full_name,
u.email,

j.title AS job_title

    FROM interviews i

    INNER JOIN applications a
        ON i.application_id = a.id

    INNER JOIN users u
        ON a.candidate_id = u.id

    INNER JOIN jobs j
        ON a.job_id = j.id

    WHERE j.employer_id = ?

    ORDER BY i.interview_date DESC
";

$stmtInterviews = $conn->prepare($sqlInterviews);

$stmtInterviews->execute([
    $employer_id
]);

$interviews = $stmtInterviews->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>

<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Quản lý lịch phỏng vấn</title>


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
            margin: 40px auto;
        }


        .header {
            background: #2563eb;
            color: white;
            padding: 30px;
            border-radius: 12px 12px 0 0;
        }


        .header h1 {
            font-size: 30px;
            margin-bottom: 8px;
        }


        .header p {
            font-size: 17px;
        }


        .content {
            background: white;
            padding: 30px;
            border-radius: 0 0 12px 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }


        .empty {
            background: #f8fafc;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            color: #64748b;
            font-size: 17px;
        }


        .interview-card {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
            background: #fff;
        }


        .interview-card h2 {
            color: #1e293b;
            margin-bottom: 8px;
        }


        .job {
            color: #2563eb;
            font-size: 18px;
            margin-bottom: 20px;
        }


        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }


        .info {
            background: #f8fafc;
            padding: 15px;
            border-radius: 8px;
        }


        .info-title {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 5px;
        }


        .info-value {
            font-size: 16px;
            color: #1e293b;
        }


        .status {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
        }


        .status-scheduled {
            background: #dbeafe;
            color: #1d4ed8;
        }


        .status-attended {
            background: #dcfce7;
            color: #166534;
        }


        .status-absent {
            background: #fee2e2;
            color: #991b1b;
        }


        .status-cancelled {
            background: #e5e7eb;
            color: #374151;
        }

        .response-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .response-confirmed {
            background: #dcfce7;
            color: #166534;
        }

        .response-declined {
            background: #fee2e2;
            color: #991b1b;
        }


        .actions {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
        }


        .actions form {
            display: inline-block;
            margin-right: 8px;
        }


        .actions button {
            border: none;
            padding: 10px 16px;
            border-radius: 7px;
            cursor: pointer;
            color: white;
            font-size: 14px;
        }


        .btn-attended {
            background: #16a34a;
        }


        .btn-absent {
            background: #dc2626;
        }


        .btn-cancel {
            background: #64748b;
        }


        .btn-attended:hover {
            background: #15803d;
        }


        .btn-absent:hover {
            background: #b91c1c;
        }


        .btn-cancel:hover {
            background: #475569;
        }


        .back {
            display: inline-block;
            margin-top: 25px;
            padding: 11px 18px;
            background: #e5e7eb;
            color: #374151;
            text-decoration: none;
            border-radius: 8px;
        }


        .back:hover {
            background: #d1d5db;
        }


        @media (max-width: 700px) {

            .info-grid {
                grid-template-columns: 1fr;
            }

        }
    </style>

</head>


<body>


    <div class="container">


        <div class="header">

            <h1>
                Quản lý lịch phỏng vấn
            </h1>

            <p>
                <?= htmlspecialchars(
                    $employer["company_name"]
                ) ?>
            </p>

        </div>


        <div class="content">


            <?php if (empty($interviews)): ?>

                <div class="empty">

                    Chưa có lịch phỏng vấn nào.

                </div>

            <?php else: ?>


                <?php foreach ($interviews as $item): ?>


                    <div class="interview-card">


                        <h2>

                            <?= htmlspecialchars(
                                $item["full_name"]
                            ) ?>

                        </h2>


                        <div class="job">

                            <?= htmlspecialchars(
                                $item["job_title"]
                            ) ?>

                        </div>


                        <div class="info-grid">


                            <div class="info">

                                <div class="info-title">
                                    Email ứng viên
                                </div>

                                <div class="info-value">

                                    <?= htmlspecialchars(
                                        $item["email"]
                                    ) ?>

                                </div>

                            </div>


                            <div class="info">

                                <div class="info-title">
                                    Ngày giờ phỏng vấn
                                </div>

                                <div class="info-value">

                                    <?= date(
                                        "d/m/Y H:i",
                                        strtotime(
                                            $item["interview_date"]
                                        )
                                    ) ?>

                                </div>

                            </div>


                            <div class="info">

                                <div class="info-title">
                                    Hình thức
                                </div>

                                <div class="info-value">

                                    <?php
                                    if (
                                        $item["interview_type"]
                                        === "online"
                                    ) {
                                        echo "Trực tuyến";
                                    } else {
                                        echo "Trực tiếp";
                                    }
                                    ?>

                                </div>

                            </div>


                            <div class="info">

                                <div class="info-title">
                                    Địa điểm / Link
                                </div>

                                <div class="info-value">

                                    <?= !empty($item["location"])
                                        ? htmlspecialchars(
                                            $item["location"]
                                        )
                                        : "Chưa cập nhật"
                                        ?>

                                </div>

                            </div>


                            <div class="info">

                                <div class="info-title">
                                    Trạng thái
                                </div>

                                <div class="info-value">

                                    <?php

                                    $statusClass =
                                        "status-" .
                                        $item["status"];

                                    $statusText = [
                                        "scheduled" => "Đã lên lịch",
                                        "attended" => "Đã tham dự",
                                        "absent" => "Vắng mặt",
                                        "cancelled" => "Đã hủy"
                                    ];

                                    ?>

                                    <span class="status <?= $statusClass ?>">

                                        <?= $statusText[
                                            $item["status"]
                                        ] ?? "Không xác định" ?>

                                    </span>

                                </div>

                            </div>

                            <div class="info">
                                <div class="info-title">
                                    Phản hồi lời mời phỏng vấn
                                </div>

                                <div class="info-value">
                                    <?php
                                    $response = $item["interview_response"] ?? "pending";

                                    $responseText = [
                                        "pending" => "Chưa phản hồi",
                                        "confirmed" => "Đã xác nhận tham gia phỏng vấn",
                                        "declined" => "Đã từ chối phỏng vấn"
                                    ];

                                    $responseClass = [
                                        "pending" => "response-pending",
                                        "confirmed" => "response-confirmed",
                                        "declined" => "response-declined"
                                    ];
                                    ?>

                                    <span class="status <?= $responseClass[$response] ?? 'response-pending' ?>">
                                        <?= htmlspecialchars(
                                            $responseText[$response] ?? "Chưa xác định",
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </span>
                                </div>
                            </div>


                            <?php if (!empty($item["notes"])): ?>

                                <div class="info">

                                    <div class="info-title">
                                        Ghi chú
                                    </div>

                                    <div class="info-value">

                                        <?= nl2br(
                                            htmlspecialchars(
                                                $item["notes"]
                                            )
                                        ) ?>

                                    </div>

                                </div>

                            <?php endif; ?>


                        </div>


                        <?php if (
                            $item["status"] === "scheduled"
                        ): ?>

                            <div class="actions">


                                <form method="POST" onsubmit="
                                    return confirm(
                                        'Xác nhận ứng viên đã tham dự?'
                                    );
                                ">

                                    <input type="hidden" name="interview_id" value="<?= $item["id"] ?>">

                                    <input type="hidden" name="status" value="attended">

                                    <button type="submit" class="btn-attended">

                                        Đã tham dự

                                    </button>

                                </form>


                                <form method="POST" onsubmit="
                                    return confirm(
                                        'Xác nhận ứng viên vắng mặt?'
                                    );
                                ">

                                    <input type="hidden" name="interview_id" value="<?= $item["id"] ?>">

                                    <input type="hidden" name="status" value="absent">

                                    <button type="submit" class="btn-absent">

                                        Vắng mặt

                                    </button>

                                </form>


                                <form method="POST" onsubmit="
                                    return confirm(
                                        'Bạn có chắc muốn hủy lịch phỏng vấn?'
                                    );
                                ">

                                    <input type="hidden" name="interview_id" value="<?= $item["id"] ?>">

                                    <input type="hidden" name="status" value="cancelled">

                                    <button type="submit" class="btn-cancel">

                                        Hủy lịch

                                    </button>

                                </form>


                            </div>

                        <?php endif; ?>


                    </div>


                <?php endforeach; ?>


            <?php endif; ?>


            <a href="dashboard.php" class="back">

                ← Quay lại Dashboard

            </a>


        </div>

    </div>


</body>

</html>
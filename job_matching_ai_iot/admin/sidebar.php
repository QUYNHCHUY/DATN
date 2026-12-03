<?php
$current_page = basename($_SERVER["PHP_SELF"]);
?>

<style>
    * {
        box-sizing: border-box;
    }

    .sidebar {
        position: fixed;
        left: 0;
        top: 0;
        width: 240px;
        height: 100vh;
        background: #1565c0;
        color: white;
        padding: 30px 15px;
        overflow-y: auto;
        z-index: 2000;
        transition: transform 0.3s ease;
    }

    .sidebar .logo {
        text-align: center;
        font-size: 30px;
        font-weight: 700;
        margin-bottom: 35px;
        white-space: nowrap;
    }

    .sidebar ul {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .sidebar li {
        margin-bottom: 8px;
    }

    .sidebar a {
        display: block;
        color: white;
        text-decoration: none;
        padding: 15px 18px;
        border-radius: 10px;
        font-size: 18px;
        line-height: 1.3;
        transition: background 0.2s ease;
    }

    .sidebar a:hover {
        background: rgba(255, 255, 255, 0.15);
    }

    .sidebar a.active {
        background: rgba(255, 255, 255, 0.22);
    }

    .mobile-menu-button {
        display: none;
    }

    .mobile-overlay {
        display: none;
    }

    @media (max-width: 900px) {

        .sidebar {
            width: 270px;
            max-width: 85vw;
            transform: translateX(-100%);
            padding: 25px 15px;
            box-shadow: 5px 0 20px rgba(0, 0, 0, 0.25);
        }

        .sidebar.mobile-open {
            transform: translateX(0);
        }

        .sidebar .logo {
            font-size: 27px;
            margin-bottom: 25px;
        }

        .sidebar a {
            font-size: 17px;
            padding: 14px 16px;
        }

        .mobile-menu-button {
            display: flex;
            position: fixed;
            top: 15px;
            left: 15px;
            width: 48px;
            height: 48px;
            border: none;
            border-radius: 10px;
            background: #1565c0;
            color: white;
            font-size: 26px;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 2100;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.25);
        }

        .mobile-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.45);
            z-index: 1900;
            display: none;
        }

        .mobile-overlay.show {
            display: block;
        }

        body {
            overflow-x: hidden !important;
        }

        body>*:not(.sidebar):not(.mobile-menu-button):not(.mobile-overlay) {
            margin-left: 0 !important;
        }

    }
</style>

<button
    type="button"
    class="mobile-menu-button"
    id="mobileMenuButton"
    aria-label="Mở menu">
    ☰
</button>

<div
    class="mobile-overlay"
    id="mobileOverlay">
</div>

<div class="sidebar" id="adminSidebar">

    <div class="logo">
        JOB MATCHING
    </div>

    <ul class="menu">

        <li>
            <a href="dashboard.php"
                class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
                🏠 Tổng quan
            </a>
        </li>

        <li>
            <a href="employers.php"
                class="<?= $current_page === 'employers.php' ? 'active' : '' ?>">
                🏢 Nhà tuyển dụng
            </a>
        </li>

        <li>
            <a href="candidates.php"
                class="<?= $current_page === 'candidates.php' ? 'active' : '' ?>">
                👤 Ứng viên
            </a>
        </li>

        <li>
            <a href="jobs.php"
                class="<?= $current_page === 'jobs.php' ? 'active' : '' ?>">
                💼 Việc làm
            </a>
        </li>

        <li>
            <a href="applications.php"
                class="<?= $current_page === 'applications.php' ? 'active' : '' ?>">
                📋 Đơn ứng tuyển
            </a>
        </li>

        <li>
            <a href="interviews.php"
                class="<?= $current_page === 'interviews.php' ? 'active' : '' ?>">
                📅 Phỏng vấn
            </a>
        </li>

        <li>
            <a href="categories.php"
                class="<?= $current_page === 'categories.php' ? 'active' : '' ?>">
                🗂️ Danh mục
            </a>
        </li>

        <li>
            <a href="skills.php"
                class="<?= $current_page === 'skills.php' ? 'active' : '' ?>">
                🛠️ Kỹ năng
            </a>
        </li>

        <li>
            <a href="notifications.php"
                class="<?= $current_page === 'notifications.php' ? 'active' : '' ?>">
                🔔 Thông báo
            </a>
        </li>

        <li>
            <a href="../auth/logout.php">
                🚪 Đăng xuất
            </a>
        </li>

    </ul>

</div>

<script>
    (function() {

        const button = document.getElementById("mobileMenuButton");
        const sidebar = document.getElementById("adminSidebar");
        const overlay = document.getElementById("mobileOverlay");

        function openMenu() {
            sidebar.classList.add("mobile-open");
            overlay.classList.add("show");
            button.innerHTML = "✕";
        }

        function closeMenu() {
            sidebar.classList.remove("mobile-open");
            overlay.classList.remove("show");
            button.innerHTML = "☰";
        }

        button.addEventListener("click", function() {

            if (sidebar.classList.contains("mobile-open")) {
                closeMenu();
            } else {
                openMenu();
            }

        });

        overlay.addEventListener("click", function() {
            closeMenu();
        });

        sidebar.querySelectorAll("a").forEach(function(link) {

            link.addEventListener("click", function() {

                if (window.innerWidth <= 900) {
                    closeMenu();
                }

            });

        });

        window.addEventListener("resize", function() {

            if (window.innerWidth > 900) {
                closeMenu();
            }

        });

    })();
</script>
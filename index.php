
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'];
$name = $_SESSION['full_name'];

$name = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

if ($role === 'admin') {
    $roleName = 'Quản trị viên';
} elseif ($role === 'lecturer') {
    $roleName = 'Giảng viên';
} else {
    $roleName = 'Sinh viên';
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trang chủ - Hệ thống quản lý khóa học</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f1f4f8;
            color: #333;
        }

        .topbar {
            height: 75px;
            background: #174a7e;
            color: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 30px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .brand-logo {
            width: 45px;
            height: 45px;
            border: 2px solid white;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-weight: bold;
            font-size: 13px;
        }

        .brand h2 {
            font-size: 17px;
            margin-bottom: 5px;
        }

        .brand p {
            font-size: 12px;
            color: #d8e6f4;
        }

        .top-user {
            text-align: right;
            font-size: 14px;
            line-height: 1.6;
        }

        .top-user span {
            color: #d8e6f4;
            font-size: 12px;
        }

        .container {
            display: flex;
            min-height: calc(100vh - 75px);
        }

        .sidebar {
            width: 250px;
            background: white;
            padding: 25px 15px;
            border-right: 1px solid #e1e6ec;
            flex-shrink: 0;
        }

        .sidebar-title {
            color: #174a7e;
            font-size: 13px;
            font-weight: bold;
            padding: 10px 12px;
            margin-top: 10px;
            text-transform: uppercase;
        }

        .sidebar a {
            display: block;
            text-decoration: none;
            color: #444;
            padding: 13px 12px;
            margin: 4px 0;
            border-radius: 5px;
            font-size: 14px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #eaf2fa;
            color: #174a7e;
        }

        .sidebar .logout {
            color: #c0392b;
        }

        .main {
            flex: 1;
            padding: 30px;
            min-width: 0;
        }

        .page-heading {
            margin-bottom: 25px;
        }

        .page-heading h1 {
            color: #174a7e;
            font-size: 25px;
            margin-bottom: 8px;
        }

        .page-heading p {
            color: #777;
            font-size: 14px;
        }

        .welcome {
            background: white;
            border-left: 5px solid #174a7e;
            border-radius: 7px;
            padding: 22px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }

        .welcome h2 {
            color: #174a7e;
            font-size: 19px;
            margin-bottom: 9px;
        }

        .welcome p {
            color: #666;
            font-size: 14px;
            line-height: 1.6;
        }
        .register-button {
    display: inline-block;
    margin-top: 18px;
    padding: 12px 20px;
    background: #174a7e;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    font-size: 14px;
    font-weight: bold;
}

.register-button:hover {
    background: #0f355c;
}

        .section-title {
            font-size: 18px;
            color: #333;
            margin-bottom: 15px;
        }

        .function-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 25px;
        }

        .function-card {
            background: white;
            border-radius: 7px;
            padding: 22px;
            border: 1px solid #e5eaf0;
            text-decoration: none;
            color: #333;
            transition: 0.2s;
        }

        .function-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            border-color: #174a7e;
        }

        .function-icon {
            width: 42px;
            height: 42px;
            border-radius: 7px;
            background: #eaf2fa;
            color: #174a7e;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 20px;
            margin-bottom: 15px;
        }

        .function-card h3 {
            color: #174a7e;
            font-size: 16px;
            margin-bottom: 9px;
        }

        .function-card p {
            color: #777;
            font-size: 13px;
            line-height: 1.5;
        }

        .notice {
            background: white;
            padding: 22px;
            border-radius: 7px;
            border: 1px solid #e5eaf0;
        }

        .notice h3 {
            color: #174a7e;
            margin-bottom: 12px;
            font-size: 17px;
        }

        .notice p {
            font-size: 14px;
            color: #666;
            line-height: 1.7;
        }

        .footer {
            text-align: center;
            color: #888;
            font-size: 12px;
            padding: 20px;
        }

        @media (max-width: 900px) {
            .function-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 650px) {
            .topbar {
                padding: 12px 15px;
                height: auto;
                gap: 10px;
                flex-wrap: wrap;
            }

            .brand h2 {
                font-size: 14px;
            }

            .top-user {
                text-align: left;
            }

            .container {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                border-right: none;
                border-bottom: 1px solid #e1e6ec;
            }

            .main {
                padding: 20px 15px;
            }

            .function-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<header class="topbar">
    <div class="brand">
        <div class="brand-logo">QLKH</div>

        <div>
            <h2>TRƯỜNG ĐẠI HỌC THỦ ĐÔ HÀ NỘI</h2>
            <p>HỆ THỐNG QUẢN LÝ KHÓA HỌC VÀ ĐĂNG KÝ HỌC PHẦN</p>
        </div>
    </div>

    <div class="top-user">
        Xin chào, <strong><?= $name ?></strong><br>
        <span><?= $roleName ?></span>
    </div>
</header>

<div class="container">

    <aside class="sidebar">

        <div class="sidebar-title">Menu chính</div>

        <a href="index.php" class="active">⌂ &nbsp; Trang tổng quan</a>

        <?php if ($role === 'admin'): ?>

            <div class="sidebar-title">Quản lý hệ thống</div>
            <a href="semester.php">▣ &nbsp; Quản lý học kỳ</a>
            <a href="courses.php">▤ &nbsp; Quản lý khóa học</a>
            <a href="sections.php">▦ &nbsp; Quản lý lớp học phần</a>
<a href="users.php">♙ &nbsp; Quản lý người dùng</a>
        <?php elseif ($role === 'lecturer'): ?>

            <div class="sidebar-title">Giảng dạy</div>
            <a href="lecturer_sections.php">▦ &nbsp; Lớp học được phân công</a>
            <a href="lecturer_students.php">♙ &nbsp; Danh sách sinh viên</a>

        <?php else: ?>

            <div class="sidebar-title">Học tập</div>
            <a href="register.php">▤ &nbsp; Đăng ký học phần</a>
            <a href="history.php">▣ &nbsp; Lịch sử đăng ký</a>
            <a href="timetable.php">▦ &nbsp; Thời khóa biểu</a>

        <?php endif; ?>

       <div class="sidebar-title">Thông tin</div>
<a href="about.php">ⓘ &nbsp; Giới thiệu nhóm</a>

<div class="sidebar-title">Tài khoản</div>
<a href="logout.php" class="logout">↪ &nbsp; Đăng xuất</a>
Get-Content .\courses.php -Encoding UTF8
    </aside>

    <main class="main">

        <div class="page-heading">
            <h1>Trang tổng quan</h1>
            <p>Hệ thống quản lý khóa học và đăng ký học phần</p>
        </div>

        <section class="welcome">
    <h2>Chào mừng <?= $name ?>!</h2>
    <p>
        Chào mừng bạn đến với hệ thống quản lý khóa học
        và đăng ký học phần của Trường Đại học Thủ đô Hà Nội.
    </p>

    <?php if ($role === 'student'): ?>
        <a href="register.php" class="register-button">
            Đăng ký học phần ngay →
        </a>
    <?php endif; ?>
</section>

        <?php if ($role === 'admin'): ?>

            <h2 class="section-title">Chức năng quản trị</h2>

            <div class="function-grid">

                <a href="semester.php" class="function-card">
                    <div class="function-icon">▣</div>
                    <h3>Quản lý học kỳ</h3>
                    <p>Thêm, sửa, xóa và mở hoặc khóa đăng ký học kỳ.</p>
                </a>

                <a href="courses.php" class="function-card">
                    <div class="function-icon">▤</div>
                    <h3>Quản lý khóa học</h3>
                    <p>Quản lý mã khóa học, tên khóa học và số tín chỉ.</p>
                </a>

                <a href="sections.php" class="function-card">
                    <div class="function-icon">▦</div>
                    <h3>Quản lý lớp học phần</h3>
                    <p>Tạo lớp, phân công giảng viên và quản lý sĩ số.</p>
                </a>
<a href="users.php" class="function-card">
    <div class="function-icon">♙</div>
    <h3>Quản lý người dùng</h3>
    <p>Thêm, sửa và quản lý tài khoản sinh viên, giảng viên.</p>
</a>
            </div>

            <div class="notice">
                <h3>Thông tin quản trị</h3>
                <p>
                    Quản trị viên có quyền quản lý học kỳ, khóa học,
                    lớp học phần và trạng thái đăng ký trong hệ thống.
                </p>
            </div>

        <?php elseif ($role === 'lecturer'): ?>

            <h2 class="section-title">Chức năng giảng viên</h2>

            <div class="function-grid">

                <a href="lecturer_sections.php" class="function-card">
                    <div class="function-icon">▦</div>
                    <h3>Lớp học được phân công</h3>
                    <p>Xem các lớp học phần được giao giảng dạy.</p>
                </a>

                <a href="lecturer_students.php" class="function-card">
                    <div class="function-icon">♙</div>
                    <h3>Danh sách sinh viên</h3>
                    <p>Xem danh sách sinh viên theo từng lớp học phần.</p>
                </a>

            </div>

            <div class="notice">
                <h3>Khu vực giảng viên</h3>
                <p>
                    Giảng viên có thể theo dõi lớp học phần được phân công
                    và danh sách sinh viên đăng ký.
                </p>
            </div>

        <?php else: ?>

            <h2 class="section-title">Chức năng sinh viên</h2>

            <div class="function-grid">

                <a href="register.php" class="function-card">
                    <div class="function-icon">▤</div>
                    <h3>Đăng ký học phần</h3>
                    <p>Tìm kiếm lớp học phần và đăng ký môn học.</p>
                </a>

                <a href="history.php" class="function-card">
                    <div class="function-icon">▣</div>
                    <h3>Lịch sử đăng ký</h3>
                    <p>Kiểm tra các học phần đã đăng ký hoặc đã hủy.</p>
                </a>

                <a href="timetable.php" class="function-card">
                    <div class="function-icon">▦</div>
                    <h3>Thời khóa biểu</h3>
                    <p>Theo dõi lịch học của các học phần đã đăng ký.</p>
                </a>

            </div>

            <div class="notice">
                <h3>Thông báo</h3>
                <p>
                    Sinh viên có thể sử dụng hệ thống để tìm kiếm học phần,
                    kiểm tra số lượng chỗ còn trống và thực hiện đăng ký học phần.
                </p>
            </div>

        <?php endif; ?>

        <div class="footer">
            © 2026 - Hệ thống quản lý khóa học và đăng ký học phần
        </div>

    </main>

</div>

</body>
</html>

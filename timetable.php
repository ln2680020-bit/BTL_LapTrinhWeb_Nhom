
<?php
session_start();

require_once 'config/database.php';

// Chỉ sinh viên mới được xem thời khóa biểu
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: login.php');
    exit;
}

// Lấy thời khóa biểu của sinh viên
$stmt = $pdo->prepare(
    "SELECT
        c.course_code,
        c.course_name,
        c.credits,
        cs.section_code,
        cs.study_day,
        cs.start_period,
        cs.end_period,
        cs.room,
        s.semester_name,
        u.full_name AS lecturer_name
    FROM enrollments e
    JOIN class_sections cs ON e.section_id = cs.id
    JOIN courses c ON cs.course_id = c.id
    JOIN semesters s ON cs.semester_id = s.id
    LEFT JOIN users u ON cs.lecturer_id = u.id
    WHERE e.student_id = ?
    ORDER BY cs.study_day ASC, cs.start_period ASC"
);

$stmt->execute([$_SESSION['user_id']]);
$timetable = $stmt->fetchAll();

// Gom lịch học theo thứ và buổi
$schedule = [];

foreach ($timetable as $item) {
    $day = (int)$item['study_day'];
    $period = (int)$item['start_period'];

    if ($period <= 5) {
        $part = 'morning';
    } elseif ($period <= 12) {
        $part = 'afternoon';
    } else {
        $part = 'evening';
    }

    $schedule[$day][$part][] = $item;
}

// Tạo danh sách 7 ngày của tuần hiện tại
$weekStart = new DateTimeImmutable('monday this week');

$dayNames = [
    2 => 'Thứ 2',
    3 => 'Thứ 3',
    4 => 'Thứ 4',
    5 => 'Thứ 5',
    6 => 'Thứ 6',
    7 => 'Thứ 7',
    8 => 'Chủ nhật'
];

$parts = [
    'morning' => 'Sáng',
    'afternoon' => 'Chiều',
    'evening' => 'Tối'
];
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thời khóa biểu sinh viên</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f4f8;
            color: #333;
            font-size: 13px;
            margin: 0;
        }

        .timetable-container {
            max-width: 1500px;
            margin: 22px auto;
            padding: 0 20px;
        }

        .timetable-heading {
            color: #174a7e;
            font-size: 20px;
            margin-bottom: 8px;
        }

        .timetable-welcome {
            margin-bottom: 15px;
            color: #555;
        }

        .timetable-nav {
            background: white;
            padding: 12px 15px;
            border-radius: 5px;
            margin-bottom: 18px;
            border: 1px solid #dce3ec;
        }

        .timetable-nav a {
            color: #205b91;
            text-decoration: none;
            margin-right: 15px;
            font-size: 13px;
        }

        .timetable-nav a:hover {
            text-decoration: underline;
        }

        .timetable-card {
            background: white;
            padding: 18px;
            border: 1px solid #dce3ec;
            border-radius: 5px;
        }

        .timetable-card h2 {
            color: #174a7e;
            font-size: 17px;
            margin: 0 0 15px;
        }

        .table-scroll {
            width: 100%;
            overflow-x: auto;
        }

        .timetable-table {
            width: 100%;
            min-width: 950px;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 12px;
        }

        .timetable-table th {
            background: #e8f0f8;
            color: #174a7e;
            font-weight: bold;
            text-align: center;
            padding: 11px 5px;
            border: 1px solid #ccd8e5;
        }

        .timetable-table td {
            border: 1px solid #d5dce5;
            padding: 9px 7px;
            vertical-align: top;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .timetable-table tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        .timetable-table tbody tr:hover {
            background: #eef5fc;
        }

        .col-number {
            width: 4%;
            text-align: center;
        }

        .col-day {
            width: 9%;
            text-align: center;
            font-weight: bold;
            color: #174a7e;
        }

        .col-date {
            width: 10%;
            text-align: center;
        }

        .col-session {
            width: 23%;
        }

        .col-note {
            width: 8%;
        }

        .lesson {
            background: #edf4fb;
            border-left: 3px solid #2868a5;
            padding: 8px;
            margin-bottom: 7px;
            border-radius: 3px;
        }

        .lesson:last-child {
            margin-bottom: 0;
        }

        .lesson-name {
            color: #174a7e;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .lesson-info {
            color: #444;
            margin-top: 3px;
        }

        .empty-cell {
            color: #aaa;
            text-align: center;
        }

        .empty-message {
            padding: 18px;
            background: #f5f8fc;
            border: 1px solid #dce3ec;
            border-radius: 4px;
        }

        @media (max-width: 768px) {
            .timetable-container {
                padding: 0 10px;
            }

            .timetable-card {
                padding: 10px;
            }

            .timetable-nav a {
                display: inline-block;
                margin-bottom: 8px;
            }
        }
    </style>
</head>

<body>

<div class="timetable-container">

    <h1 class="timetable-heading">THỜI KHÓA BIỂU SINH VIÊN</h1>

    <p class="timetable-welcome">
        Xin chào:
        <?= htmlspecialchars($_SESSION['full_name'], ENT_QUOTES, 'UTF-8') ?>
    </p>

    <div class="timetable-nav">
        <a href="index.php">Trang chủ</a>
        <a href="register.php">Đăng ký học phần</a>
        <a href="history.php">Lịch sử đăng ký</a>
        <a href="timetable.php">Thời khóa biểu</a>
        <a href="logout.php">Đăng xuất</a>
    </div>

    <div class="timetable-card">

        <h2>Lịch học của tôi</h2>

        <?php if (empty($timetable)): ?>

            <div class="empty-message">
                Bạn chưa đăng ký học phần nào.
                <a href="register.php">Đến trang đăng ký học phần</a>
            </div>

        <?php else: ?>

            <div class="table-scroll">

                <table class="timetable-table">

                    <thead>
                        <tr>
                            <th class="col-number">STT</th>
                            <th class="col-day">Thứ</th>
                            <th class="col-date">Ngày</th>
                            <th class="col-session">Sáng</th>
                            <th class="col-session">Chiều</th>
                            <th class="col-session">Tối</th>
                            <th class="col-note">Ghi chú</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php for ($i = 0; $i < 7; $i++): ?>

                        <?php
                        $date = $weekStart->modify("+$i days");
                        $dayNumber = (int)$date->format('N') + 1;
                        ?>

                        <tr>

                            <td class="col-number">
                                <?= $i + 1 ?>
                            </td>

                            <td class="col-day">
                                <?= $dayNames[$dayNumber] ?>
                            </td>

                            <td class="col-date">
                                <?= $date->format('d/m/Y') ?>
                            </td>

                            <?php foreach ($parts as $partKey => $partName): ?>

                                <td>

                                    <?php if (!empty($schedule[$dayNumber][$partKey])): ?>

                                        <?php foreach ($schedule[$dayNumber][$partKey] as $item): ?>

                                            <div class="lesson">

                                                <div class="lesson-name">
                                                    <?= htmlspecialchars($item['course_name'], ENT_QUOTES, 'UTF-8') ?>
                                                </div>

                                                <div class="lesson-info">
                                                    <strong>
                                                        Tiết <?= htmlspecialchars((string)$item['start_period']) ?>
                                                        - <?= htmlspecialchars((string)$item['end_period']) ?>
                                                    </strong>
                                                </div>

                                                <div class="lesson-info">
                                                    Mã học phần:
                                                    <?= htmlspecialchars($item['course_code'], ENT_QUOTES, 'UTF-8') ?>
                                                </div>

                                                <div class="lesson-info">
                                                    Lớp:
                                                    <?= htmlspecialchars($item['section_code'], ENT_QUOTES, 'UTF-8') ?>
                                                </div>

                                                <div class="lesson-info">
                                                    GV:
                                                    <?= htmlspecialchars($item['lecturer_name'] ?? 'Chưa phân công', ENT_QUOTES, 'UTF-8') ?>
                                                </div>

                                                <div class="lesson-info">
                                                    Phòng:
                                                    <?= htmlspecialchars($item['room'] ?? 'Chưa xếp phòng', ENT_QUOTES, 'UTF-8') ?>
                                                </div>

                                                <div class="lesson-info">
                                                    Học kỳ:
                                                    <?= htmlspecialchars($item['semester_name'], ENT_QUOTES, 'UTF-8') ?>
                                                </div>

                                            </div>

                                        <?php endforeach; ?>

                                    <?php else: ?>

                                        <div class="empty-cell">-</div>

                                    <?php endif; ?>

                                </td>

                            <?php endforeach; ?>

                            <td class="col-note"></td>

                        </tr>

                    <?php endfor; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>

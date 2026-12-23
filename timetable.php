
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
    1 => 'Chủ nhật',
    2 => 'Thứ 2',
    3 => 'Thứ 3',
    4 => 'Thứ 4',
    5 => 'Thứ 5',
    6 => 'Thứ 6',
    7 => 'Thứ 7'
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
</head>


<body class="management-page">

<div class="management-content">

    <h1 class="management-title">THỜI KHÓA BIỂU SINH VIÊN</h1>

    <p class="management-welcome">
        Xin chào:
        <?= htmlspecialchars($_SESSION['full_name'], ENT_QUOTES, 'UTF-8') ?>
    </p>

    <div class="management-nav">
        <a href="index.php">Trang chủ</a>
        <a href="register.php">Đăng ký học phần</a>
        <a href="history.php">Lịch sử đăng ký</a>
        <a href="timetable.php">Thời khóa biểu</a>
        <a href="logout.php">Đăng xuất</a>
    </div>

    <div class="management-card">

        <h2>Lịch học của tôi</h2>

        <?php if (empty($timetable)): ?>

            <div class="empty-message">
                Bạn chưa đăng ký học phần nào.
                <a href="register.php">Đến trang đăng ký học phần</a>
            </div>

        <?php else: ?>

            <div class="management-table">

                <table class="timetable-table">

                    <thead>
                        <tr>
                            <th>STT</th>
                            <th>Thứ</th>
                            <th>Ngày</th>
                            <th>Sáng</th>
                            <th>Chiều</th>
                            <th>Tối</th>
                            <th>Ghi chú</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php for ($i = 0; $i < 7; $i++): ?>

                        <?php
                        $date = $weekStart->modify("+$i days");
                        $dayNumber = (int)$date->format('N') + 1;

if ($dayNumber === 8) {
    $dayNumber = 1;
}
                        ?>

                        <tr>
                            <td><?= $i + 1 ?></td>

                            <td>
                                <?= $dayNames[$dayNumber] ?>
                            </td>

                            <td>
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

                            <td></td>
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

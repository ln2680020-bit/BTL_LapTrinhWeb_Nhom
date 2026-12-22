
<?php
session_start();
require_once __DIR__ . '/config/database.php';

// Chỉ giảng viên mới được truy cập
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['role'] !== 'lecturer') {
    die('Bạn không có quyền truy cập chức năng này!');
}

$lecturerId = $_SESSION['user_id'];

// Lấy danh sách lớp học phần được phân công
$sql = "
    SELECT
        cs.id,
        cs.section_code,
        cs.capacity,
        cs.status,
        cs.study_day,
        cs.start_period,
        cs.end_period,
        cs.room,
        c.course_code,
        c.course_name,
        c.credits,
        sem.semester_name,
        (
            SELECT COUNT(*)
            FROM enrollments e
            WHERE e.section_id = cs.id
        ) AS enrolled_count
    FROM class_sections cs
    JOIN courses c ON cs.course_id = c.id
    JOIN semesters sem ON cs.semester_id = sem.id
    WHERE cs.lecturer_id = :lecturer_id
    ORDER BY sem.id DESC, cs.section_code ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute(['lecturer_id' => $lecturerId]);
$sections = $stmt->fetchAll();

function getStudyDay($day) {
    $days = [
        2 => 'Thứ 2',
        3 => 'Thứ 3',
        4 => 'Thứ 4',
        5 => 'Thứ 5',
        6 => 'Thứ 6',
        7 => 'Thứ 7',
        8 => 'Chủ nhật'
    ];

    return $days[$day] ?? 'Chưa xếp lịch';
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lớp học phần được phân công</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            background: #f1f4f8;
            color: #333;
        }

        .header {
            background: #174a7e;
            color: white;
            padding: 22px 30px;
        }

        .header h2 {
            margin: 0 0 7px;
            font-size: 21px;
        }

        .header p {
            margin: 0;
            font-size: 13px;
            color: #dce9f6;
        }

        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .back {
            display: inline-block;
            color: #174a7e;
            text-decoration: none;
            margin-bottom: 20px;
        }

        h2 {
            color: #174a7e;
        }

        .table-box {
            background: white;
            border-radius: 7px;
            padding: 20px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 900px;
            border-collapse: collapse;
        }

        th, td {
            padding: 13px 10px;
            border-bottom: 1px solid #e5eaf0;
            text-align: left;
            font-size: 13px;
        }

        th {
            background: #eaf2fa;
            color: #174a7e;
        }

        .status-open {
            color: #16834b;
            font-weight: bold;
        }

        .status-locked {
            color: #c0392b;
            font-weight: bold;
        }

        .empty {
            text-align: center;
            color: #777;
            padding: 25px;
        }
    </style>
</head>

<body>

<header class="header">
    <h2>TRƯỜNG ĐẠI HỌC THỦ ĐÔ HÀ NỘI</h2>
    <p>HỆ THỐNG QUẢN LÝ KHÓA HỌC VÀ ĐĂNG KÝ HỌC PHẦN</p>
</header>

<div class="container">

<div class="navigation">
    <a href="index.php">Trang chủ</a> |
    <a href="lecturer_sections.php">Lớp học được phân công</a> |
    <a href="lecturer_students.php">Danh sách sinh viên</a> |
    <a href="logout.php">Đăng xuất</a>
</div>

    <h2>LỚP HỌC PHẦN ĐƯỢC PHÂN CÔNG</h2>

    <p>Xin chào
        <?= htmlspecialchars($_SESSION['full_name'], ENT_QUOTES, 'UTF-8') ?>.
    </p>

    <div class="table-box">

        <table>
            <thead>
                <tr>
                    <th>Mã lớp</th>
                    <th>Mã khóa học</th>
                    <th>Tên khóa học</th>
                    <th>Học kỳ</th>
                    <th>Tín chỉ</th>
                    <th>Lịch học</th>
                    <th>Phòng</th>
                    <th>Sĩ số</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>

            <tbody>
            <?php if (count($sections) > 0): ?>

                <?php foreach ($sections as $section): ?>
                    <tr>
                        <td><?= htmlspecialchars($section['section_code'], ENT_QUOTES, 'UTF-8') ?></td>

                        <td><?= htmlspecialchars($section['course_code'], ENT_QUOTES, 'UTF-8') ?></td>

                        <td><?= htmlspecialchars($section['course_name'], ENT_QUOTES, 'UTF-8') ?></td>

                        <td><?= htmlspecialchars($section['semester_name'], ENT_QUOTES, 'UTF-8') ?></td>

                        <td><?= (int)$section['credits'] ?></td>

                        <td>
                            <?= getStudyDay($section['study_day']) ?>
                            <br>
                            <?php if ($section['start_period'] && $section['end_period']): ?>
                                Tiết <?= (int)$section['start_period'] ?>
                                - <?= (int)$section['end_period'] ?>
                            <?php else: ?>
                                Chưa xếp tiết
                            <?php endif; ?>
                        </td>

                        <td><?= htmlspecialchars($section['room'] ?? 'Chưa xếp phòng', ENT_QUOTES, 'UTF-8') ?></td>

                        <td>
                            <?= (int)$section['enrolled_count'] ?>
                            / <?= (int)$section['capacity'] ?>
                        </td>

                        <td>
                            <?php if ($section['status'] === 'open'): ?>
                                <span class="status-open">Đang mở</span>
                            <?php else: ?>
                                <span class="status-locked">Đã khóa</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="9" class="empty">
                        Hiện chưa có lớp học phần nào được phân công cho bạn.
                    </td>
                </tr>

            <?php endif; ?>
            </tbody>
        </table>

    </div>

</div>

</body>
</html>

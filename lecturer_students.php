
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
$sectionId = filter_input(INPUT_GET, 'section_id', FILTER_VALIDATE_INT);

$section = null;
$students = [];

// Lấy danh sách lớp học phần của giảng viên
if ($sectionId) {
    $stmt = $pdo->prepare("
        SELECT
            cs.id,
            cs.section_code,
            c.course_code,
            c.course_name,
            sem.semester_name,
            cs.capacity
        FROM class_sections cs
        JOIN courses c ON cs.course_id = c.id
        JOIN semesters sem ON cs.semester_id = sem.id
        WHERE cs.id = :section_id
          AND cs.lecturer_id = :lecturer_id
    ");

    $stmt->execute([
        'section_id' => $sectionId,
        'lecturer_id' => $lecturerId
    ]);

    $section = $stmt->fetch();

    if (!$section) {
        die('Không tìm thấy lớp học phần hoặc bạn không được phân công lớp này!');
    }

    // Lấy danh sách sinh viên đã đăng ký
    $stmt = $pdo->prepare("
        SELECT
            u.student_code,
            u.full_name,
            u.email,
            e.registered_at
        FROM enrollments e
        JOIN users u ON e.student_id = u.id
        WHERE e.section_id = :section_id
        ORDER BY u.student_code ASC
    ");

    $stmt->execute(['section_id' => $sectionId]);
    $students = $stmt->fetchAll();
}

// Lấy tất cả lớp được phân công
$stmt = $pdo->prepare("
    SELECT
        cs.id,
        cs.section_code,
        c.course_code,
        c.course_name,
        sem.semester_name
    FROM class_sections cs
    JOIN courses c ON cs.course_id = c.id
    JOIN semesters sem ON cs.semester_id = sem.id
    WHERE cs.lecturer_id = :lecturer_id
    ORDER BY sem.id DESC, cs.section_code ASC
");

$stmt->execute(['lecturer_id' => $lecturerId]);
$sections = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Danh sách sinh viên</title>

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
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .back {
            display: inline-block;
            color: #174a7e;
            text-decoration: none;
            margin-bottom: 20px;
        }

        h2, h3 {
            color: #174a7e;
        }

        .box {
            background: white;
            padding: 20px;
            border-radius: 7px;
            margin-bottom: 20px;
            overflow-x: auto;
        }

        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccd5df;
            border-radius: 5px;
            margin-top: 8px;
        }

        button {
            background: #174a7e;
            color: white;
            border: none;
            padding: 11px 20px;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 12px;
        }

        button:hover {
            background: #10385f;
        }

        table {
            width: 100%;
            min-width: 650px;
            border-collapse: collapse;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #e5eaf0;
            text-align: left;
            font-size: 13px;
        }

        th {
            background: #eaf2fa;
            color: #174a7e;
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

    <h2>DANH SÁCH SINH VIÊN ĐĂNG KÝ</h2>

    <div class="box">
        <form method="GET">
            <label><strong>Chọn lớp học phần:</strong></label>

            <select name="section_id" required>
                <option value="">-- Chọn lớp học phần --</option>

                <?php foreach ($sections as $item): ?>
                    <option
                        value="<?= (int)$item['id'] ?>"
                        <?= $sectionId == $item['id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars(
                            $item['section_code'] . ' - ' .
                            $item['course_name'] . ' (' .
                            $item['semester_name'] . ')',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit">Xem danh sách</button>
        </form>
    </div>

    <?php if ($section): ?>

        <div class="box">

            <h3>Thông tin lớp học phần</h3>

            <p>
                <strong>Mã lớp:</strong>
                <?= htmlspecialchars($section['section_code'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p>
                <strong>Khóa học:</strong>
                <?= htmlspecialchars($section['course_code'] . ' - ' . $section['course_name'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p>
                <strong>Học kỳ:</strong>
                <?= htmlspecialchars($section['semester_name'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p>
                <strong>Số sinh viên:</strong>
                <?= count($students) ?> / <?= (int)$section['capacity'] ?>
            </p>

            <h3>Danh sách sinh viên</h3>

            <table>
                <thead>
                    <tr>
                        <th>STT</th>
                        <th>Mã sinh viên</th>
                        <th>Họ và tên</th>
                        <th>Email</th>
                        <th>Thời gian đăng ký</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($students) > 0): ?>

                    <?php foreach ($students as $index => $student): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>

                            <td>
                                <?= htmlspecialchars($student['student_code'] ?? 'Chưa có', ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($student['full_name'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($student['email'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($student['registered_at'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty">
                            Chưa có sinh viên đăng ký lớp học phần này.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>

    <?php endif; ?>

</div>

</body>
</html>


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
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="management-page">

<div class="management-content">

    <h1 class="management-title">Danh sách sinh viên</h1>

    <p class="management-welcome">
        Xin chào giảng viên! Bạn có thể xem danh sách sinh viên đã đăng ký vào các lớp học phần được phân công.
    </p>

    <div class="management-nav">
        <a href="index.php">Trang chủ</a>
        <a href="lecturer_sections.php">Lớp học phần</a>
        <a href="lecturer_students.php">Danh sách sinh viên</a>
        <a href="logout.php">Đăng xuất</a>
    </div>

    <div class="management-card">
        <h2>Chọn lớp học phần</h2>

        <form method="GET" action="lecturer_students.php">
            <label for="section_id">Lớp học phần:</label>

            <select name="section_id" id="section_id" required>
                <option value="">-- Chọn lớp học phần --</option>

                <?php foreach ($sections as $item): ?>
                    <option value="<?= (int)$item['id'] ?>"
                        <?= ($sectionId == $item['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($item['section_code'], ENT_QUOTES, 'UTF-8') ?>
                        -
                        <?= htmlspecialchars($item['course_code'], ENT_QUOTES, 'UTF-8') ?>
                        -
                        <?= htmlspecialchars($item['course_name'], ENT_QUOTES, 'UTF-8') ?>
                        (<?= htmlspecialchars($item['semester_name'], ENT_QUOTES, 'UTF-8') ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit">Xem danh sách</button>
        </form>
    </div>

    <?php if ($section): ?>

        <div class="management-card">
            <h2>Thông tin lớp học phần</h2>

            <p>
                <strong>Mã lớp:</strong>
                <?= htmlspecialchars($section['section_code'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p>
                <strong>Khóa học:</strong>
                <?= htmlspecialchars($section['course_code'], ENT_QUOTES, 'UTF-8') ?>
                -
                <?= htmlspecialchars($section['course_name'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p>
                <strong>Học kỳ:</strong>
                <?= htmlspecialchars($section['semester_name'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p>
                <strong>Số sinh viên tối đa:</strong>
                <?= (int)$section['capacity'] ?>
            </p>
        </div>

        <div class="management-card">
            <h2>Danh sách sinh viên đã đăng ký</h2>

            <div class="management-table">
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
                        <?php if (!empty($students)): ?>
                            <?php $stt = 1; ?>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td><?= $stt++ ?></td>

                                    <td>
                                        <?= htmlspecialchars($student['student_code'], ENT_QUOTES, 'UTF-8') ?>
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
                                <td colspan="5">Chưa có sinh viên đăng ký lớp học phần này.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php endif; ?>

</div>

</body>
</html>

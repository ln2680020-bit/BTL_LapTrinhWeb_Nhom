
<?php
session_start();
require_once __DIR__ . '/config/database.php';

// Chỉ sinh viên mới được đăng ký học phần
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['role'] !== 'student') {
    die('Bạn không có quyền truy cập chức năng này!');
}

$studentId = $_SESSION['user_id'];
$name = $_SESSION['full_name'];

$error = '';
$success = '';

// Tạo mã bảo mật CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Xử lý đăng ký học phần
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $sectionId = filter_input(INPUT_POST, 'section_id', FILTER_VALIDATE_INT);

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Yêu cầu không hợp lệ. Vui lòng tải lại trang!';
    } elseif (!$sectionId || $sectionId <= 0) {
        $error = 'Lớp học phần không hợp lệ!';
    } else {
        try {
            $pdo->beginTransaction();

            // Kiểm tra lớp học phần và trạng thái học kỳ
            $sql = "
                SELECT
    cs.id,
    cs.capacity,
    cs.status,
    cs.study_day,
    cs.start_period,
    cs.end_period,
    cs.semester_id,
    sem.registration_open
                FROM class_sections cs
                JOIN semesters sem ON cs.semester_id = sem.id
                WHERE cs.id = :section_id
                FOR UPDATE
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute(['section_id' => $sectionId]);
            $section = $stmt->fetch();

            if (!$section) {
                throw new Exception('Không tìm thấy lớp học phần!');
            }

            if ($section['status'] !== 'open') {
                throw new Exception('Lớp học phần đã bị khóa!');
            }

            if ($section['registration_open'] != 1) {
                throw new Exception('Học kỳ hiện chưa mở đăng ký!');
            }

            // Kiểm tra sinh viên đã đăng ký lớp này chưa
            $stmt = $pdo->prepare("
                SELECT id FROM enrollments
                WHERE student_id = :student_id
                AND section_id = :section_id
            ");

            $stmt->execute([
                'student_id' => $studentId,
                'section_id' => $sectionId
            ]);

            if ($stmt->fetch()) {
                throw new Exception('Bạn đã đăng ký lớp học phần này!');
            }

// Kiểm tra trùng lịch học
if (
    $section['study_day'] !== null &&
    $section['start_period'] !== null &&
    $section['end_period'] !== null
) {
    $stmt = $pdo->prepare("
        SELECT cs.section_code
        FROM enrollments e
        JOIN class_sections cs ON e.section_id = cs.id
        WHERE e.student_id = :student_id
          AND cs.semester_id = :semester_id
          AND cs.study_day = :study_day
          AND cs.start_period <= :end_period
          AND cs.end_period >= :start_period
        LIMIT 1
    ");

    $stmt->execute([
        'student_id' => $studentId,
        'semester_id' => $section['semester_id'],
        'study_day' => $section['study_day'],
        'start_period' => $section['start_period'],
        'end_period' => $section['end_period']
    ]);

    $conflict = $stmt->fetch();

    if ($conflict) {
        throw new Exception(
            'Lịch học bị trùng với lớp ' . $conflict['section_code'] . '!'
        );
    }
}

            // Kiểm tra sĩ số hiện tại
            $stmt = $pdo->prepare("
                SELECT COUNT(*) AS total
                FROM enrollments
                WHERE section_id = :section_id
            ");

            $stmt->execute(['section_id' => $sectionId]);
            $total = $stmt->fetch()['total'];

            if ($total >= $section['capacity']) {
                throw new Exception('Lớp học phần đã đủ sĩ số!');
            }

            // Thêm đăng ký
            $stmt = $pdo->prepare("
                INSERT INTO enrollments (student_id, section_id)
                VALUES (:student_id, :section_id)
            ");

            $stmt->execute([
                'student_id' => $studentId,
                'section_id' => $sectionId
            ]);

            $pdo->commit();

            $success = 'Đăng ký học phần thành công!';

        } catch (Exception $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $e->getMessage();
        }
    }
}

// Tìm kiếm học phần
$keyword = trim($_GET['keyword'] ?? '');

$sql = "
    SELECT
        cs.id,
        cs.section_code,
        cs.capacity,
        cs.status,
        c.course_code,
        c.course_name,
        c.credits,
        sem.semester_name,
        sem.registration_open,
        u.full_name AS lecturer_name,

        (
            SELECT COUNT(*)
            FROM enrollments e
            WHERE e.section_id = cs.id
        ) AS enrolled_count,

        (
            SELECT COUNT(*)
            FROM enrollments e
            WHERE e.section_id = cs.id
            AND e.student_id = :student_id
        ) AS is_registered

    FROM class_sections cs
    JOIN courses c ON cs.course_id = c.id
    JOIN semesters sem ON cs.semester_id = sem.id
    LEFT JOIN users u ON cs.lecturer_id = u.id

    WHERE c.course_code LIKE :keyword1
       OR c.course_name LIKE :keyword2
       OR cs.section_code LIKE :keyword3

    ORDER BY sem.id DESC, c.course_code ASC
";

$stmt = $pdo->prepare($sql);

$search = '%' . $keyword . '%';

$stmt->execute([
    'student_id' => $studentId,
    'keyword1' => $search,
    'keyword2' => $search,
    'keyword3' => $search
]);

$sections = $stmt->fetchAll();
?>



<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lịch sử đăng ký học phần</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="management-page">

<div class="management-content">

    <h1 class="management-title">LỊCH SỬ ĐĂNG KÝ HỌC PHẦN</h1>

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

    <?php if ($message !== ''): ?>
        <div class="management-message">
            <?= h($message) ?>
        </div>
    <?php endif; ?>

    <div class="management-card">

        <h2>Danh sách học phần đã đăng ký</h2>

        <?php if (count($enrollments) > 0): ?>

            <div class="management-table">

                <table>
                    <thead>
                        <tr>
                            <th>STT</th>
                            <th>Mã học phần</th>
                            <th>Tên học phần</th>
                            <th>Tín chỉ</th>
                            <th>Lớp học phần</th>
                            <th>Học kỳ</th>
                            <th>Ngày đăng ký</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($enrollments as $index => $item): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= h($item['course_code']) ?></td>
                                <td><?= h($item['course_name']) ?></td>
                                <td><?= h($item['credits']) ?></td>
                                <td><?= h($item['section_code']) ?></td>
                                <td><?= h($item['semester_name']) ?></td>
                                <td>
                                    <?= date(
                                        'd/m/Y H:i',
                                        strtotime($item['registered_at'])
                                    ) ?>
                                </td>
                                <td>
                                    <?php if ((int)$item['registration_open'] === 1): ?>

                                        <form method="POST"
                                            onsubmit="return confirm('Bạn có chắc chắn muốn hủy học phần này?');">

                                            <input type="hidden"
                                                name="csrf_token"
                                                value="<?= h($_SESSION['csrf_token']) ?>">

                                            <input type="hidden"
                                                name="enrollment_id"
                                                value="<?= h($item['enrollment_id']) ?>">

                                            <button type="submit"
                                                style="background:#dc4c4c;">
                                                Hủy đăng ký
                                            </button>
                                        </form>

                                    <?php else: ?>

                                        <span style="color:#888;">
                                            Đã hết hạn hủy
                                        </span>

                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            </div>

        <?php else: ?>

            <p>Bạn chưa đăng ký học phần nào.</p>

            <p style="margin-top:15px;">
                <a href="register.php" class="btn">
                    Đến trang đăng ký học phần
                </a>
            </p>

        <?php endif; ?>

    </div>

</div>

</body>
</html>

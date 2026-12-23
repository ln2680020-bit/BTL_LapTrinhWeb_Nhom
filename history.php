
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

require_once __DIR__ . '/config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Chỉ sinh viên được sử dụng chức năng này
if ($_SESSION['role'] !== 'student') {
    die('Bạn không có quyền truy cập trang này!');
}

$student_id = $_SESSION['user_id'];
$message = '';
$messageType = '';

// Tạo mã bảo mật CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Xử lý hủy đăng ký
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $enrollment_id = (int)($_POST['enrollment_id'] ?? 0);

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $message = 'Yêu cầu không hợp lệ!';
        $messageType = 'error';

    } elseif ($enrollment_id <= 0) {
        $message = 'Thông tin học phần không hợp lệ!';
        $messageType = 'error';

    } else {
        try {
            $pdo->beginTransaction();

            // Lấy thông tin đăng ký của sinh viên
            $sql = "
                SELECT e.id, sem.registration_open
                FROM enrollments e
                JOIN class_sections cs ON e.section_id = cs.id
                JOIN semesters sem ON cs.semester_id = sem.id
                WHERE e.id = :enrollment_id
                AND e.student_id = :student_id
                FOR UPDATE
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'enrollment_id' => $enrollment_id,
                'student_id' => $student_id
            ]);

            $enrollment = $stmt->fetch();

            if (!$enrollment) {
                throw new Exception('Không tìm thấy đăng ký này!');

            } elseif ((int)$enrollment['registration_open'] !== 1) {
                throw new Exception('Đã hết thời gian cho phép hủy đăng ký!');

            } else {
                // Chỉ xóa đăng ký của chính sinh viên đang đăng nhập
                $delete = $pdo->prepare("
                    DELETE FROM enrollments
                    WHERE id = :id AND student_id = :student_id
                ");

                $delete->execute([
                    'id' => $enrollment_id,
                    'student_id' => $student_id
                ]);

                $pdo->commit();

                $message = 'Hủy đăng ký học phần thành công!';
                $messageType = 'success';
            }

            if ($pdo->inTransaction()) {
                $pdo->commit();
            }

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $message = $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Lấy danh sách học phần đã đăng ký
$sql = "
    SELECT
        e.id AS enrollment_id,
        e.registered_at,
        c.course_code,
        c.course_name,
        c.credits,
        cs.section_code,
        sem.semester_name,
        sem.registration_open
    FROM enrollments e
    JOIN class_sections cs ON e.section_id = cs.id
    JOIN courses c ON cs.course_id = c.id
    JOIN semesters sem ON cs.semester_id = sem.id
    WHERE e.student_id = :student_id
    ORDER BY e.registered_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute(['student_id' => $student_id]);
$enrollments = $stmt->fetchAll();

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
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
                                <td><?= date('d/m/Y H:i', strtotime($item['registered_at'])) ?></td>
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

                                            <button type="submit" class="cancel-button">
                                                Hủy đăng ký
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="closed">Đã hết hạn hủy</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <p class="empty">
                Bạn chưa đăng ký học phần nào.
            </p>

            <a href="register.php" class="register-link">
                Đến trang đăng ký học phần
            </a>

        <?php endif; ?>

    </div>

</div>

</body>
</html>

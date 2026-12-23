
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
    <title>Đăng ký học phần</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="management-page">

<div class="management-content">

    <h1 class="management-title">ĐĂNG KÝ HỌC PHẦN</h1>

    <p class="management-welcome">
        Xin chào:
        <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>
    </p>

    <div class="management-nav">
        <a href="index.php">Trang chủ</a>
        <a href="register.php">Đăng ký học phần</a>
        <a href="history.php">Lịch sử đăng ký</a>
        <a href="timetable.php">Thời khóa biểu</a>
        <a href="logout.php">Đăng xuất</a>
    </div>

    <?php if ($success !== ''): ?>
        <div class="management-message">
            <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="management-message">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="management-card">

        <h2>Tìm kiếm khóa học</h2>

        <form method="GET">
            <input
                type="text"
                name="keyword"
                placeholder="Nhập mã khóa học, tên khóa học hoặc mã lớp..."
                value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>"
            >

            <button type="submit">Tìm kiếm</button>
        </form>

    </div>

    <div class="management-card">

        <h2>Danh sách lớp học phần</h2>

        <div class="management-table">

            <table>
                <thead>
                    <tr>
                        <th>Mã khóa học</th>
                        <th>Tên khóa học</th>
                        <th>Mã lớp</th>
                        <th>Học kỳ</th>
                        <th>Giảng viên</th>
                        <th>Tín chỉ</th>
                        <th>Số chỗ</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($sections) > 0): ?>

                    <?php foreach ($sections as $section): ?>

                        <?php
                        $remaining = $section['capacity'] - $section['enrolled_count'];

                        $canRegister =
                            $section['status'] === 'open'
                            && $section['registration_open'] == 1
                            && $remaining > 0;
                        ?>

                        <tr>
                            <td>
                                <?= htmlspecialchars($section['course_code'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($section['course_name'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($section['section_code'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($section['semester_name'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($section['lecturer_name'] ?? 'Chưa phân công', ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td><?= (int)$section['credits'] ?></td>

                            <td>
                                <?= (int)$section['enrolled_count'] ?>
                                /
                                <?= (int)$section['capacity'] ?>
                                <br>
                                <span style="color:#16834b;">
                                    Còn <?= (int)$remaining ?> chỗ
                                </span>
                            </td>

                            <td>
                                <?php if ($section['status'] === 'locked'): ?>
                                    <span style="color:#c0392b;font-weight:bold;">Đã khóa lớp</span>
                                <?php elseif ($section['registration_open'] != 1): ?>
                                    <span style="color:#c0392b;font-weight:bold;">Chưa mở đăng ký</span>
                                <?php else: ?>
                                    <span style="color:#16834b;font-weight:bold;">Đang mở</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ($section['is_registered'] > 0): ?>

                                    <span style="color:#16834b;font-weight:bold;">Đã đăng ký</span>

                                <?php elseif ($canRegister): ?>

                                    <form method="POST">
                                        <input type="hidden" name="csrf_token"
                                            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                                        <input type="hidden" name="section_id"
                                            value="<?= (int)$section['id'] ?>">

                                        <button type="submit">Đăng ký</button>
                                    </form>

                                <?php else: ?>

                                    <span style="color:#999;">Không thể đăng ký</span>

                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" style="text-align:center;">
                            Không tìm thấy lớp học phần nào.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>
    </div>

</div>

</body>
</html>
